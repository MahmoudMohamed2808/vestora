<?php

namespace App\Enums;

use App\Enums\Concerns\HasTransitions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum GoodsReceiptStatus: string implements HasColor, HasLabel
{
    use HasTransitions;

    case Draft = 'draft';
    case Inspecting = 'inspecting';
    case Posted = 'posted';
    case Cancelled = 'cancelled';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Inspecting, self::Cancelled],
            self::Inspecting => [self::Posted, self::Cancelled],
            self::Posted => [],
            self::Cancelled => [],
        };
    }

    public function getLabel(): string
    {
        return __('goods_receipt.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Inspecting => 'warning',
            self::Posted => 'success',
            self::Cancelled => 'danger',
        };
    }
}
