<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\WarehouseType;
use Database\Factories\WarehouseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Warehouse extends Model
{
    /** @use HasFactory<WarehouseFactory> */
    use BranchScoped, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['type' => WarehouseType::class, 'is_sellable' => 'boolean', 'is_active' => 'boolean'];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function registers(): HasMany
    {
        return $this->hasMany(Register::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeSellable(Builder $q): Builder
    {
        return $q->where('is_sellable', true);
    }

    public function scopeMain(Builder $q): Builder
    {
        return $q->where('type', WarehouseType::Main);
    }
}
