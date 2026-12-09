<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PcBuilderService
{
    public const ROLES = [
        'cpu' => 'Processor',
        'motherboard' => 'Motherboard',
        'ram' => 'Memory',
        'gpu' => 'Graphics card',
        'storage' => 'Storage',
        'psu' => 'Power supply',
        'case' => 'Case',
        'cooler' => 'Cooler',
        'monitor' => 'Monitor',
        'peripheral' => 'Peripheral',
        'other' => 'Other',
    ];

    private const CATALOG_LIMIT = 120;

    public function __construct(private ChatbotService $gemini)
    {
    }

    public function build(array $input, ?User $user): array
    {
        $budget = (float) $input['budget'];
        $catalog = $this->catalog($budget, $user, $input['condition'] ?? 'any');

        if ($catalog->count() < 3) {
            return ['ok' => false, 'message' => 'There are not enough products in stock yet to put a PC together. Please check back soon.'];
        }

        $feedback = null;
        $result = null;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $raw = $this->gemini->complete($this->payload($input, $catalog, $feedback));
                $result = $this->resolve($this->decode($raw), $catalog, $budget);
            } catch (Throwable $e) {
                Log::error('PC builder (Gemini) failed: '.$e->getMessage());

                return ['ok' => false, 'message' => "I'm sorry, the PC builder is temporarily busy. Please try again in a few moments."];
            }

            if ($result['parts'] === []) {
                $feedback = 'Your last answer contained no valid product ids. Only use ids from the catalog.';
                continue;
            }

            if ($result['total'] <= $budget) {
                break;
            }

            $feedback = 'Your last build cost '.number_format($result['total'], 2).' JOD which is OVER the budget of '
                .number_format($budget, 2).' JOD. Choose cheaper parts so the total is at most the budget.';
        }

        if (! $result || $result['parts'] === []) {
            return ['ok' => false, 'message' => 'I could not put together a build from the current stock. Try a different budget or fewer preferences.'];
        }

        if ($result['total'] > $budget) {
            $result['warnings'][] = 'This build is slightly over your budget with the parts currently in stock.';
        }

        return ['ok' => true, 'budget' => $budget] + $result;
    }

    private function catalog(float $budget, ?User $user, string $condition): Collection
    {
        return Product::available()
            ->where('stock_quantity', '>', 0)
            ->where('price', '<=', $budget)
            ->when($user, fn ($q) => $q->where('seller_id', '!=', $user->id))
            ->when(in_array($condition, ['new', 'used'], true), fn ($q) => $q->where('condition_type', $condition))
            ->with(['category:id,name', 'primaryImage'])
            ->orderByDesc('price')
            ->limit(self::CATALOG_LIMIT)
            ->get();
    }

    private function payload(array $input, Collection $catalog, ?string $feedback): array
    {
        $lines = $catalog->map(fn (Product $p) => implode(' | ', [
            'id='.$p->id,
            $p->name,
            'brand='.($p->brand ?: '-'),
            'category='.($p->category?->name ?: '-'),
            'price='.number_format((float) $p->price, 2, '.', ''),
            $p->condition_type,
            'stock='.$p->stock_quantity,
            Str::limit(preg_replace('/\s+/', ' ', strip_tags((string) $p->description)), 140),
        ]))->implode("\n");

        $roles = implode(', ', array_keys(self::ROLES));

        $system = <<<TXT
You are the PC-building expert of JO-Marketplace, an online marketplace in Jordan. Prices are in Jordanian dinar (JOD).
You assemble a computer ONLY from the products in the CATALOG below. Never invent products, ids or prices.

Rules:
- Pick at most one product per part type, except "peripheral" and "other" which may repeat. Each product id may be used once. Quantity is always 1.
- Part types (use exactly these keys): {$roles}.
- Decide each product's part type yourself from its name, brand, category and description.
- The total price of all chosen parts MUST NOT exceed the budget. Use most of the budget wisely, spending more on what matters for the stated use.
- The parts must be compatible (CPU socket with motherboard, RAM generation with motherboard, enough power supply for the GPU, case size). If the catalog does not allow a fully compatible choice, leave the part out and explain it in "warnings".
- A working PC needs at least: cpu, motherboard, ram, storage, psu, case. Add gpu unless the CPU has integrated graphics or the user wants none. Add cooler when the CPU needs one. Add monitor/peripheral parts only when the user asked for extras and the catalog has them.
- If the catalog lacks a needed part type, put it in "missing" as a short phrase.
- Respect the user's preferences and notes as far as the catalog allows.
- Reply in the same language as the user's notes if present, otherwise English.

Return ONLY JSON in this shape:
{"summary":"2-3 sentences on what this build is good for","parts":[{"role":"cpu","product_id":123,"reason":"one short sentence"}],"warnings":["..."],"missing":["..."]}
TXT;

        $prefs = [
            'Budget: '.number_format((float) $input['budget'], 2).' JOD (hard maximum)',
            'Main use: '.($input['use'] ?? 'general'),
            'Condition: '.($input['condition'] ?? 'any'),
            'CPU brand: '.($input['cpu_brand'] ?? 'any'),
            'GPU brand: '.($input['gpu_brand'] ?? 'any'),
            'Priorities: '.(empty($input['priorities']) ? 'none' : implode(', ', $input['priorities'])),
            'Extra notes from the user: '.(trim((string) ($input['notes'] ?? '')) ?: 'none'),
        ];

        $text = "USER REQUEST\n".implode("\n", $prefs)."\n\nCATALOG (id | name | brand | category | price | condition | stock | description)\n".$lines;

        if ($feedback) {
            $text .= "\n\nCORRECTION: ".$feedback;
        }

        return [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $text]]]],
            'generationConfig' => ['maxOutputTokens' => 4096, 'responseMimeType' => 'application/json', 'temperature' => 0.4],
        ];
    }

    private function decode(string $raw): array
    {
        $raw = trim(preg_replace('/^```(?:json)?|```$/m', '', $raw));
        $data = json_decode($raw, true);

        if (! is_array($data)) {
            throw new \RuntimeException('Gemini did not return valid JSON: '.Str::limit($raw, 200));
        }

        return $data;
    }

    private function resolve(array $data, Collection $catalog, float $budget): array
    {
        $byId = $catalog->keyBy('id');
        $usedIds = [];
        $usedRoles = [];
        $parts = [];
        $total = 0.0;

        foreach ((array) ($data['parts'] ?? []) as $row) {
            $id = (int) ($row['product_id'] ?? 0);
            $role = (string) ($row['role'] ?? 'other');
            $role = array_key_exists($role, self::ROLES) ? $role : 'other';

            if (! $byId->has($id) || isset($usedIds[$id])) {
                continue;
            }

            if (! in_array($role, ['peripheral', 'other'], true) && isset($usedRoles[$role])) {
                continue;
            }

            $usedIds[$id] = true;
            $usedRoles[$role] = true;

            $product = $byId[$id];
            $total += (float) $product->price;

            $parts[] = [
                'role' => $role,
                'label' => self::ROLES[$role],
                'reason' => Str::limit(trim((string) ($row['reason'] ?? '')), 220),
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'brand' => $product->brand,
                    'price' => round((float) $product->price, 2),
                    'condition' => $product->condition_type,
                    'stock' => $product->stock_quantity,
                    'url' => route('products.show', $product),
                    'image' => $product->primaryImage?->url(),
                ],
            ];
        }

        $order = array_flip(array_keys(self::ROLES));
        usort($parts, fn ($a, $b) => $order[$a['role']] <=> $order[$b['role']]);

        $clean = fn ($list) => array_values(array_map(
            fn ($t) => Str::limit(trim((string) $t), 220),
            array_filter((array) $list, fn ($t) => is_string($t) && trim($t) !== '')
        ));

        return [
            'summary' => Str::limit(trim((string) ($data['summary'] ?? '')), 600),
            'parts' => $parts,
            'total' => round($total, 2),
            'remaining' => round($budget - $total, 2),
            'warnings' => $clean($data['warnings'] ?? []),
            'missing' => $clean($data['missing'] ?? []),
        ];
    }
}
