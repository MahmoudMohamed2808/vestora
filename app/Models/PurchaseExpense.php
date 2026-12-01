<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\PurchaseExpenseType;
use Database\Factories\PurchaseExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseExpense extends Model
{
    /** @use HasFactory<PurchaseExpenseFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['type' => PurchaseExpenseType::class, 'amount' => 'decimal:2', 'expense_date' => 'date', 'is_allocated' => 'boolean'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
