{{--
    Product card (reusable partial)
    Expected variable: $product - an App\Models\Product with its category loaded.
--}}
<div class="product-card">
    {{-- Image --}}
    <a class="product-thumb" href="{{ route('products.show', $product) }}">
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
        @if ($product->isOutOfStock())
            <span class="badge-stock out">Out of stock</span>
        @elseif ($product->isLowStock())
            <span class="badge-stock low">Only {{ $product->stock }} left</span>
        @else
            <span class="badge-stock">In stock</span>
        @endif
    </a>

    {{-- Body --}}
    <div class="product-body">
        <div class="product-category">{{ $product->category?->name ?? 'Uncategorised' }}</div>
        <h3 class="product-name">
            <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
        </h3>
        <p class="product-desc">{{ $product->description ?? '' }}</p>
        <div class="product-price">{{ format_price($product->price) }}</div>
    </div>

    {{-- Actions --}}
    <div class="product-actions">
        <a class="btn btn-outline" href="{{ route('products.show', $product) }}">View Details</a>

        <form action="{{ route('cart.store') }}" method="post">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="qty" value="1">
            <button type="submit" class="btn btn-primary btn-block" @disabled($product->isOutOfStock())>
                {{ $product->isOutOfStock() ? 'Out of Stock' : 'Add to Cart' }}
            </button>
        </form>
    </div>
</div>