@php
    $editing = isset($category);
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
        <input id="name" name="name" value="{{ old('name', $editing ? $category->name : '') }}" class="w-full border rounded px-3 py-2" required>
    </div>
    <div>
        <label for="slug" class="block text-sm font-medium mb-1">Slug</label>
        <input id="slug" name="slug" value="{{ old('slug', $editing ? $category->slug : '') }}" class="w-full border rounded px-3 py-2" placeholder="Generated from name">
    </div>
    <div>
        <label for="parent_id" class="block text-sm font-medium mb-1">Parent category</label>
        <select id="parent_id" name="parent_id" class="w-full border rounded px-3 py-2">
            <option value="">None</option>
            @foreach ($categories as $option)
                @if (! $editing || $option->id !== $category->id)
                    <option value="{{ $option->id }}" @selected((string) old('parent_id', $editing ? $category->parent_id : '') === (string) $option->id)>
                        {{ $option->name }}
                    </option>
                @endif
            @endforeach
        </select>
    </div>
</div>
