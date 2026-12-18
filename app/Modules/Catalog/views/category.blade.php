@extends('layouts.app')

@section('title', $category->name)

@section('content')
<div class="flex flex-col md:flex-row gap-8">
    @include('catalog::partials.category-sidebar', ['categories' => $categories, 'activeCategory' => $category])

    <section class="flex-1">
        <h1 class="text-2xl font-bold mb-6">{{ $category->name }}</h1>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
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
                <p class="text-gray-500 col-span-full">No products in this category yet.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    </section>
</div>
@endsection
