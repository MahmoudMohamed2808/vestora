<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Database\Factories\SaleItemFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    /** @use HasFactory<SaleItemFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2', 'unit_cost' => 'decimal:4', 'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'line_total' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function discountApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discount_approved_by');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(StockReservation::class);
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    protected function returnableQuantity(): Attribute
    {
        return Attribute::get(fn () => $this->quantity - $this->returned_quantity);
    }

    protected function margin(): Attribute
    {
        return Attribute::get(fn () => $this->line_total - ($this->unit_cost * $this->quantity));
    }
}
