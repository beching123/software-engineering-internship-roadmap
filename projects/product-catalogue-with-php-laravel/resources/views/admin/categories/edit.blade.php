@extends('layouts.admin')

@section('title', 'Rename category')

@section('content')
    @include('admin.categories._form', ['action' => route('admin.categories.update', $category->id)])
@endsection
