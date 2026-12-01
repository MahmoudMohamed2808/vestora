<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ShipmentStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Pending = 'pending';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Failed = 'failed';
    case Delivered = 'delivered';
    case Returned = 'returned';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Packed, self::Shipped, self::Failed],
            self::Packed => [self::Shipped, self::Failed],
            self::Shipped => [self::Delivered, self::Failed],
            self::Failed => [self::Returned],
            self::Delivered => [],
            self::Returned => [],
        };
    }

    public function getLabel(): string
    {
        return __('shipment.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Packed => 'info',
            self::Shipped => 'warning',
            self::Failed => 'danger',
            self::Delivered => 'success',
            self::Returned => 'gray',
        };
    }
}
