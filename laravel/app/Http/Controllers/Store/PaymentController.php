<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\SslCommerzService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/** SSLCommerz redirects + IPN (CSRF-exempt; every success is checked with the validation API). */
class PaymentController extends Controller
{
    public function __construct(private SslCommerzService $ssl) {}

    public function success(Request $request)
    {
        $order = $this->ssl->validate((string) $request->input('tran_id'), $request->input('val_id'));
        $order ??= $this->ssl->fail((string) $request->input('tran_id'));
        return $order ? redirect(URL::signedRoute('order.success', ['number' => $order->order_number])) : redirect()->route('home');
    }

    public function fail(Request $request)
    {
        $order = $this->ssl->fail((string) $request->input('tran_id'), 'failed');
        return $order ? redirect(URL::signedRoute('order.success', ['number' => $order->order_number])) : redirect()->route('checkout');
    }

    public function cancel(Request $request)
    {
        $order = $this->ssl->fail((string) $request->input('tran_id'), 'cancelled');
        return $order ? redirect(URL::signedRoute('order.success', ['number' => $order->order_number])) : redirect()->route('checkout');
    }

    public function ipn(Request $request)
    {
        $this->ssl->validate((string) $request->input('tran_id'), $request->input('val_id'));
        return response('OK');
    }
}
