@extends('layouts.admin')

@section('title', 'Edit Product')

@section('content')

    <div class="admin-page-head">
        <div>
            <h1>Edit Product</h1>
            <p>Update the details of <strong>{{ $product->name }}</strong>.</p>
        </div>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline">&larr; Back to Products</a>
    </div>

    @include('admin.products._form', ['product' => $product, 'categories' => $categories])

@endsection
