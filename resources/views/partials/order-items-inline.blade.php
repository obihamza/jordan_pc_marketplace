<table class="table table-sm align-middle mb-0 bg-transparent">
    <thead>
        <tr>
            <th>Product</th>
            @if($showSeller ?? false)<th>Seller</th>@endif
            <th>Qty</th>
            <th>Unit price</th>
            <th>Subtotal</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($lines as $line)
            <tr>
                <td>{{ $line->product_name }}</td>
                @if($showSeller ?? false)<td>{{ $line->seller?->official_name }}</td>@endif
                <td>{{ $line->quantity }}</td>
                <td>{{ number_format($line->unit_price, 2) }} JOD</td>
                <td>{{ number_format($line->subtotal, 2) }} JOD</td>
                <td>
                    @include('partials.status-badge', ['status' => $line->item_status])
                    @if($canUpdate ?? false)
                        @include('partials.item-status-form', ['item' => $line])
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
