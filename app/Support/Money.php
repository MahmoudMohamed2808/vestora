<?php

namespace App\Support;

use Illuminate\Support\Number;

final class Money
{
    /**
     * Format an amount in the storefront currency for the active locale.
     */
    public static function format(float|int|string|null $amount, ?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();
        $value = (float) ($amount ?? 0);

        try {
            return Number::currency($value, config('storefront.currency', 'EGP'), $locale);
        } catch (\Throwable) {
            $formatted = number_format($value, 2);

            return $locale === 'ar'
                ? $formatted.' ج.م'
                : $formatted.' '.config('storefront.currency', 'EGP');
        }
    }

    public static function number(float|int|string|null $value, int $decimals = 0): string
    {
        return number_format((float) ($value ?? 0), $decimals);
    }
}
