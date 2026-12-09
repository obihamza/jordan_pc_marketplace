@php
    $me = auth()->user();
    $canManage = $me && ($me->isAdmin() || $product->seller_id == $me->id);
    $avgRating = $product->reviews->avg('rating');
    $canReview = $me && ! $me->isAdmin() && ! $canManage
        && \App\Models\Product::reviewableBy($me)->whereKey($product->id)->exists();
    $images = $product->images->sortByDesc('is_primary');
@endphp

<div class="row g-4">
    <div class="col-md-5">
        @if($images->isNotEmpty())
            <img src="{{ $images->first()->url() }}" alt="{{ $product->name }}"
                 class="img-fluid rounded border mb-2 w-100" style="max-height: 380px; object-fit: cover;">

            @if(! $canManage && $images->count() > 1)
                <div class="d-flex flex-wrap gap-2">
                    @foreach($images->skip(1) as $image)
                        <img src="{{ $image->url() }}" alt="" class="rounded border" loading="lazy" decoding="async"
                             style="width: 80px; height: 80px; object-fit: cover;">
                    @endforeach
                </div>
            @endif
        @else
            <div class="bg-secondary-subtle text-muted d-flex align-items-center justify-content-center rounded" style="height: 300px;">No image</div>
        @endif

        @if($canManage)
            <div class="card mt-3" id="pictures">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-images text-orange"></i> Pictures ({{ $images->count() }})</span>
                    <span class="small text-muted">Click a picture for its settings</span>
                </div>
                <div class="card-body">
                    @if($images->isNotEmpty())
                        <div class="row g-2 mb-3">
                            @foreach($images as $image)
                                @php
                                    $settingsData = 'data-image-settings data-action="'.e(route('product-images.update', $image)).'" data-src="'.e($image->url()).'" data-product="'.e($product->name).'" data-primary="'.($image->is_primary ? '1' : '0').'"';
                                @endphp
                                <div class="col-6 col-sm-4 col-md-6 col-xl-4">
                                    <div class="jo-pic position-relative">
                                        <button type="button" class="btn p-0 border-0 bg-transparent w-100" {!! $settingsData !!} title="Picture settings" aria-label="Open picture settings">
                                            <img src="{{ $image->url() }}" alt="" class="rounded border w-100" loading="lazy" decoding="async">
                                        </button>
                                        @if($image->is_primary)
                                            <span class="badge text-bg-success position-absolute top-0 start-0 m-1">Primary</span>
                                        @endif
                                        <div class="position-absolute bottom-0 end-0 m-1 d-flex gap-1">
                                            <button type="button" class="jo-icon-btn" {!! $settingsData !!} title="Picture settings" aria-label="Picture settings"><i class="bi bi-gear"></i></button>
                                            @include('partials.delete-button', ['icon' => true, 'action' => route('product-images.destroy', $image), 'label' => 'Delete', 'confirm' => 'Delete this picture?'])
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted small">This product has no pictures yet. Upload the first one below.</p>
                    @endif

                    <form action="{{ route('product-images.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <label for="pictureFiles" class="form-label">Add pictures</label>
                        <input type="file" name="images[]" id="pictureFiles" multiple required accept="image/png,image/jpeg,image/webp"
                               class="form-control @if($errors->has('images') || $errors->has('images.*')) is-invalid @endif">
                        @if($errors->has('images') || $errors->has('images.*'))
                            <div class="invalid-feedback">{{ $errors->first('images') ?: $errors->first('images.*') }}</div>
                        @endif
                        <div class="form-text">JPG, PNG or WebP, up to 2 MB each, up to 10 at a time.</div>

                        @if($images->isNotEmpty())
                            <div class="form-check mt-2">
                                <input type="hidden" name="is_primary" value="0">
                                <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="pictureMakePrimary">
                                <label class="form-check-label" for="pictureMakePrimary">Make the first new picture the primary one</label>
                            </div>
                        @endif

                        <button type="submit" class="btn btn-primary btn-sm mt-3"><i class="bi bi-upload"></i> Upload</button>
                    </form>
                </div>
            </div>

            @include('partials.image-settings-modal')
        @endif
    </div>

    <div class="col-md-7">
        <h1 class="h3">{{ $product->name }}</h1>

        <div class="mb-2">
            <span class="badge text-bg-secondary">{{ $product->category?->name }}</span>
            <span class="badge text-bg-secondary">{{ ucfirst($product->condition_type) }}</span>
            @include('partials.status-badge', ['status' => $product->listing_status])
        </div>

        <div class="fs-3 fw-bold mb-2">{{ number_format($product->price, 2) }} JOD</div>

        <dl class="row mb-3">
            @if($product->brand)
                <dt class="col-sm-3">Brand</dt><dd class="col-sm-9">{{ $product->brand }}</dd>
            @endif
            @if($product->product_variant)
                <dt class="col-sm-3">Variant</dt><dd class="col-sm-9">{{ $product->product_variant }}</dd>
            @endif
            <dt class="col-sm-3">In stock</dt><dd class="col-sm-9">{{ $product->stock_quantity }}</dd>
            <dt class="col-sm-3">Seller</dt>
            <dd class="col-sm-9">
                @if($product->seller)
                    <a href="{{ route('sellers.show', $product->seller) }}" class="text-decoration-none">{{ $product->seller->official_name }}</a>
                @else
                    <span class="text-muted">Unknown</span>
                @endif
            </dd>
            <dt class="col-sm-3">Rating</dt>
            <dd class="col-sm-9">
                @if($avgRating)
                    <span class="text-warning">{{ str_repeat('★', (int) round($avgRating)) }}{{ str_repeat('☆', 5 - (int) round($avgRating)) }}</span>
                    {{ number_format($avgRating, 1) }} ({{ $product->reviews->count() }})
                @else
                    <span class="text-muted">No reviews yet</span>
                @endif
            </dd>
        </dl>

        <p style="white-space: pre-line;">{{ $product->description }}</p>

        @if(! $me && $product->listing_status === 'available' && $product->stock_quantity > 0)
            <a href="{{ route('login') }}" class="btn btn-primary mb-3">Login to buy</a>
        @elseif($me && ! $me->isAdmin() && ! $canManage && $product->listing_status === 'available' && $product->stock_quantity > 0)
            <form action="{{ route('cart-items.store') }}" method="POST" class="d-flex gap-2 mb-3" style="max-width: 320px;">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock_quantity }}" class="form-control">
                <button class="btn btn-primary text-nowrap">Add to cart</button>
            </form>
        @endif

        <div class="d-flex flex-wrap gap-2">
            @if($canReview)
                <a href="{{ route('reviews.create', ['product_id' => $product->id]) }}" class="btn btn-outline-secondary">Write a review</a>
            @endif

            @if($canManage)
                <a class="jo-icon-btn" href="{{ route('products.edit', $product) }}" title="Edit" aria-label="Edit"><i class="bi bi-pencil-square"></i></a>
                @include('partials.delete-button', ['icon' => true, 'action' => route('products.destroy', $product), 'class' => 'btn-outline-danger'])
            @endif

            <a href="{{ route('products.index') }}" class="btn btn-link">Back to products</a>
        </div>
    </div>
</div>

<h2 class="h5 mt-5">Reviews ({{ $product->reviews->count() }})</h2>
@forelse($product->reviews as $review)
    <div class="card mb-2">
        <div class="card-body py-2">
            <div class="d-flex justify-content-between">
                <strong>{{ $review->user?->displayName() }}</strong>
                <span class="text-warning">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
            </div>
            <div style="white-space: pre-line;">{{ $review->comment }}</div>
            <div class="small text-muted">{{ $review->created_at?->diffForHumans() }}</div>
        </div>
    </div>
@empty
    <div class="text-muted">Nobody has reviewed this product yet.</div>
@endforelse
