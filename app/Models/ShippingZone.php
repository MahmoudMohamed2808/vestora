<?php

namespace App\Models;

use Database\Factories\ShippingZoneFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    /** @use HasFactory<ShippingZoneFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['governorates' => 'array', 'fee' => 'decimal:2', 'free_shipping_over' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(SaleShipment::class);
    }

    public function scopeForGovernorate(Builder $q, string $gov): Builder
    {
        return $q->where('is_active', true)->whereJsonContains('governorates', $gov);
    }
}
