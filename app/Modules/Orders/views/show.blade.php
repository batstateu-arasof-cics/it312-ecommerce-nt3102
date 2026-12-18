@extends('layouts.app')

@section('title', 'Order '.$order->number())

@section('content')
@php
    $statusColors = [
        'pending' => 'bg-yellow-100 text-yellow-800',
        'paid' => 'bg-blue-100 text-blue-800',
        'shipped' => 'bg-indigo-100 text-indigo-800',
        'completed' => 'bg-green-100 text-green-800',
        'cancelled' => 'bg-red-100 text-red-800',
    ];
    $paymentStatus = match ($order->status) {
        \App\Modules\Orders\Models\Order::PAID,
        \App\Modules\Orders\Models\Order::SHIPPED,
        \App\Modules\Orders\Models\Order::COMPLETED => 'Paid',
        \App\Modules\Orders\Models\Order::CANCELLED => 'Cancelled',
        default => 'Pending',
    };
@endphp

<div class="mb-4">
    <a href="{{ route('orders.index') }}" class="text-sm text-gray-600 hover:underline">&larr; Back to my orders</a>
</div>

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold">{{ $order->number() }}</h1>
            <span class="px-3 py-0.5 rounded-full text-xs font-medium capitalize {{ $statusColors[$order->status] ?? 'bg-gray-100 text-gray-800' }}">
                {{ $order->status }}
            </span>
        </div>
        <p class="text-sm text-gray-500 mt-1">Placed on {{ $order->created_at->format('M d, Y g:i A') }}</p>
    </div>

    @if ($order->status === \App\Modules\Orders\Models\Order::PENDING && Route::has('orders.cancel'))
        <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Are you sure you want to cancel this order?');">
            @csrf
            <button type="submit" class="bg-red-600 text-white rounded px-4 py-2 text-sm font-medium hover:bg-red-700">
                Cancel order
            </button>
        </form>
    @endif
</div>

<div class="grid md:grid-cols-3 gap-6 items-start">
    <div class="md:col-span-2 space-y-6">
        <section class="bg-white rounded shadow p-5">
            <h2 class="font-semibold text-base mb-3">Items ({{ $order->items->sum('quantity') }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left border-b text-gray-600">
                        <tr>
                            <th class="py-2 pr-3">Product</th>
                            <th class="py-2 px-3 text-right whitespace-nowrap">Unit price</th>
                            <th class="py-2 px-3 text-right whitespace-nowrap">Qty</th>
                            <th class="py-2 pl-3 text-right whitespace-nowrap">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="py-3 pr-3 font-medium text-gray-900">{{ $item->product_name }}</td>
                                <td class="py-3 px-3 text-right text-gray-600 whitespace-nowrap">₱{{ number_format($item->unit_price, 2) }}</td>
                                <td class="py-3 px-3 text-right text-gray-600 whitespace-nowrap">{{ $item->quantity }}</td>
                                <td class="py-3 pl-3 text-right font-medium whitespace-nowrap">₱{{ number_format($item->unit_price * $item->quantity, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded shadow p-5">
            <h2 class="font-semibold text-base mb-3">Tracking &amp; shipment</h2>
            @if ($shipment)
                <dl class="text-sm divide-y divide-gray-100">
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-gray-500">Status</dt>
                        <dd class="font-medium capitalize">{{ $shipment->status }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-gray-500">Courier</dt>
                        <dd>{{ $shipment->courier ?: 'Not assigned yet' }}</dd>
                    </div>
                    <div class="py-2 flex justify-between gap-4">
                        <dt class="text-gray-500">Tracking number</dt>
                        <dd class="font-mono text-xs bg-gray-100 px-2 py-0.5 rounded">{{ $shipment->tracking_number ?: 'Pending' }}</dd>
                    </div>
                </dl>
            @else
                <p class="text-sm text-gray-500">No shipment tracking information yet.</p>
            @endif
        </section>
    </div>

    <div class="space-y-6">
        <section class="bg-white rounded shadow p-5">
            <h2 class="font-semibold text-base mb-3">Order summary</h2>
            <dl class="text-sm space-y-2">
                <div class="flex justify-between text-gray-600"><dt>Subtotal</dt><dd>₱{{ number_format($order->subtotal, 2) }}</dd></div>
                @if ($order->discount > 0)
                    <div class="flex justify-between text-green-700"><dt>Discount</dt><dd>-₱{{ number_format($order->discount, 2) }}</dd></div>
                @endif
                <div class="flex justify-between text-gray-600"><dt>Shipping fee</dt><dd>₱{{ number_format($order->shipping_fee, 2) }}</dd></div>
                <div class="border-t pt-2.5 flex justify-between font-bold text-base text-gray-900"><dt>Total</dt><dd>₱{{ number_format($order->total, 2) }}</dd></div>
            </dl>
        </section>

        <section class="bg-white rounded shadow p-5">
            <h2 class="font-semibold text-base mb-2">Payment</h2>
            <p class="text-sm"><span class="text-gray-500">Method:</span> <span class="uppercase font-medium">{{ $order->payment_method }}</span></p>
            <p class="text-sm mt-1"><span class="text-gray-500">Payment status:</span> <span class="font-medium">{{ $paymentStatus }}</span></p>
        </section>

        <section class="bg-white rounded shadow p-5">
            <h2 class="font-semibold text-base mb-2">Shipping address</h2>
            <p class="text-sm text-gray-700">{{ $order->shipping_address ?: 'No shipping address recorded.' }}</p>
        </section>
    </div>
</div>
@endsection