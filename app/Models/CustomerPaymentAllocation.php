<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use Database\Factories\CustomerPaymentAllocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPaymentAllocation extends Model
{
    /** @use HasFactory<CustomerPaymentAllocationFactory> */
    use BranchScoped, HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(CustomerPayment::class, 'customer_payment_id');
    }

    public function receivable(): BelongsTo
    {
        return $this->belongsTo(CustomerReceivable::class, 'customer_receivable_id');
    }
}
