<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SupplierReturnStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Draft = 'draft';
    case Approved = 'approved';
    case Shipped = 'shipped';
    case Settled = 'settled';
    case Cancelled = 'cancelled';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Approved, self::Cancelled],
            self::Approved => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Settled],
            self::Settled => [],
            self::Cancelled => [],
        };
    }

    public function getLabel(): string
    {
        return __('supplier_return.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Approved => 'info',
            self::Shipped => 'warning',
            self::Settled => 'success',
            self::Cancelled => 'danger',
        };
    }
}
