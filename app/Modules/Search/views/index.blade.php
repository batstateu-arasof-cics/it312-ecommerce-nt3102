@extends('layouts.app')

@section('title', 'Search')

@section('content')
<form method="GET" action="{{ route('search.index') }}" class="flex flex-wrap gap-2 mb-6">
    <input name="q" value="{{ $query }}" placeholder="Search products" class="flex-1 border rounded px-3 py-2">
    <input type="number" step="0.01" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min price" class="w-32 border rounded px-3 py-2">
    <input type="number" step="0.01" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max price" class="w-32 border rounded px-3 py-2">
    <button class="bg-gray-900 text-white rounded px-4">Search</button>
    <a href="{{ route('search.index') }}" class="border rounded px-4 py-2">Reset</a>
</form>

<p class="text-sm text-gray-500 mb-4">{{ $products->total() }} result(s){{ $query !== '' ? ' for "'.$query.'"' : '' }}</p>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6">
    @forelse ($products as $product)
        <a href="{{ route('catalog.show', $product) }}" class="bg-white rounded shadow hover:shadow-md block">
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-full h-40 object-cover rounded-t">
            <div class="p-3">
                <p class="text-xs text-gray-500">{{ $product->category->name }}</p>
                <p class="font-medium">{{ $product->name }}</p>
                <p class="font-bold">₱{{ number_format($product->price, 2) }}</p>
            </div>
        </a>
    @empty
        <p class="text-gray-500 col-span-full">No products found.</p>
    @endforelse
</div>
<div class="mt-6">{{ $products->links() }}</div>
@endsection