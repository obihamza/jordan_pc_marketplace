<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\PcBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PcBuilderController extends Controller
{
    public const USES = [
        'gaming' => 'Gaming',
        'office' => 'Office and study',
        'creative' => 'Video editing and design',
        'programming' => 'Programming and development',
        'general' => 'Everyday use',
    ];

    public const PRIORITIES = [
        'quiet' => 'Quiet',
        'rgb' => 'RGB lighting',
        'compact' => 'Compact size',
        'wifi' => 'Wi-Fi',
        'upgradable' => 'Easy to upgrade later',
        'extras' => 'Include monitor / keyboard / mouse',
    ];

    public function index()
    {
        return view('pc-builder', [
            'uses' => self::USES,
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function generate(Request $request, PcBuilderService $builder): JsonResponse
    {
        $validated = $request->validate([
            'budget' => 'required|numeric|min:50|max:100000',
            'use' => 'required|in:'.implode(',', array_keys(self::USES)),
            'condition' => 'required|in:any,new,used',
            'cpu_brand' => 'required|in:any,intel,amd',
            'gpu_brand' => 'required|in:any,nvidia,amd,integrated',
            'priorities' => 'nullable|array|max:6',
            'priorities.*' => 'in:'.implode(',', array_keys(self::PRIORITIES)),
            'notes' => 'nullable|string|max:400',
        ]);

        $result = $builder->build($validated, $request->user());

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function addToCart(Request $request)
    {
        $me = auth()->user();

        abort_if($me->isAdmin(), 403);

        $validated = $request->validate([
            'product_ids' => 'required|array|min:1|max:15',
            'product_ids.*' => 'integer|distinct',
        ]);

        $cart = Cart::firstOrCreate(['user_id' => $me->id]);
        $added = 0;
        $skipped = 0;

        foreach (Product::available()->whereIn('id', $validated['product_ids'])->get() as $product) {
            $item = CartItem::where('cart_id', $cart->id)->where('product_id', $product->id)->first();

            if ($product->seller_id === $me->id || ($item->quantity ?? 0) + 1 > $product->stock_quantity) {
                $skipped++;
                continue;
            }

            if ($item) {
                $item->update(['quantity' => $item->quantity + 1]);
            } else {
                CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 1]);
            }

            $added++;
        }

        $cart->recalculateTotal();

        $message = "{$added} part(s) added to your cart.".($skipped ? " {$skipped} could not be added (your own product or not enough stock)." : '');

        return redirect()->route('carts.index')->with($added ? 'success' : 'danger', $message);
    }
}
