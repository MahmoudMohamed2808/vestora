<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StocktakeStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Draft = 'draft';
    case Counting = 'counting';
    case Review = 'review';
    case Approved = 'approved';
    case Cancelled = 'cancelled';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Counting, self::Cancelled],
            self::Counting => [self::Review, self::Cancelled],
            self::Review => [self::Approved, self::Cancelled],
            self::Approved => [],
            self::Cancelled => [],
        };
    }

    public function getLabel(): string
    {
        return __('stocktake.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Counting => 'info',
            self::Review => 'warning',
            self::Approved => 'success',
            self::Cancelled => 'danger',
        };
    }
}
