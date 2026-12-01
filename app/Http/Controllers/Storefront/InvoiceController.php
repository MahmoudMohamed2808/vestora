<?php

namespace App\Http\Controllers\Storefront;

use App\Models\Sale;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class InvoiceController
{
    public function show(string $number): View
    {
        $user = Auth::user();
        $customer = $user?->customer;

        abort_if($customer === null, 403);

        $sale = Sale::query()
            ->online()
            ->where('number', $number)
            ->where('customer_id', $customer->getKey())
            ->with(['items.variant.product', 'items.variant.color', 'items.variant.size', 'shipment', 'payments.paymentMethod'])
            ->firstOrFail();

        return view('storefront.invoice', ['sale' => $sale]);
    }
}
