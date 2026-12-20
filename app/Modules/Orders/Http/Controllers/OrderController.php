<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Contracts\OrderServiceInterface;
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

    // TODO (Orders team): show(Request $request, Order $order) - order detail page (items, totals, address,
    //                 payment status, tracking from ShippingServiceInterface). Only the owner may see it.

    public function cancel(Request $request, Order $order, OrderServiceInterface $orders)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if ($order->status !== Order::PENDING) {
            return redirect()
                ->route('orders.index')
                ->with('error', 'Only pending orders can be cancelled.');
        }

        $orders->updateStatus($order->id, Order::CANCELLED);

        return redirect()
            ->route('orders.index')
            ->with('success', 'Order '.$order->number().' has been cancelled.');
    }
}
