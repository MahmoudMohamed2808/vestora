<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\ReservationStatus;
use Database\Factories\StockReservationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockReservation extends Model
{
    /** @use HasFactory<StockReservationFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['status' => ReservationStatus::class, 'expires_at' => 'datetime', 'released_at' => 'datetime'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', ReservationStatus::Active);
    }

    public function scopeExpired(Builder $q): Builder
    {
        return $q->where('status', ReservationStatus::Active)->where('expires_at', '<=', now());
    }
}
