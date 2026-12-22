@extends('layouts.admin')

@section('title', 'Edit product')

@section('actions')
    <a href="{{ route('products.show', $product->id) }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm"><x-icon name="external" /> View in store</a>
@endsection

@section('content')
    @include('admin.products._form', ['action' => route('admin.products.update', $product->id)])
@endsection
