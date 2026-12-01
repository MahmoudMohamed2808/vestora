<?php

namespace App\Models;

use Database\Factories\BackInStockRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackInStockRequest extends Model
{
    /** @use HasFactory<BackInStockRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['notified_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->whereNull('notified_at');
    }
}
