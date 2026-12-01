<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SalePaymentStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case Refunded = 'refunded';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Completed, self::Failed],
            self::Completed => [self::Refunded],
            self::Failed => [],
            self::Refunded => [],
        };
    }

    public function getLabel(): string
    {
        return __('sale_payment.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Completed => 'success',
            self::Failed => 'danger',
            self::Refunded => 'warning',
        };
    }
}
