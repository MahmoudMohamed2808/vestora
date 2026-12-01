<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReceivableStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Open = 'open';
    case Partial = 'partial';
    case Paid = 'paid';
    case WrittenOff = 'written_off';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::Partial, self::Paid, self::WrittenOff],
            self::Partial => [self::Paid, self::WrittenOff],
            self::Paid => [],
            self::WrittenOff => [],
        };
    }

    public function getLabel(): string
    {
        return __('receivable.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::Partial => 'warning',
            self::Paid => 'success',
            self::WrittenOff => 'gray',
        };
    }
}
