<?php

namespace App\Enums;

enum StockMovementType: string
{
    case PurchaseReceipt = 'purchase_receipt';
    case SupplierReturn = 'supplier_return';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case Sale = 'sale';
    case SaleReturn = 'sale_return';
    case StocktakeAdjustment = 'stocktake_adjustment';
    case Damage = 'damage';
    case ManualAdjustment = 'manual_adjustment';
    case OpeningBalance = 'opening_balance';
}
