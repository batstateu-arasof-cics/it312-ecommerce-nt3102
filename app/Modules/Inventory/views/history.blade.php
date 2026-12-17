@extends('layouts.app')

@section('title', 'Stock history · '.$product->name)

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">{{ $product->name }} — Stock history</h1>
        <p class="text-sm text-gray-500">Current stock: {{ $product->stock }}</p>
    </div>
    <a href="{{ route('admin.inventory.index') }}" class="border rounded px-4 py-2 text-sm hover:bg-gray-100">Back to inventory</a>
</div>

<section class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="border-b bg-gray-50 text-gray-600">
            <tr>
                <th class="px-4 py-3">Date</th>
                <th class="px-4 py-3">Reason</th>
                <th class="px-4 py-3">Change</th>
                <th class="px-4 py-3">Order</th>
                <th class="px-4 py-3">Admin</th>
                <th class="px-4 py-3">Note</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr class="border-b last:border-b-0">
                    <td class="px-4 py-3 text-gray-600">{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                    <td class="px-4 py-3 capitalize">{{ $movement->reason }}</td>
                    <td class="px-4 py-3 font-medium {{ $movement->change > 0 ? 'text-green-700' : 'text-red-600' }}">
                        {{ $movement->change > 0 ? '+'.$movement->change : $movement->change }}
                    </td>
                    <td class="px-4 py-3">{{ $movement->order ? $movement->order->number() : '—' }}</td>
                    <td class="px-4 py-3">{{ $movement->user?->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $movement->note ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-6 text-center text-gray-500">No stock movements recorded for this product yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection
