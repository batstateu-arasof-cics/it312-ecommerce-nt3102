<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\ShippingServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)->latest()->paginate(10);

        return view('orders::index', compact('orders'));
    }

    public function show(Request $request, Order $order, ShippingServiceInterface $shipping)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load('items');
        $shipment = $shipping->getTracking($order->id);

        return view('orders::show', compact('order', 'shipment'));
    }

    // TODO (Orders team): cancel(Request $request, Order $order) - customer cancels a pending order.
}