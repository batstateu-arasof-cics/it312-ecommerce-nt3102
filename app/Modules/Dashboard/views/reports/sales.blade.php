@extends('layouts.app')

@section('title', 'Sales report')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <h1 class="text-2xl font-bold">Sales report</h1>
    <a href="{{ route('admin.dashboard') }}" class="border rounded px-4 py-2 text-sm hover:bg-gray-100">Back to dashboard</a>
</div>

<form method="GET" action="{{ route('admin.reports.sales') }}" class="bg-white rounded shadow p-4 mb-6 flex flex-wrap items-end gap-4">
    <div>
        <label for="from" class="block text-sm text-gray-600 mb-1">From</label>
        <input id="from" type="date" name="from" value="{{ old('from', $from) }}" class="border rounded px-3 py-2 text-sm">
    </div>
    <div>
        <label for="to" class="block text-sm text-gray-600 mb-1">To</label>
        <input id="to" type="date" name="to" value="{{ old('to', $to) }}" class="border rounded px-3 py-2 text-sm">
    </div>
    <div class="flex items-center gap-2">
        <button type="submit" class="bg-gray-900 text-white rounded px-4 py-2 text-sm">Filter</button>
        <a href="{{ route('admin.reports.sales') }}" class="border rounded px-4 py-2 text-sm hover:bg-gray-100">Reset</a>
    </div>
</form>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Total sales</p>
        <p class="text-2xl font-bold">₱{{ number_format($summary['total_sales'], 2) }}</p>
    </div>
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Orders</p>
        <p class="text-2xl font-bold">{{ $summary['order_count'] }}</p>
    </div>
</div>

<section class="bg-white rounded shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="border-b bg-gray-50 text-gray-600">
            <tr>
                <th class="px-4 py-3">Order</th>
                <th class="px-4 py-3">Date</th>
                <th class="px-4 py-3">Customer</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr class="border-b last:border-b-0">
                    <td class="px-4 py-3 font-medium">{{ $order->number() }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $order->created_at->format('Y-m-d') }}</td>
                    <td class="px-4 py-3">{{ $order->user?->name ?? '—' }}</td>
                    <td class="px-4 py-3 capitalize">{{ $order->status }}</td>
                    <td class="px-4 py-3 text-right">₱{{ number_format((float) $order->total, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">No orders found for the selected date range.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection
