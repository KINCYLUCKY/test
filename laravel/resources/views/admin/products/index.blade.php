@extends('layouts.admin')

@section('title', 'Products')

@section('content')

    <div class="admin-page-head">
        <div>
            <h1>Products</h1>
            <p>{{ $products->total() }} product{{ $products->total() === 1 ? '' : 's' }} in the catalogue.</p>
        </div>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ Add Product</a>
    </div>

    <form class="filter-row" action="{{ route('admin.products.index') }}" method="get">
        <input class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Search products...">
        <select class="form-control" name="category" style="max-width:200px;">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($activeCategory === $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <button class="btn btn-outline" type="submit">Filter</button>
        @if ($search !== '' || $activeCategory)
            <a href="{{ route('admin.products.index') }}" class="btn btn-ghost">Clear</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Added</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <div class="cell-product">
                                <img class="thumb-sm" src="{{ $product->imageUrl() }}" alt="">
                                <span>
                                    <strong>{{ $product->name }}</strong>
                                    <small>ID: {{ $product->id }}</small>
                                </span>
                            </div>
                        </td>
                        <td>{{ $product->category?->name ?? '—' }}</td>
                        <td class="num">{{ format_price($product->price) }}</td>
                        <td>
                            @if ($product->isOutOfStock())
                                <span class="pill pill-out">Out of stock</span>
                            @elseif ($product->isLowStock())
                                <span class="pill pill-low">{{ $product->stock }} left</span>
                            @else
                                <span class="pill pill-ok">{{ $product->stock }} in stock</span>
                            @endif
                        </td>
                        <td>{{ $product->created_at->format('d M Y') }}</td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-outline btn-sm" href="{{ route('products.show', $product) }}" target="_blank">View</a>
                                <a class="btn btn-outline btn-sm" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="post"
                                      data-confirm="Delete {{ $product->name }}? This cannot be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state" style="border:0;padding:40px 10px;">
                                <div class="icon">📦</div>
                                <h3>No products found</h3>
                                <p>Add your first product to see it on the public website.</p>
                                <a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ Add Product</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:18px;">
        {!! $products->links() !!}
    </div>

@endsection
