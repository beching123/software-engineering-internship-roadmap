@extends('layouts.admin')

@section('title', 'New product')

@section('content')
    @include('admin.products._form', ['action' => route('admin.products.store')])
@endsection
