<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OpenClosed: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Open = 'open';
    case Closed = 'closed';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::Closed],
            self::Closed => [],
        };
    }

    public function getLabel(): string
    {
        return __('common.open_closed.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Closed => 'gray',
        };
    }
}
