@extends('layouts.app')

@section('title', 'Payment not completed')

@section('content')
<h1 class="text-2xl font-bold mb-4">Payment not completed</h1>
<p class="mb-2">Order number: <strong>{{ $order->number() }}</strong></p>
<p class="mb-6">Payment status: <strong class="capitalize">{{ $payment->status }}</strong></p>
<a href="{{ route('orders.index') }}" class="underline">View your orders</a>
@endsection
