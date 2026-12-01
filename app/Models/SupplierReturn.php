<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\SupplierReturnStatus;
use Database\Factories\SupplierReturnFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SupplierReturn extends Model
{
    /** @use HasFactory<SupplierReturnFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => SupplierReturnStatus::class,
            'total_value' => 'decimal:2', 'credit_amount' => 'decimal:2',
            'approved_at' => 'datetime', 'shipped_at' => 'datetime', 'settled_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierReturnItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }
}
