<?php

namespace App\Support;

final class EgyptianGovernorates
{
    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return config('storefront.governorates', []);
    }

    public static function isValid(string $governorate): bool
    {
        return in_array($governorate, self::all(), true);
    }
}
