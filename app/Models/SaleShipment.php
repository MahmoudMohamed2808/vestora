<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\ShipmentStatus;
use Database\Factories\SaleShipmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleShipment extends Model
{
    /** @use HasFactory<SaleShipmentFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'fee' => 'decimal:2', 'cod_amount' => 'decimal:2',
            'shipped_at' => 'datetime', 'delivered_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }
}
