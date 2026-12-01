<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\StocktakeStatus;
use App\Enums\StocktakeType;
use Database\Factories\StocktakeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stocktake extends Model
{
    /** @use HasFactory<StocktakeFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return [
            'type' => StocktakeType::class,
            'status' => StocktakeStatus::class,
            'started_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StocktakeItem::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
