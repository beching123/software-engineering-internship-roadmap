@extends('layouts.admin')

@section('title', 'New category')

@section('content')
    @include('admin.categories._form', ['action' => route('admin.categories.store')])
@endsection
