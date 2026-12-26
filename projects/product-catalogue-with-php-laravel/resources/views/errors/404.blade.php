@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
    <div class="container not-found">
        <div class="not-found__code">404</div>
        <h1>We could not find that page</h1>
        <p>The page or product you are looking for may have been removed or the link may be wrong.</p>
        <a href="{{ route('products.index') }}" class="btn btn-primary">Browse the shop</a>
    </div>
@endsection
