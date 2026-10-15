@extends('layouts.admin')

@section('title', 'Categories')

@section('content')

    <div class="admin-page-head">
        <div>
            <h1>Categories</h1>
            <p>Organise the catalogue into shop departments.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-error">
            @foreach ($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif

    <div class="admin-grid">

        {{-- ============ CATEGORY TABLE ============ --}}
        <div class="table-wrap">
            <div class="panel-head">
                <h2>All Categories</h2>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Products</th>
                        <th>Created</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <input class="form-control" type="text" name="name" form="category-{{ $category->id }}-form"
                                       value="{{ $category->name }}" required>
                            </td>
                            <td>
                                <input class="form-control" type="text" name="description" form="category-{{ $category->id }}-form"
                                       value="{{ $category->description }}">
                            </td>
                            <td class="num">{{ $category->products_count }}</td>
                            <td>{{ $category->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="row-actions">
                                    <form id="category-{{ $category->id }}-form"
                                          action="{{ route('admin.categories.update', $category) }}" method="post">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                    </form>
                                    <form action="{{ route('admin.categories.destroy', $category) }}" method="post"
                                          data-confirm="Delete the category {{ $category->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">No categories yet — add one on the right.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ============ CREATE FORM ============ --}}
        <div class="form-panel">
            <h2>Add New Category</h2>

            <form action="{{ route('admin.categories.store') }}" method="post">
                @csrf

                <div class="form-group" style="margin-bottom:16px;">
                    <label for="new-category-name">Category Name <span class="req">*</span></label>
                    <input class="form-control" type="text" id="new-category-name" name="name"
                           value="{{ old('name') }}" placeholder="e.g. Laptops" required>
                    @error('name')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group" style="margin-bottom:20px;">
                    <label for="new-category-description">Description</label>
                    <textarea class="form-control" id="new-category-description" name="description" rows="4"
                              placeholder="Short description of this department">{{ old('description') }}</textarea>
                    @error('description')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="panel-actions" style="margin-top:0;">
                    <button type="submit" class="btn btn-primary btn-block">Add Category</button>
                </div>
            </form>
        </div>

    </div>

@endsection
