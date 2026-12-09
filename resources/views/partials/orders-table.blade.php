@php
    $itemsFor = $itemsFor ?? null;
    $canUpdateItems = $canUpdateItems ?? false;
    $key = $key ?? 'orders';
    $cols = 7 + (($showBuyer ?? false) ? 1 : 0);
@endphp
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 1%;"><span class="visually-hidden">Items</span></th>
                    <th>Order #</th>
                    @if($showBuyer ?? false)<th>Buyer</th>@endif
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    @php
                        $lines = $itemsFor ? $order->items->where('seller_id', $itemsFor) : $order->items;
                        $rowId = $key.'-items-'.$order->id;
                    @endphp
                    <tr>
                        <td class="text-nowrap">
                            @if($lines->isNotEmpty())
                                <button type="button" class="btn btn-sm btn-outline-secondary jo-items-toggle"
                                        data-bs-toggle="collapse" data-bs-target="#{{ $rowId }}"
                                        aria-expanded="false" aria-controls="{{ $rowId }}"
                                        title="Show items" aria-label="Show items">
                                    <i class="bi bi-chevron-down" aria-hidden="true"></i> {{ $lines->count() }}
                                </button>
                            @endif
                        </td>
                        <td><a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">{{ $order->order_number }}</a></td>
                        @if($showBuyer ?? false)<td>{{ $order->user->displayName() }}</td>@endif
                        <td>{{ $order->created_at?->format('Y-m-d H:i') }}</td>
                        <td>{{ number_format($order->total_amount, 2) }} JOD</td>
                        <td>@include('partials.status-badge', ['status' => $order->order_status])</td>
                        <td>@include('partials.status-badge', ['status' => $order->payment?->payment_status])</td>
                        <td class="text-end">
                            <a class="jo-icon-btn" href="{{ route('orders.show', $order) }}" title="View" aria-label="View"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                    @if($lines->isNotEmpty())
                        <tr class="jo-items-row">
                            <td colspan="{{ $cols }}" class="p-0 border-0">
                                <div class="collapse" id="{{ $rowId }}">
                                    <div class="p-3 bg-body-tertiary border-top">
                                        @include('partials.order-items-inline', ['lines' => $lines, 'showSeller' => $showSeller ?? false, 'canUpdate' => $canUpdateItems])
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="{{ $cols }}" class="text-center text-muted py-4">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $orders->links() }}</div>
