<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\ReceivableStatus;
use Database\Factories\CustomerReceivableFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerReceivable extends Model
{
    /** @use HasFactory<CustomerReceivableFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ReceivableStatus::class,
            'amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'written_off_amount' => 'decimal:2',
            'due_date' => 'date', 'settled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CustomerPaymentAllocation::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected function outstanding(): Attribute
    {
        return Attribute::get(fn () => $this->amount - $this->paid_amount - $this->written_off_amount);
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->whereIn('status', [ReceivableStatus::Open, ReceivableStatus::Partial])
            ->where('due_date', '<', today());
    }
}
