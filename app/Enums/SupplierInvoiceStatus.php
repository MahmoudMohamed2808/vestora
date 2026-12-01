<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SupplierInvoiceStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Draft = 'draft';
    case Matching = 'matching';
    case Approved = 'approved';
    case ApprovedWithVariance = 'approved_with_variance';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Matching, self::Cancelled],
            self::Matching => [self::Approved, self::ApprovedWithVariance, self::Cancelled],
            self::Approved => [self::PartiallyPaid, self::Paid],
            self::ApprovedWithVariance => [self::PartiallyPaid, self::Paid],
            self::PartiallyPaid => [self::Paid],
            self::Paid => [],
            self::Cancelled => [],
        };
    }

    public function getLabel(): string
    {
        return __('supplier_invoice.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Matching => 'info',
            self::Approved => 'success',
            self::ApprovedWithVariance => 'warning',
            self::PartiallyPaid => 'warning',
            self::Paid => 'success',
            self::Cancelled => 'danger',
        };
    }
}
