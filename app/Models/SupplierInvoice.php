<?php

namespace App\Models;

use App\Models\Concerns\BranchScoped;
use App\Enums\MatchStatus;
use App\Enums\SupplierInvoiceStatus;
use Database\Factories\SupplierInvoiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class SupplierInvoice extends Model implements HasMedia
{
    /** @use HasFactory<SupplierInvoiceFactory> */
    use BranchScoped, HasFactory, InteractsWithMedia;

    protected function casts(): array
    {
        return [
            'status' => SupplierInvoiceStatus::class,
            'match_status' => MatchStatus::class,
            'invoice_date' => 'date', 'due_date' => 'date', 'approved_at' => 'datetime',
            'subtotal' => 'decimal:2', 'discount_total' => 'decimal:2', 'tax_total' => 'decimal:2',
            'total' => 'decimal:2', 'paid_total' => 'decimal:2', 'variance_amount' => 'decimal:2',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('invoice')->singleFile();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SupplierInvoiceItem::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(PurchaseExpense::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SupplierPaymentAllocation::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected function outstanding(): Attribute
    {
        return Attribute::get(fn () => $this->total - $this->paid_total);
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->whereIn('status', [SupplierInvoiceStatus::Approved, SupplierInvoiceStatus::PartiallyPaid])
            ->where('due_date', '<', today());
    }
}
