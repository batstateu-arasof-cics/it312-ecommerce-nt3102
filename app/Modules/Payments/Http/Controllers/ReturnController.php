<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Models\Payment;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function success(Request $request)
    {
        return $this->showReturnPage($request, 'payments::success');
    }

    public function failed(Request $request)
    {
        return $this->showReturnPage($request, 'payments::failed');
    }

    private function showReturnPage(Request $request, string $view)
    {
        $checkoutId = $request->query('checkout_id');
        abort_unless(is_string($checkoutId) && $checkoutId !== '', 404);

        $payment = Payment::query()
            ->with('order')
            ->where('gateway_reference', $checkoutId)
            ->whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id))
            ->firstOrFail();

        $order = $payment->order;

        return view($view, compact('order', 'payment'));
    }
}
