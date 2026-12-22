@extends('layouts.app')

@section('title', $product->name)
@section('description', Str::limit($product->description ?: $product->name, 150))

@section('content')
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
            <a href="{{ route('products.index') }}">Shop</a><span aria-hidden="true">/</span>
            <a href="{{ route('products.index', ['category' => $product->category_id]) }}">{{ $product->category?->name }}</a><span aria-hidden="true">/</span>
            <span aria-current="page">{{ $product->name }}</span>
        </nav>

        <article class="product-page">
            <div class="product-page__media">
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="800" height="1000">
            </div>

            <div class="product-page__info">
                <a href="{{ route('products.index', ['category' => $product->category_id]) }}" class="badge">{{ $product->category?->name }}</a>
                <h1>{{ $product->name }}</h1>
                <p class="price product-page__price">{{ $product->formatted_price }}</p>

                @if (filled($product->description))
                    <p class="product-page__desc">{{ $product->description }}</p>
                @endif

                <div class="product-page__actions">
                    <a href="{{ route('products.index', ['category' => $product->category_id]) }}" class="btn btn-primary">More in {{ $product->category?->name }}</a>
                    <a href="{{ route('products.index') }}" class="btn btn-outline"><x-icon name="arrow-left" /> Back to shop</a>
                </div>
            </div>
        </article>

        @if ($related->isNotEmpty())
            <section class="section" aria-labelledby="related-title">
                <div class="section-head">
                    <h2 id="related-title">You might also like</h2>
                </div>
                <div class="product-grid">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
