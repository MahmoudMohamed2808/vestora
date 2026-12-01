<?php

use App\Exceptions\AddonDisabledException;
use App\Models\Addon;
use App\Services\Core\AddonService;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::flush();
});

function addonService(): AddonService
{
    return app(AddonService::class);
}

it('treats a missing addon as disabled', function () {
    expect(addonService()->enabled('ecommerce'))->toBeFalse();

    expect(fn () => addonService()->assertEnabled('ecommerce'))
        ->toThrow(AddonDisabledException::class, 'Addon [ecommerce] is not enabled.');
});

it('caches reads and invalidates the cache when enabled or disabled', function () {
    $addon = Addon::factory()->enabled()->create(['key' => 'loyalty']);
    $service = addonService();

    expect($service->enabled('loyalty'))->toBeTrue()
        ->and(Cache::has('erp.addons.loyalty'))->toBeTrue();

    $addon->update(['is_enabled' => false]);

    expect($service->enabled('loyalty'))->toBeTrue();

    $service->disable('loyalty');

    expect($service->enabled('loyalty'))->toBeFalse();

    $service->enable('loyalty');

    expect($service->enabled('loyalty'))->toBeTrue();
});

it('respects expires_at even when the value was already cached', function () {
    Addon::factory()->enabled()->create([
        'key' => 'advanced_reports',
        'expires_at' => now()->addDay(),
    ]);

    $service = addonService();

    expect($service->enabled('advanced_reports'))->toBeTrue();

    $this->travelTo(now()->addDays(2));

    try {
        expect($service->enabled('advanced_reports'))->toBeFalse();
    } finally {
        $this->travelBack();
    }
});

it('enables an addon with its license and activation details', function () {
    $expiresAt = now()->addYear();

    $addon = addonService()->enable('api', 'license-123', $expiresAt);

    expect($addon->key)->toBe('api')
        ->and($addon->name)->toBe('Api')
        ->and($addon->is_enabled)->toBeTrue()
        ->and($addon->license_key)->toBe('license-123')
        ->and($addon->activated_at)->not->toBeNull()
        ->and($addon->expires_at->timestamp)->toBe($expiresAt->timestamp)
        ->and(addonService()->enabled('api'))->toBeTrue();
});

it('disables an addon and returns it', function () {
    $addon = Addon::factory()->enabled()->create(['key' => 'ecommerce']);

    $disabled = addonService()->disable('ecommerce');

    expect($disabled->is_enabled)->toBeFalse()
        ->and($addon->refresh()->is_enabled)->toBeFalse()
        ->and(addonService()->enabled('ecommerce'))->toBeFalse();
});

it('reads settings with dot notation and falls back to the default', function () {
    Addon::factory()->enabled()->create([
        'key' => 'api',
        'settings' => [
            'limits' => ['requests' => 120],
            'sandbox' => true,
        ],
    ]);

    expect(addonService()->setting('api', 'limits.requests'))->toBe(120)
        ->and(addonService()->setting('api', 'sandbox'))->toBeTrue()
        ->and(addonService()->setting('api', 'limits.missing', 'fallback'))->toBe('fallback');
});
