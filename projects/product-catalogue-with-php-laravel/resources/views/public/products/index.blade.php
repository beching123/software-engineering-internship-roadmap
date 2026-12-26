@extends('layouts.app')

@php($activeName = $categories->firstWhere('id', $activeCategory)?->name)

@section('title', $activeName ?? 'All products')

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>{{ $activeName ?? 'All products' }}</h1>
            <p>
                {{ $products->total() }} {{ Str::plural('product', $products->total()) }}
                @if ($search !== '') matching &ldquo;{{ $search }}&rdquo; @endif
            </p>
        </div>

        <div class="toolbar">
            <form action="{{ route('products.index') }}" method="GET" role="search">
                <x-icon name="search" />
                <label class="sr-only" for="shop-q">Search products</label>
                <input class="input" id="shop-q" type="search" name="q" value="{{ $search }}" placeholder="Search by product name">
                @if ($activeCategory) <input type="hidden" name="category" value="{{ $activeCategory }}"> @endif
            </form>

            <div class="chips" aria-label="Filter by category">
                <a class="chip {{ $activeCategory ? '' : 'is-active' }}" href="{{ route('products.index', array_filter(['q' => $search])) }}">All</a>
                @foreach ($categories as $category)
                    <a class="chip {{ $activeCategory === $category->id ? 'is-active' : '' }}"
                       href="{{ route('products.index', array_filter(['category' => $category->id, 'q' => $search])) }}">
                        {{ $category->name }} <small>{{ $category->products_count }}</small>
                    </a>
                @endforeach
            </div>
        </div>

        @if ($products->isEmpty() && $search === '' && ! $activeCategory)
            <div class="empty-state">
                <h2>The shop is empty for now</h2>
                <p>Products will appear here as soon as they are added.</p>
                <a href="{{ route('home') }}" class="btn btn-primary">Back to home</a>
            </div>
        @elseif ($products->isEmpty())
            <div class="empty-state">
                <h2>No products found</h2>
                <p>Nothing matches your search. Try a different word, or clear the filters to see everything.</p>
                <a href="{{ route('products.index') }}" class="btn btn-primary">Clear filters</a>
            </div>
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>

            {{ $products->links() }}
        @endif
    </div>
@endsection
