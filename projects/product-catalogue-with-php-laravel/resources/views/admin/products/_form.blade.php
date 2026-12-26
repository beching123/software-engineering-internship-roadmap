{{--
    Shared by "Add product" and "Edit product".
    $product is null when adding. $action / $method tell the form where to go.
--}}
@php($editing = isset($product))

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="form-grid">
        <section class="panel">
            <div class="panel__body form-stack">
                @if ($errors->any())
                    <div class="form-alert" role="alert">Please fix the highlighted fields and try again.</div>
                @endif

                <div class="field">
                    <label for="name">Product name</label>
                    <input class="input" id="name" name="name" type="text" maxlength="150" required
                           value="{{ old('name', $product->name ?? '') }}" @error('name') aria-invalid="true" @enderror>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="price">Price</label>
                        <div class="price-input">
                            <span>{{ config('catalogue.currency') }}</span>
                            <input class="input" id="price" name="price" type="number" step="0.01" min="0" inputmode="decimal" required
                                   value="{{ old('price', isset($product) ? number_format((float) $product->price, 2, '.', '') : '') }}" @error('price') aria-invalid="true" @enderror>
                        </div>
                        @error('price') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="category_id">Category</label>
                        <select class="select" id="category_id" name="category_id" required @error('category_id') aria-invalid="true" @enderror>
                            <option value="" disabled @selected(! old('category_id', $product->category_id ?? null))>Choose a category</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id ?? 0) === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="field">
                    <label for="description">Description <span class="hint">(optional)</span></label>
                    <textarea class="textarea" id="description" name="description" maxlength="5000" @error('description') aria-invalid="true" @enderror>{{ old('description', $product->description ?? '') }}</textarea>
                    @error('description') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel__body form-stack">
                <div class="field">
                    <span class="label" id="image-label">Product image</span>
                    <label class="upload {{ $editing ? 'has-image' : '' }}" data-upload>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-labelledby="image-label"
                               @unless ($editing) required @endunless @error('image') aria-invalid="true" @enderror>
                        <img class="upload__preview" data-upload-preview alt="Image preview" @if ($editing) src="{{ $product->image_url }}" @endif>
                        <span class="upload__empty">
                            <x-icon name="upload" />
                            <strong>Click or drop an image here</strong>
                            <small>JPG, PNG or WEBP, up to 2 MB</small>
                        </span>
                    </label>
                    <p class="field-error" data-upload-error></p>
                    @error('image') <p class="field-error">{{ $message }}</p> @enderror
                    @if ($editing) <p class="hint">Choose a new file only if you want to replace the current image.</p> @endif
                </div>
            </div>
        </section>
    </div>

    <div class="panel" style="margin-top:1.5rem">
        <div class="form-actions" style="border-top:0;border-radius:inherit">
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create product' }}</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Cancel</a>
        </div>
    </div>
</form>
