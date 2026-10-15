@php
    $editing = $product->exists;
@endphp

<form action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
      method="post" enctype="multipart/form-data" data-validate novalidate>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="admin-grid">
        {{-- Left: product information --}}
        <div class="form-panel">
            <h2>Product Information</h2>

            <div class="form-grid">
                <div class="form-group full">
                    <label for="name">Product Name <span class="req">*</span></label>
                    <input class="form-control" type="text" id="name" name="name"
                           value="{{ old('name', $product->name) }}" placeholder="e.g. TechBook Pro 14" required>
                    @error('name')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group full">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="6"
                              placeholder="Describe the product, its features and benefits...">{{ old('description', $product->description) }}</textarea>
                    @error('description')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="price">Price (KSh) <span class="req">*</span></label>
                    <input class="form-control" type="number" id="price" name="price" step="0.01" min="0"
                           value="{{ old('price', $product->price) }}" placeholder="85000" required>
                    @error('price')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="stock">Stock Quantity <span class="req">*</span></label>
                    <input class="form-control" type="number" id="stock" name="stock" min="0"
                           value="{{ old('stock', $product->stock) }}" placeholder="10" required>
                    @error('stock')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="form-group full">
                    <label for="category_id">Category</label>
                    <select class="form-control" id="category_id" name="category_id">
                        <option value="">— No category —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Right: image + actions --}}
        <div>
            <div class="form-panel">
                <h2>Product Image</h2>

                <div class="image-preview-box" style="margin-bottom:14px;">
                    <img id="imagePreview"
                         src="{{ $editing && $product->image ? $product->imageUrl() : asset('images/products/placeholder.svg') }}"
                         alt="Preview">
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="imageInput">
                        {{ $editing ? 'Replace image' : 'Upload image' }} (JPG, PNG, GIF, WEBP — max 2 MB)
                    </label>
                    <input class="form-control" type="file" id="imageInput" name="image" accept="image/*">
                    @error('image')
                        <small class="field-error">{{ $message }}</small>
                    @else
                        <small class="muted">Optional — a placeholder is used when no image is chosen.</small>
                    @enderror
                </div>

                @if ($editing && $product->image)
                    <label class="small" style="display:flex;gap:8px;align-items:center;color:var(--ink-soft);">
                        <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                        Remove current image
                    </label>
                @endif
            </div>

            <div class="form-panel">
                <div class="panel-actions" style="margin-top:0;">
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        {{ $editing ? 'Update Product' : 'Save Product' }}
                    </button>
                    <a href="{{ route('admin.products.index') }}" class="btn btn-ghost btn-block">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>
