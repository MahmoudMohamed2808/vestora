<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Database\Factories\StockTransferItemFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransferItem extends Model
{
    /** @use HasFactory<StockTransferItemFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['unit_cost' => 'decimal:4'];
    }

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    protected function discrepancy(): Attribute
    {
        return Attribute::get(fn () => $this->quantity_sent - $this->quantity_received - $this->quantity_damaged);
    }
}
