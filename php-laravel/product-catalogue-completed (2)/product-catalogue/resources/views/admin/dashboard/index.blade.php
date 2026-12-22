@extends('layouts.admin')

@section('title', 'Dashboard')

@section('actions')
    <a href="{{ route('admin.categories.create') }}" class="btn btn-soft btn-sm"><x-icon name="plus" /> New category</a>
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> New product</a>
@endsection

@section('content')
    <p style="font-size:1.05rem;color:var(--color-muted)">
        Welcome back, <strong style="color:var(--color-ink)">{{ auth()->user()->username }}</strong>. Here is how the catalogue looks today.
    </p>

    <dl class="stats">
        <div class="stat">
            <span class="stat__icon"><x-icon name="box" /></span>
            <div><dt>Products</dt><dd>{{ $stats['total'] }}</dd></div>
        </div>
        <div class="stat">
            <span class="stat__icon"><x-icon name="tag" /></span>
            <div><dt>Categories</dt><dd>{{ $categoryCount }}</dd></div>
        </div>
        <div class="stat">
            <span class="stat__icon"><x-icon name="coins" /></span>
            <div><dt>Average price</dt><dd>{{ config('catalogue.currency') }}{{ number_format($stats['average_price'], 2) }}</dd></div>
        </div>
    </dl>

    <div class="dash-grid">
        <section class="panel" aria-labelledby="recent-title">
            <div class="panel__head">
                <h2 id="recent-title">Recently added</h2>
                <a href="{{ route('admin.products.index') }}" class="text-link">All products</a>
            </div>
            @if ($recent->isEmpty())
                <div class="panel__body">
                    <div class="empty-state">
                        <h3>No products yet</h3>
                        <p>Add your first product to start building the catalogue.</p>
                        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Add a product</a>
                    </div>
                </div>
            @else
                <ul class="recent-list">
                    @foreach ($recent as $product)
                        <li>
                            <img src="{{ $product->image_url }}" alt="" loading="lazy">
                            <div>
                                <strong>{{ $product->name }}</strong>
                                <small>{{ $product->category?->name }}</small>
                            </div>
                            <span class="price">{{ $product->formatted_price }}</span>
                            <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-outline btn-sm">Edit</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel" aria-labelledby="bycat-title">
            <div class="panel__head">
                <h2 id="bycat-title">Products by category</h2>
                <a href="{{ route('admin.categories.index') }}" class="text-link">Manage</a>
            </div>
            <div class="panel__body">
                @php($max = max(1, $categories->max('products_count')))
                <ul class="bar-list">
                    @foreach ($categories as $category)
                        <li>
                            <div class="bar-list__row">
                                <span>{{ $category->name }}</span>
                                <span>{{ $category->products_count }}</span>
                            </div>
                            <div class="bar"><i style="width: {{ round($category->products_count / $max * 100) }}%"></i></div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    </div>
@endsection
