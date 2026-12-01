<?php

use App\Enums\BarcodeType;
use App\Enums\CouponType;
use App\Enums\GoodsReceiptStatus;
use App\Enums\MatchStatus;
use App\Enums\OpenClosed;
use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTerms;
use App\Enums\PurchaseExpenseType;
use App\Enums\PurchaseOrderStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\RefundMethod;
use App\Enums\ReservationStatus;
use App\Enums\ReturnCondition;
use App\Enums\SaleChannel;
use App\Enums\SalePaymentStatus;
use App\Enums\SaleReturnStatus;
use App\Enums\SaleReturnType;
use App\Enums\SaleStatus;
use App\Enums\ShipmentStatus;
use App\Enums\StockMovementType;
use App\Enums\StocktakeStatus;
use App\Enums\StocktakeType;
use App\Enums\SupplierInvoiceStatus;
use App\Enums\SupplierReturnStatus;
use App\Enums\TransferStatus;
use App\Enums\WarehouseType;

test('every enum has the exact backed values from the design', function () {
    $expected = [
        WarehouseType::class => ['main', 'branch', 'backroom', 'damaged'],
        PaymentMethodType::class => ['cash', 'card', 'wallet', 'bank', 'online', 'cod'],
        BarcodeType::class => ['internal', 'supplier'],
        StockMovementType::class => [
            'purchase_receipt', 'supplier_return', 'transfer_out', 'transfer_in', 'sale',
            'sale_return', 'stocktake_adjustment', 'damage', 'manual_adjustment', 'opening_balance',
        ],
        TransferStatus::class => ['draft', 'approved', 'sent', 'received', 'cancelled'],
        StocktakeType::class => ['full', 'partial'],
        StocktakeStatus::class => ['draft', 'counting', 'review', 'approved', 'cancelled'],
        ReservationStatus::class => ['active', 'released', 'expired', 'fulfilled'],
        PurchaseRequestStatus::class => ['draft', 'submitted', 'approved', 'rejected', 'converted', 'cancelled'],
        PurchaseOrderStatus::class => [
            'draft', 'pending_approval', 'approved', 'sent',
            'partially_received', 'received', 'closed', 'cancelled',
        ],
        PaymentTerms::class => ['cash', 'credit'],
        GoodsReceiptStatus::class => ['draft', 'inspecting', 'posted', 'cancelled'],
        SupplierInvoiceStatus::class => [
            'draft', 'matching', 'approved', 'approved_with_variance',
            'partially_paid', 'paid', 'cancelled',
        ],
        MatchStatus::class => ['pending', 'matched', 'variance'],
        PurchaseExpenseType::class => ['freight', 'customs', 'handling', 'insurance', 'other'],
        SupplierReturnStatus::class => ['draft', 'approved', 'shipped', 'settled', 'cancelled'],
        SaleChannel::class => ['pos', 'online'],
        SaleStatus::class => ['draft', 'held', 'pending', 'confirmed', 'shipped', 'completed', 'cancelled'],
        PaymentStatus::class => ['unpaid', 'partial', 'paid', 'refunded'],
        SalePaymentStatus::class => ['pending', 'completed', 'failed', 'refunded'],
        ShipmentStatus::class => ['pending', 'packed', 'shipped', 'delivered', 'failed', 'returned'],
        SaleReturnType::class => ['return', 'exchange'],
        SaleReturnStatus::class => ['pending', 'approved', 'completed', 'rejected'],
        RefundMethod::class => ['cash', 'card', 'store_credit', 'none'],
        ReturnCondition::class => ['resellable', 'damaged'],
        OpenClosed::class => ['open', 'closed'],
        CouponType::class => ['percent', 'fixed'],
    ];

    foreach ($expected as $enum => $values) {
        $actual = array_map(fn ($case) => $case->value, $enum::cases());

        sort($actual);
        sort($values);

        $this->assertSame($values, $actual, "Backed values do not match the design for {$enum}.");
    }
});
