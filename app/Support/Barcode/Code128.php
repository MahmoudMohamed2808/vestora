<?php

namespace App\Support\Barcode;

/**
 * Minimal Code 128-B SVG renderer. No external dependency is required for
 * label printing, which keeps the thermal/browser print path self-contained.
 */
final class Code128
{
    /**
     * Code 128 element widths. Each string alternates bar/space widths.
     *
     * @var array<int, string>
     */
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312',
        '132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222',
        '123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131',
        '311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321',
        '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121',
        '313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321',
        '331121', '312113', '312311', '332111', '314111', '221411', '431111', '111224',
        '111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114',
        '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112',
        '421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113',
        '114311', '411113', '411311', '113141', '114131', '311141', '411131', '211412',
        '211214', '211232', '2331112',
    ];

    public static function svg(string $value, int $height = 42, float $moduleWidth = 1.4): string
    {
        $value = trim($value);

        if ($value === '') {
            return '';
        }

        $values = [104];
        $length = strlen($value);

        for ($index = 0; $index < $length; $index++) {
            $code = ord($value[$index]);

            if ($code < 32 || $code > 126) {
                $value = preg_replace('/[^\x20-\x7E]/', '', $value) ?? '';
                $values = [104];

                for ($index = 0, $length = strlen($value); $index < $length; $index++) {
                    $values[] = ord($value[$index]) - 32;
                }

                break;
            }

            $values[] = $code - 32;
        }

        if (count($values) === 1) {
            return '';
        }

        $checksum = 104;

        foreach ($values as $position => $value_) {
            if ($position === 0) {
                continue;
            }

            $checksum += $value_ * $position;
        }

        $values[] = $checksum % 103;
        $values[] = 106;

        $x = 0;
        $bars = [];

        foreach ($values as $patternIndex) {
            $pattern = self::PATTERNS[$patternIndex];
            $isBar = true;

            for ($i = 0, $iMax = strlen($pattern); $i < $iMax; $i++) {
                $width = ((int) $pattern[$i]) * $moduleWidth;

                if ($isBar) {
                    $bars[] = sprintf(
                        '<rect x="%.2F" y="0" width="%.2F" height="%d" />',
                        $x,
                        $width,
                        $height,
                    );
                }

                $x += $width;
                $isBar = ! $isBar;
            }
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%.2F" height="%d" viewBox="0 0 %.2F %d" shape-rendering="crispEdges" role="img" aria-label="%s">%s</svg>',
            $x,
            $height,
            $x,
            $height,
            e($value),
            implode('', $bars),
        );
    }
}
