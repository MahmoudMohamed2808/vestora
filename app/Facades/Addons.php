<?php

namespace App\Facades;

use App\Services\Core\AddonService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool enabled(string $key)
 * @method static void assertEnabled(string $key)
 * @method static \App\Models\Addon enable(string $key, ?string $licenseKey = null, ?\DateTimeInterface $expiresAt = null)
 * @method static \App\Models\Addon disable(string $key)
 * @method static mixed setting(string $key, string $path, mixed $default = null)
 *
 * @see AddonService
 */
class Addons extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AddonService::class;
    }
}
