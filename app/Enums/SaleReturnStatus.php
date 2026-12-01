<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SaleReturnStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Pending = 'pending';
    case Approved = 'approved';
    case Completed = 'completed';
    case Rejected = 'rejected';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Approved, self::Completed, self::Rejected],
            self::Approved => [self::Completed],
            self::Completed => [],
            self::Rejected => [],
        };
    }

    public function getLabel(): string
    {
        return __('sale_return.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'info',
            self::Completed => 'success',
            self::Rejected => 'danger',
        };
    }
}
