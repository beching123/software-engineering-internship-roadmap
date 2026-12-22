@extends('layouts.admin')

@section('title', 'Categories')

@section('actions')
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> New category</a>
@endsection

@section('content')
    <section class="panel">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Category</th>
                        <th scope="col">Image folder</th>
                        <th scope="col" class="num">Products</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td>
                                <strong>{{ $category->name }}</strong>
                                @if ($category->id === 1) <span class="badge badge-muted" style="margin-left:.5rem"><x-icon name="lock" /> Protected</span> @endif
                            </td>
                            <td><code class="slug">{{ $category->folder_name }}</code></td>
                            <td class="num">{{ $category->products_count }}</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('admin.products.index', ['category' => $category->id]) }}" class="btn btn-outline btn-sm">View products</a>
                                    <a href="{{ route('admin.categories.edit', $category->id) }}" class="btn btn-soft btn-sm"><x-icon name="edit" /> Rename</a>
                                    @if ($category->id !== 1)
                                        <button type="button" class="btn btn-danger-soft btn-sm"
                                            data-confirm-delete
                                            data-action="{{ route('admin.categories.destroy', $category->id) }}"
                                            data-title="Delete this category?"
                                            data-message="Are you sure you want to delete &ldquo;{{ $category->name }}&rdquo;?{{ $category->products_count > 0 ? ' Its ' . $category->products_count . ' ' . Str::plural('product', $category->products_count) . ' will be moved to the Default category.' : '' }} This action cannot be undone."
                                            data-confirm-label="Delete category">
                                            <x-icon name="trash" /> Delete
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <p class="hint">The <strong>Default</strong> category cannot be deleted. When you delete another category, its products are moved there so nothing is lost.</p>
@endsection
