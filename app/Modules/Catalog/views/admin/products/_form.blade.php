@php
    $editing = isset($product);
@endphp

@if ($errors->any())
    <div class="mb-4 rounded bg-red-100 px-4 py-3 text-red-800">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-4 md:grid-cols-2">
    <div>
        <label for="name" class="block text-sm font-medium mb-1">Name</label>
        <input id="name" name="name" value="{{ old('name', $editing ? $product->name : '') }}" class="w-full border rounded px-3 py-2" required>
    </div>
    <div>
        <label for="slug" class="block text-sm font-medium mb-1">Slug</label>
        <input id="slug" name="slug" value="{{ old('slug', $editing ? $product->slug : '') }}" class="w-full border rounded px-3 py-2" placeholder="Generated from name">
    </div>
    <div>
        <label for="category_id" class="block text-sm font-medium mb-1">Category</label>
        <select id="category_id" name="category_id" class="w-full border rounded px-3 py-2" required>
            <option value="">Select category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $editing ? $product->category_id : '') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="price" class="block text-sm font-medium mb-1">Price</label>
        <input id="price" type="number" step="0.01" min="0.01" name="price" value="{{ old('price', $editing ? $product->price : '') }}" class="w-full border rounded px-3 py-2" required>
    </div>
    @unless ($editing)
        <div>
            <label for="stock" class="block text-sm font-medium mb-1">Starting stock</label>
            <input id="stock" type="number" min="0" name="stock" value="{{ old('stock', 0) }}" class="w-full border rounded px-3 py-2">
        </div>
    @else
        <div>
            <label class="block text-sm font-medium mb-1">Current stock</label>
            <input value="{{ $product->stock }}" class="w-full border rounded px-3 py-2 bg-gray-100" readonly>
        </div>
    @endunless
    <div>
        <label for="image" class="block text-sm font-medium mb-1">Product image</label>
        <input id="image" type="file" name="image" accept="image/*" class="w-full border rounded px-3 py-2">
        @if ($editing && $product->image)
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="mt-2 h-24 w-24 rounded object-cover">
        @endif
    </div>
</div>

<div class="mt-4">
    <label for="description" class="block text-sm font-medium mb-1">Description</label>
    <textarea id="description" name="description" rows="4" class="w-full border rounded px-3 py-2">{{ old('description', $editing ? $product->description : '') }}</textarea>
</div>

<label class="mt-4 inline-flex items-center gap-2">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $editing ? $product->is_active : true))>
    Active
</label>
