@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <section class="hero container" aria-labelledby="hero-title">
        <div class="hero-card">
            <div class="hero-copy">
                <h1 id="hero-title">Find the piece that feels like you</h1>
                <p>
                    @if ($stats['total'] > 0)
                        {{ $stats['total'] }} {{ Str::plural('product', $stats['total']) }} across {{ $categories->count() }} {{ Str::plural('category', $categories->count()) }}.
                        Browse by category or search for exactly what you need.
                    @else
                        Our catalogue is being put together. Check back soon.
                    @endif
                </p>
                <div class="hero-actions">
                    <a href="{{ route('products.index') }}" class="btn btn-primary">Shop the collection</a>
                    @if ($categories->isNotEmpty())
                        <a href="#categories" class="btn btn-outline">Browse categories</a>
                    @endif
                </div>
            </div>

            <div class="hero-visual">
                <img src="{{ asset('images/hero-bags.jpg') }}" alt="Smiling woman carrying shopping bags" width="736" height="736">
                @if ($newest)
                    <a href="{{ route('products.show', $newest->id) }}" class="hero-chip">
                        <img src="{{ $newest->image_url }}" alt="">
                        <div>
                            <small>Just added</small>
                            <strong>{{ Str::limit($newest->name, 26) }}</strong>
                            <span>{{ $newest->formatted_price }}</span>
                        </div>
                    </a>
                @endif
            </div>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="section container" id="categories" aria-labelledby="cat-title">
            <div class="section-head">
                <div>
                    <h2 id="cat-title">Shop by category</h2>
                    <p>Start with what you are looking for.</p>
                </div>
                <a href="{{ route('products.index') }}" class="text-link">View all products</a>
            </div>
            <div class="category-grid">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->id]) }}" class="category-card">
                        <div>
                            <h3>{{ $category->name }}</h3>
                            <p>{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</p>
                        </div>
                        @if ($category->coverProduct)
                            <img src="{{ $category->coverProduct->image_url }}" alt="" loading="lazy">
                        @endif
                    </a>
                @endforeach
            </div>
        </section>

        <section class="section container" aria-labelledby="new-title">
            <div class="section-head">
                <div>
                    <h2 id="new-title">New arrivals</h2>
                    <p>The latest additions to the catalogue.</p>
                </div>
                <a href="{{ route('products.index') }}" class="text-link">See everything</a>
            </div>
            <div class="product-grid">
                @foreach ($featured as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>

        <section class="section container" aria-labelledby="banner-title">
            <div class="banner">
                <div>
                    <h2 id="banner-title">The whole catalogue, one search away</h2>
                    <p>Look for a piece by name, or narrow things down by category and see only what matters to you.</p>
                    <a href="{{ route('products.index') }}" class="btn btn-primary">Browse all products</a>
                </div>
                <dl class="banner-stats">
                    <div><dt>Products</dt><dd>{{ $stats['total'] }}</dd></div>
                    <div><dt>Categories</dt><dd>{{ $categories->count() }}</dd></div>
                    <div><dt>Prices start at</dt><dd>{{ config('catalogue.currency') }}{{ number_format($stats['lowest_price'], 2) }}</dd></div>
                </dl>
            </div>
        </section>
    @else
        <section class="section container">
            <div class="empty-state">
                <h2>Nothing in the catalogue yet</h2>
                <p>Products will appear here as soon as they are added.</p>
                @auth
                    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Add the first product</a>
                @endauth
            </div>
        </section>
    @endif
@endsection
