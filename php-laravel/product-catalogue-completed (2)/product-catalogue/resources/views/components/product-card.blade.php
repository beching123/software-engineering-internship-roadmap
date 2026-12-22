@props(['product'])
{{-- One product in a grid on the store. $product->image_url / formatted_price are defined on the Product model. --}}
<a href="{{ route('products.show', $product->id) }}" class="product-card">
    <div class="product-card__media">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" width="640" height="800">
    </div>
    <div class="product-card__body">
        <p class="product-card__cat">{{ $product->category?->name }}</p>
        <h3 class="product-card__name">{{ $product->name }}</h3>
        <p class="price">{{ $product->formatted_price }}</p>
    </div>
</a>
