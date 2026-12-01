<?php

namespace App\Models;

use App\Enums\PaymentMethodType;
use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    /** @use HasFactory<PaymentMethodFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => PaymentMethodType::class,
            'is_active' => 'boolean',
            'available_in_pos' => 'boolean',
            'available_online' => 'boolean',
        ];
    }

    public function salePayments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function scopePos(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('available_in_pos', true);
    }

    public function scopeOnline(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('available_online', true);
    }
}
