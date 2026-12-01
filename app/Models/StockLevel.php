<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Database\Factories\StockLevelFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLevel extends Model
{
    /** @use HasFactory<StockLevelFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['on_hand' => 'integer', 'reserved' => 'integer', 'damaged' => 'integer', 'last_counted_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    protected function available(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->on_hand - $this->reserved));
    }

    public function scopeLowStock(Builder $q): Builder
    {
        return $q->whereHas('variant', fn ($v) => $v->whereColumn('stock_levels.on_hand', '<=', 'product_variants.reorder_level'));
    }
}
