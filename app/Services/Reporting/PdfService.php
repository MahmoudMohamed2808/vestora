<?php

namespace App\Services\Reporting;

use App\Models\CashierShift;
use App\Models\SupplierPayment;
use App\Models\SupplierReturn;
use App\Models\Stocktake;
use App\Models\StockTransfer;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/**
 * Thin wrapper around spatie/laravel-pdf so print actions stay declarative and
 * the Blade templates remain the single source of truth for document layout.
 */
class PdfService
{
    public function transferNote(StockTransfer $transfer): PdfBuilder
    {
        $transfer->loadMissing([
            'fromWarehouse.branch',
            'toWarehouse.branch',
            'items.variant.product',
            'requestedBy',
            'approvedBy',
            'sentBy',
            'receivedBy',
        ]);

        return Pdf::view('pdf.transfer-note', ['transfer' => $transfer])
            ->format('a4')
            ->download('transfer-'.$transfer->number.'.pdf');
    }

    public function stocktakeCountSheet(Stocktake $stocktake): PdfBuilder
    {
        $stocktake->loadMissing([
            'warehouse.branch',
            'category',
            'items.variant.product',
            'items.variant.color',
            'items.variant.size',
            'createdBy',
        ]);

        return Pdf::view('pdf.stocktake-count-sheet', ['stocktake' => $stocktake])
            ->format('a4')
            ->download('stocktake-'.$stocktake->number.'.pdf');
    }

    public function supplierReturnNote(SupplierReturn $return): PdfBuilder
    {
        $return->loadMissing([
            'supplier',
            'warehouse.branch',
            'items.variant.product',
            'createdBy',
            'approvedBy',
        ]);

        return Pdf::view('pdf.supplier-return-note', ['supplierReturn' => $return])
            ->format('a4')
            ->download('supplier-return-'.$return->number.'.pdf');
    }

    public function supplierPaymentVoucher(SupplierPayment $payment): PdfBuilder
    {
        $payment->loadMissing(['supplier', 'paymentMethod', 'createdBy', 'allocations.invoice']);

        return Pdf::view('pdf.supplier-payment-voucher', ['payment' => $payment])
            ->format('a4')
            ->download('supplier-payment-'.$payment->number.'.pdf');
    }

    public function cashierZReport(CashierShift $shift): PdfBuilder
    {
        $shift->loadMissing(['register.branch', 'user', 'sales', 'payments', 'returns']);

        return Pdf::view('pdf.z-report', ['shift' => $shift])
            ->format('a4')
            ->download('z-report-'.$shift->getKey().'.pdf');
    }

    /**
     * @param  array<int, array{variant: \App\Models\ProductVariant, quantity: int}>  $lines
     */
    public function barcodeLabels(array $lines, bool $showPrice = true, bool $showName = true): PdfBuilder
    {
        return Pdf::view('pdf.barcode-labels', [
            'lines' => $lines,
            'showPrice' => $showPrice,
            'showName' => $showName,
        ])
            ->format('a4')
            ->download('barcode-labels.pdf');
    }
}
