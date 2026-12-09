<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderItemController extends Controller
{
    public function update(Request $request, OrderItem $orderItem)
    {
        $me = auth()->user();

        abort_unless($me->isSeller(), 403);

        $item = OrderItem::where('seller_id', $me->id)->findOrFail($orderItem->id);

        $validated = $request->validate([
            'item_status' => 'required|in:pending,confirmed,processing,shipped,delivered,cancelled',
        ]);

        $new = $validated['item_status'];

        if ($item->item_status === $new) {
            return back();
        }

        if ($item->item_status === 'cancelled') {
            return back()->with('danger', 'A cancelled item can not be changed.');
        }

        if ($new === 'cancelled' && $item->item_status === 'delivered') {
            return back()->with('danger', 'A delivered item can not be cancelled.');
        }

        DB::transaction(function () use ($item, $new) {
            if ($new === 'cancelled') {
                $product = Product::withTrashed()->find($item->product_id);

                $product?->increment('stock_quantity', $item->quantity);

                if ($product && $product->listing_status === 'sold') {
                    $product->update(['listing_status' => 'available']);
                }
            }

            $item->update(['item_status' => $new]);
            $item->order->syncStatusFromItems();
        });

        return back()->with($new === 'cancelled' ? 'danger' : 'success', $new === 'cancelled' ? 'Item cancelled and returned to stock.' : 'Item status updated.');
    }
}
