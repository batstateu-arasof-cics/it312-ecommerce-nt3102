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
    <div class="bg-white rounded shadow p-4">
        <p class="text-sm text-gray-500">Previous 30 days</p>
        <p class="text-2xl font-bold">₱{{ number_format($summary['previous_total_sales'], 2) }}</p>
        @if ($summary['sales_change_percent'] !== null)
            <p class="text-xs mt-1 {{ $summary['sales_change_percent'] >= 0 ? 'text-green-700' : 'text-red-600' }}">
                {{ $summary['sales_change_percent'] >= 0 ? '+' : '' }}{{ number_format($summary['sales_change_percent'], 1) }}% vs previous period
            </p>
        @endif
    </div>
</div>

<section class="bg-white rounded shadow p-4 mb-8">
    <h2 class="font-semibold mb-3">Daily sales</h2>
    @if (count($summary['daily_sales']) > 0)
        <div class="h-64">
            <canvas id="dailySalesChart" aria-label="Daily sales chart" role="img"></canvas>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            (function () {
                const dailySales = @json($summary['daily_sales']);
                const ctx = document.getElementById('dailySalesChart');
                if (!ctx || typeof Chart === 'undefined') return;

                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: dailySales.map((row) => row.date),
                        datasets: [{
                            label: 'Sales (₱)',
                            data: dailySales.map((row) => row.total),
                            backgroundColor: '#111827',
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: true } }
                    }
                });
            })();
        </script>
    @else
        <p class="text-sm text-gray-500">No daily sales data yet.</p>
    @endif
</section>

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
