@extends('layouts.admin')

@section('title', 'Products')

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> New product</a>
@endsection

@section('content')
    <section class="panel">
        <form class="filters" method="GET" action="{{ route('admin.products.index') }}" role="search">
            <div class="search">
                <x-icon name="search" />
                <label class="sr-only" for="admin-q">Search products</label>
                <input class="input" id="admin-q" type="search" name="q" value="{{ $search }}" placeholder="Search by name">
            </div>
            <label class="sr-only" for="admin-cat">Category</label>
            <select class="select" id="admin-cat" name="category" onchange="this.form.submit()">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($activeCategory === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="btn btn-soft" type="submit">Search</button>
            @if ($search !== '' || $activeCategory)
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Clear</a>
            @endif
        </form>

        @if ($products->isEmpty())
            <div class="panel__body">
                <div class="empty-state">
                    <h3>{{ ($search !== '' || $activeCategory) ? 'No products match your filters' : 'No products yet' }}</h3>
                    <p>{{ ($search !== '' || $activeCategory) ? 'Try a different search or clear the filters.' : 'Add your first product to start building the catalogue.' }}</p>
                    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Add a product</a>
                </div>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Category</th>
                            <th scope="col" class="num">Price</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <div class="cell-product">
                                        <img src="{{ $product->image_url }}" alt="" loading="lazy">
                                        <div>
                                            <strong>{{ $product->name }}</strong>
                                            <small>{{ Str::limit($product->description, 70) ?: 'No description' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge">{{ $product->category?->name }}</span></td>
                                <td class="num"><span class="price">{{ $product->formatted_price }}</span></td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('products.show', $product->id) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">View</a>
                                        <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-soft btn-sm"><x-icon name="edit" /> Edit</a>
                                        <button type="button" class="btn btn-danger-soft btn-sm"
                                            data-confirm-delete
                                            data-action="{{ route('admin.products.destroy', $product->id) }}"
                                            data-title="Delete this product?"
                                            data-message="Are you sure you want to delete &ldquo;{{ $product->name }}&rdquo;? This action cannot be undone."
                                            data-confirm-label="Delete product">
                                            <x-icon name="trash" /> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="table-foot">{{ $products->links() }}</div>
        @endif
    </section>
@endsection
