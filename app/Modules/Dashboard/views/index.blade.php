@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
<h1 class="text-2xl font-bold mb-6">Admin dashboard</h1>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Total sales</p>
        <p class="text-2xl font-bold">₱{{ number_format($summary['total_sales'], 2) }}</p>
    </div>
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Orders</p>
        <p class="text-2xl font-bold">{{ $summary['order_count'] }}</p>
    </div>
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Average order value</p>
        <p class="text-2xl font-bold">₱{{ number_format($summary['average_order_value'], 2) }}</p>
    </div>
    {{-- TODO (Dashboard team): orders by status --}}
</div>

    <section class="bg-white rounded shadow p-4 mb-8">
        <h2 class="font-semibold mb-2">Daily sales</h2>
        @if (count($summary['daily_sales']) > 0)
            <canvas id="dailySalesChart"></canvas>
        @else
            <p class="text-sm text-gray-500">No daily sales data yet.</p>
        @endif
    </section>

    @if (count($summary['daily_sales']) > 0)
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const dailySales = @json($summary['daily_sales']);
        new Chart(document.getElementById('dailySalesChart'), {
            type: 'line',
            data: {
                labels: dailySales.map(d => d.date),
                datasets: [{
                    label: 'Daily sales (₱)',
                    data: dailySales.map(d => d.total),
                    tension: 0.2
                }]
            }
        });
    </script>
    @endif

<div class="grid md:grid-cols-2 gap-6">
    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Low stock</h2>
        @forelse ($lowStock as $product)
            <p class="text-sm">{{ $product->name }} — {{ $product->stock }} left</p>
        @empty
            <p class="text-sm text-gray-500">No low-stock products.</p>
        @endforelse
    </section>
    <section class="bg-white rounded shadow p-4">
        <h2 class="font-semibold mb-2">Top products</h2>
        {{-- TODO (Dashboard team): top 5 products by quantity sold --}}
        <p class="text-sm text-gray-500">Not built yet.</p>
    </section>
</div>

{{-- TODO (Dashboard team): links to admin pages of other teams (products, orders, inventory, vouchers, reviews) as they are merged --}}
@endsection
