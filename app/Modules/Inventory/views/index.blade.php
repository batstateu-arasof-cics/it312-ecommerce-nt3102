@extends('layouts.app')

@section('title', 'Inventory & stock')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <h1 class="text-2xl font-bold">Inventory &amp; stock</h1>
    <a href="{{ route('admin.dashboard') }}" class="border rounded px-4 py-2 text-sm hover:bg-gray-100">Back to dashboard</a>
</div>

<section class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="border-b bg-gray-50 text-gray-600">
            <tr>
                <th class="px-4 py-3">Product</th>
                <th class="px-4 py-3">Category</th>
                <th class="px-4 py-3">Stock</th>
                <th class="px-4 py-3">Restock</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr class="border-b last:border-b-0">
                    <td class="px-4 py-3 font-medium">{{ $product->name }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $product->category?->name ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="{{ $product->stock <= $threshold ? 'text-red-600 font-semibold' : '' }}">
                            {{ $product->stock }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.inventory.adjust', $product) }}" class="flex items-center gap-2">
                            @csrf
                            <label for="qty-{{ $product->id }}" class="sr-only">Quantity</label>
                            <input id="qty-{{ $product->id }}" type="number" name="quantity" min="1" value="10" required class="border rounded px-2 py-1 w-20 text-sm">
                            <button type="submit" class="bg-gray-900 text-white rounded px-3 py-1 text-sm">Restock</button>
                        </form>
                        <a href="{{ route('admin.inventory.history', $product) }}" class="inline-block mt-1 text-xs text-blue-600 hover:underline">
                                    View history
                                </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-4 py-6 text-center text-gray-500">No products found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection