<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Database\Factories\StocktakeItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StocktakeItem extends Model
{
    /** @use HasFactory<StocktakeItemFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['system_quantity' => 'integer', 'counted_quantity' => 'integer', 'variance' => 'integer', 'variance_value' => 'decimal:2'];
    }

    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(Stocktake::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function countedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }
}
