<?php

namespace App\Support;

use App\Models\CashMovement;
use App\Models\CashierShift;
use App\Models\CostAdjustment;
use App\Models\CustomerPayment;
use App\Models\CustomerPaymentAllocation;
use App\Models\CustomerReceivable;
use App\Models\DailyClosing;
use App\Models\DocumentSequence;
use App\Models\Expense;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseExpense;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Register;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\SaleShipment;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Models\SupplierPaymentAllocation;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;

/**
 * Maps every branch-owned model to the relationship path that resolves its
 * owning branch. A path is a list of relations ending with the branch column.
 * Multiple paths are OR-ed, which covers transfers between two branches and
 * documents that can belong to a receipt or an invoice.
 */
final class BranchScope
{
    /**
     * @var array<class-string<Model>, array<int, array<int, string>>>
     */
    private const PATHS = [
        User::class => [['branch_id']],
        Warehouse::class => [['branch_id']],
        Register::class => [['branch_id']],
        DocumentSequence::class => [['branch_id']],
        Sale::class => [['branch_id']],
        SaleReturn::class => [['branch_id']],
        DailyClosing::class => [['branch_id']],
        Expense::class => [['branch_id']],

        PurchaseOrder::class => [['warehouse', 'branch_id']],
        PurchaseRequest::class => [['warehouse', 'branch_id']],
        GoodsReceipt::class => [['warehouse', 'branch_id']],
        Stocktake::class => [['warehouse', 'branch_id']],
        SupplierReturn::class => [['warehouse', 'branch_id']],
        StockLevel::class => [['warehouse', 'branch_id']],
        StockMovement::class => [['warehouse', 'branch_id']],
        StockReservation::class => [['warehouse', 'branch_id']],

        PurchaseOrderItem::class => [['order', 'warehouse', 'branch_id']],
        PurchaseRequestItem::class => [['request', 'warehouse', 'branch_id']],
        GoodsReceiptItem::class => [['receipt', 'warehouse', 'branch_id']],
        StocktakeItem::class => [['stocktake', 'warehouse', 'branch_id']],
        SupplierReturnItem::class => [['supplierReturn', 'warehouse', 'branch_id']],
        SupplierInvoice::class => [['order', 'warehouse', 'branch_id']],
        SupplierInvoiceItem::class => [['invoice', 'order', 'warehouse', 'branch_id']],
        SupplierPaymentAllocation::class => [['invoice', 'order', 'warehouse', 'branch_id']],

        PurchaseExpense::class => [
            ['receipt', 'warehouse', 'branch_id'],
            ['invoice', 'order', 'warehouse', 'branch_id'],
        ],
        CostAdjustment::class => [
            ['receipt', 'warehouse', 'branch_id'],
            ['invoice', 'order', 'warehouse', 'branch_id'],
        ],

        CashierShift::class => [['register', 'branch_id']],
        CashMovement::class => [['shift', 'register', 'branch_id']],
        CustomerPayment::class => [['shift', 'register', 'branch_id']],
        CustomerPaymentAllocation::class => [['payment', 'shift', 'register', 'branch_id']],

        SaleItem::class => [['sale', 'branch_id']],
        SalePayment::class => [['sale', 'branch_id']],
        SaleShipment::class => [['sale', 'branch_id']],
        SaleReturnItem::class => [['saleReturn', 'branch_id']],
        CustomerReceivable::class => [['sale', 'branch_id']],

        StockTransfer::class => [
            ['fromWarehouse', 'branch_id'],
            ['toWarehouse', 'branch_id'],
        ],
        StockTransferItem::class => [
            ['transfer', 'fromWarehouse', 'branch_id'],
            ['transfer', 'toWarehouse', 'branch_id'],
        ],
    ];

    /**
     * @return array<int, array<int, string>>
     */
    public static function pathsFor(Model|string $model): array
    {
        $class = $model instanceof Model ? $model::class : $model;

        return self::PATHS[$class] ?? [['branch_id']];
    }
}
