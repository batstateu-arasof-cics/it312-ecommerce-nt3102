<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ReturnController extends Controller
{
    public function success(Request $request)
    {
        $payment = $this->paymentForCheckout($request);

        return view('payments::success', compact('payment'));
    }

    public function failed(Request $request)
    {
        $payment = $this->paymentForCheckout($request);

        return view('payments::failed', compact('payment'));
    }

    private function paymentForCheckout(Request $request): Payment
    {
        $checkoutId = $request->query('checkout_id');

        abort_unless(is_string($checkoutId) && $checkoutId !== '', 404);

        return Payment::query()
            ->where('gateway_reference', $checkoutId)
            ->whereHas('order', function (Builder $query) use ($request) {
                $query->where('user_id', $request->user()->getAuthIdentifier());
            })
            ->with('order')
            ->firstOrFail();
    }
}
