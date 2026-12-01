<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MatchStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Pending = 'pending';
    case Matched = 'matched';
    case Variance = 'variance';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Matched, self::Variance],
            self::Matched => [self::Variance],
            self::Variance => [self::Matched],
        };
    }

    public function getLabel(): string
    {
        return __('match.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Matched => 'success',
            self::Variance => 'warning',
        };
    }
}
