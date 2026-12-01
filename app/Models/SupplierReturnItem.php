<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Database\Factories\SupplierReturnItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierReturnItem extends Model
{
    /** @use HasFactory<SupplierReturnItemFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['unit_cost' => 'decimal:4'];
    }

    public function supplierReturn(): BelongsTo
    {
        return $this->belongsTo(SupplierReturn::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}
