@extends('layouts.admin')

@section('title', 'Add Product')

@section('content')

    <div class="admin-page-head">
        <div>
            <h1>Add Product</h1>
            <p>Create a new product. It will appear on the website immediately.</p>
        </div>
        <a href="{{ route('admin.products.index') }}" class="btn btn-outline">&larr; Back to Products</a>
    </div>

    @include('admin.products._form', ['product' => $product, 'categories' => $categories])

@endsection
