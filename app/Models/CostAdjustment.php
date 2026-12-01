<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Database\Factories\CostAdjustmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CostAdjustment extends Model
{
    /** @use HasFactory<CostAdjustmentFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['old_average_cost' => 'decimal:4', 'new_average_cost' => 'decimal:4', 'adjustment_amount' => 'decimal:2', 'applied_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
