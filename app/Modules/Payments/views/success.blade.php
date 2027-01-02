@extends('layouts.app')

@section('title', 'Payment status')

@section('content')
<h1 class="text-2xl font-bold mb-4">Payment status</h1>
<p class="mb-2">Order number: <strong>{{ $order->number() }}</strong></p>
<p class="mb-4">Payment status: <strong class="capitalize">{{ $payment->status }}</strong></p>

@if ($payment->status === 'pending')
    <p class="mb-6">Payment confirmation is pending.</p>
@endif

<a href="{{ route('orders.index') }}" class="underline">View your orders</a>
@endsection
