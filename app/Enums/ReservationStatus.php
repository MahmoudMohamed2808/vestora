<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReservationStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Active = 'active';
    case Released = 'released';
    case Expired = 'expired';
    case Fulfilled = 'fulfilled';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Active => [self::Released, self::Expired, self::Fulfilled],
            self::Released => [],
            self::Expired => [],
            self::Fulfilled => [],
        };
    }

    public function getLabel(): string
    {
        return __('reservation.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'info',
            self::Released => 'gray',
            self::Expired => 'warning',
            self::Fulfilled => 'success',
        };
    }
}
