@extends('layouts.app')

@section('title', 'Edit Category')

@section('content')
<h1 class="text-2xl font-bold mb-6">Edit category</h1>
<form method="POST" action="{{ route('admin.categories.update', $category) }}" class="bg-white rounded shadow p-6">
    @csrf
    @method('PUT')
    @include('catalog::admin.categories._form', ['category' => $category])
    <div class="mt-6 flex gap-3">
        <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2">Update</button>
        <a href="{{ route('admin.categories.index') }}" class="border rounded px-4 py-2">Cancel</a>
    </div>
</form>
@endsection
