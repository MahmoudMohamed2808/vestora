<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\OpenClosed;
use Database\Factories\CashierShiftFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashierShift extends Model
{
    /** @use HasFactory<CashierShiftFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OpenClosed::class,
            'opening_cash' => 'decimal:2', 'expected_cash' => 'decimal:2',
            'counted_cash' => 'decimal:2', 'difference' => 'decimal:2',
            'opened_at' => 'datetime', 'closed_at' => 'datetime',
        ];
    }

    public function register(): BelongsTo
    {
        return $this->belongsTo(Register::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->where('status', OpenClosed::Open);
    }
}
