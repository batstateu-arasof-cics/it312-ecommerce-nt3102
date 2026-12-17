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
                <th class="px-4 py-3">Stock</th>
                <th class="px-4 py-3">Restock</th>
                <th class="px-4 py-3">Manual adjustment</th>
                <th class="px-4 py-3 text-right">History</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr class="border-b last:border-b-0 align-top">
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ $product->name }}</p>
                        <p class="text-xs text-gray-500">{{ $product->category?->name ?? 'Uncategorized' }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <span class="font-semibold {{ $product->stock <= $threshold ? 'text-red-600' : 'text-gray-900' }}">
                            {{ $product->stock }}
                        </span>
                        @if ($product->stock <= $threshold)
                            <span class="block text-xs text-red-600">Low stock</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.inventory.adjust', $product) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="reason" value="restock">
                            <label for="restock-{{ $product->id }}" class="sr-only">Restock quantity</label>
                            <input id="restock-{{ $product->id }}" type="number" name="change" min="1" value="10" required class="border rounded px-2 py-1 w-20 text-sm">
                            <button type="submit" class="bg-gray-900 text-white rounded px-3 py-1 text-sm">Restock</button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.inventory.adjust', $product) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="hidden" name="reason" value="adjustment">
                            <label for="adj-change-{{ $product->id }}" class="sr-only">Adjustment amount</label>
                            <input id="adj-change-{{ $product->id }}" type="number" name="change" placeholder="-2 or +3" required class="border rounded px-2 py-1 w-24 text-sm">
                            <label for="adj-note-{{ $product->id }}" class="sr-only">Reason note</label>
                            <input id="adj-note-{{ $product->id }}" type="text" name="note" placeholder="Reason (e.g. damaged)" required class="border rounded px-2 py-1 w-40 text-sm">
                            <button type="submit" class="border rounded px-3 py-1 text-sm hover:bg-gray-100">Apply</button>
                        </form>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <a href="{{ route('admin.inventory.history', $product) }}" class="text-sm underline hover:text-gray-600">View history</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">No products in inventory yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection
