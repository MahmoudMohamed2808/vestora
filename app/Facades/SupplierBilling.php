<?php

namespace App\Facades;

use App\Services\Purchasing\SupplierBillingService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \App\Models\SupplierInvoice createInvoice(\App\Models\Supplier $supplier, string $supplierInvoiceNumber, array $header, array $lines, \App\Models\User $by)
 * @method static \App\Models\SupplierInvoice createFromReceipts(\App\Models\Supplier $supplier, array $receiptIds, string $supplierInvoiceNumber, \App\Models\User $by)
 * @method static \App\Models\SupplierInvoice runMatch(\App\Models\SupplierInvoice $invoice)
 * @method static \App\Models\SupplierInvoice approve(\App\Models\SupplierInvoice $invoice, \App\Models\User $by, ?string $varianceReason = null)
 * @method static \App\Models\SupplierInvoice cancel(\App\Models\SupplierInvoice $invoice, \App\Models\User $by, string $reason)
 * @method static \Illuminate\Support\Collection applyLateCostAdjustment(\App\Models\SupplierInvoice $invoice, \App\Models\User $by)
 * @method static \App\Models\PurchaseExpense addExpense(\App\Enums\PurchaseExpenseType $type, float $amount, \App\Models\User $by, ?\App\Models\GoodsReceipt $receipt = null, ?\App\Models\SupplierInvoice $invoice = null, ?\App\Models\Supplier $supplier = null)
 * @method static \App\Models\SupplierPayment recordPayment(\App\Models\Supplier $supplier, \App\Models\PaymentMethod $method, float $amount, \App\Models\User $by, ?string $reference = null)
 * @method static \App\Models\SupplierPayment allocatePayment(\App\Models\SupplierPayment $payment, array $allocations)
 * @method static \App\Models\Supplier refreshSupplierBalance(\App\Models\Supplier $supplier)
 * @method static array agingReport(?\App\Models\Supplier $supplier = null)
 *
 * @see SupplierBillingService
 */
class SupplierBilling extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SupplierBillingService::class;
    }
}
