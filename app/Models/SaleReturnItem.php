<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\ReturnCondition;
use Database\Factories\SaleReturnItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleReturnItem extends Model
{
    /** @use HasFactory<SaleReturnItemFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['condition' => ReturnCondition::class, 'restock' => 'boolean', 'unit_price' => 'decimal:2', 'unit_cost' => 'decimal:4'];
    }

    public function saleReturn(): BelongsTo
    {
        return $this->belongsTo(SaleReturn::class);
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
