<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductImageController extends Controller
{
    public function store(Request $request)
    {
        $me = auth()->user();

        if (! $me->isAdmin() && ! $me->isSeller()) {
            abort(403);
        }

        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'images' => 'required|array|min:1|max:10',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_primary' => 'nullable|boolean',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        if (! $me->isAdmin() && $product->seller_id !== $me->id) {
            abort(403);
        }

        $hadPrimary = $product->images()->where('is_primary', true)->exists();
        $wantsPrimary = $request->boolean('is_primary') || ! $hadPrimary;

        if ($wantsPrimary) {
            $product->images()->update(['is_primary' => false]);
        }

        foreach ($request->file('images') as $index => $file) {
            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => $file->store('products', 'public'),
                'is_primary' => $wantsPrimary && $index === 0,
            ]);
        }

        $count = count($request->file('images'));

        return redirect()->route('products.show', $product)
            ->withFragment('pictures')
            ->with('success', $count === 1 ? 'Picture uploaded.' : "{$count} pictures uploaded.");
    }

    public function file(ProductImage $productImage)
    {
        $disk = Storage::disk('public');

        abort_unless($disk->exists($productImage->image_path), 404);

        return $disk->response($productImage->image_path, null, ['Cache-Control' => 'public, max-age=86400']);
    }

    public function update(Request $request, ProductImage $productImage)
    {
        $productImage = $this->manageable($productImage);

        $makePrimary = $request->boolean('is_primary');

        if ($makePrimary) {
            $productImage->product->images()->update(['is_primary' => false]);
            $productImage->update(['is_primary' => true]);
        } elseif ($productImage->is_primary) {
            $other = $productImage->product->images()->where('id', '!=', $productImage->id)->orderBy('id')->first();

            if (! $other) {
                return back()->with('danger', 'This is the only picture of the product, so it stays primary. Upload another picture first.');
            }

            $productImage->update(['is_primary' => false]);
            $other->update(['is_primary' => true]);
        }

        return back()->with('success', 'Picture settings saved.');
    }

    public function destroy(ProductImage $productImage)
    {
        $productImage = $this->manageable($productImage);
        $product = $productImage->product;
        $wasPrimary = $productImage->is_primary;

        Storage::disk('public')->delete($productImage->image_path);
        $productImage->delete();

        if ($wasPrimary && $product) {
            $product->images()->orderBy('id')->first()?->update(['is_primary' => true]);
        }

        return back()->with('danger', 'Picture deleted.');
    }

    private function manageable(ProductImage $productImage): ProductImage
    {
        $me = auth()->user();

        if ($me->isAdmin()) {
            return ProductImage::findOrFail($productImage->id);
        }

        abort_unless($me->isSeller(), 403);

        return ProductImage::whereHas('product', fn ($query) => $query->where('seller_id', $me->id))
            ->findOrFail($productImage->id);
    }
}
