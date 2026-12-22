@php($editing = isset($category))

<form method="POST" action="{{ $action }}" novalidate class="panel form-narrow">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="panel__body form-stack">
        @if ($errors->any())
            <div class="form-alert" role="alert">Please fix the highlighted field and try again.</div>
        @endif

        <div class="field">
            <label for="name">Category name</label>
            <input class="input" id="name" name="name" type="text" maxlength="100" required autofocus
                   value="{{ old('name', $category->name ?? '') }}" @error('name') aria-invalid="true" @enderror>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
            <p class="hint">Letters, numbers, spaces, apostrophes, brackets, &amp; and hyphens.</p>
        </div>

        @if ($editing)
            <p class="hint">
                Images for this category are stored in the folder <code class="slug">{{ $category->folder_name }}</code>.
                The folder keeps its name when you rename the category, so existing product images keep working.
            </p>
        @endif
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Create category' }}</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
