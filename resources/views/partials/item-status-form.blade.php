@if($item->item_status === 'cancelled')
    <div class="small text-muted mt-1">Final: a cancelled item can not be changed.</div>
@else
    <form action="{{ route('order-items.update', $item) }}" method="POST" class="d-flex gap-1 mt-1">
        @csrf
        @method('PUT')
        <select name="item_status" class="form-select form-select-sm" style="min-width: 130px;" aria-label="Item status">
            @foreach(['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'] as $s)
                @continue($s === 'cancelled' && $item->item_status === 'delivered')
                <option value="{{ $s }}" @selected($item->item_status === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm btn-primary">Save</button>
    </form>
@endif
