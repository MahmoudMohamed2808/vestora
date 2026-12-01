<?php

namespace App\Services\Core;

use App\Exceptions\AddonDisabledException;
use App\Models\Addon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AddonService
{
    private const CACHE_PREFIX = 'erp.addons.';

    private const CACHE_FALLBACK_SECONDS = 3600;

    public function enabled(string $key): bool
    {
        return (bool) $this->cached($key)['enabled'];
    }

    public function assertEnabled(string $key): void
    {
        if (! $this->enabled($key)) {
            throw new AddonDisabledException("Addon [{$key}] is not enabled.");
        }
    }

    public function enable(string $key, ?string $licenseKey = null, ?\DateTimeInterface $expiresAt = null): Addon
    {
        $addon = DB::transaction(function () use ($key, $licenseKey, $expiresAt): Addon {
            $addon = Addon::query()->firstOrNew(['key' => $key]);

            if (! $addon->exists) {
                $addon->name = Str::headline($key);
            }

            $addon->fill([
                'is_enabled' => true,
                'license_key' => $licenseKey ?? $addon->license_key,
                'activated_at' => now(),
                'expires_at' => $expiresAt,
            ]);

            $addon->save();

            return $addon;
        });

        $this->forget($key);

        return $addon;
    }

    public function disable(string $key): Addon
    {
        $addon = DB::transaction(function () use ($key): Addon {
            $addon = Addon::query()->where('key', $key)->lockForUpdate()->firstOrFail();
            $addon->is_enabled = false;
            $addon->save();

            return $addon;
        });

        $this->forget($key);

        return $addon;
    }

    public function setting(string $key, string $path, mixed $default = null): mixed
    {
        return data_get($this->cached($key)['settings'] ?? [], $path, $default);
    }

    /**
     * @return array{enabled: bool, expires_at: \DateTimeInterface|null, settings: array<string, mixed>}
     */
    private function cached(string $key): array
    {
        $cacheKey = $this->cacheKey($key);
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && $this->isFresh($cached)) {
            return $cached;
        }

        Cache::forget($cacheKey);

        $addon = Addon::query()->where('key', $key)->first();

        $entry = [
            'enabled' => $addon?->isActive() ?? false,
            'expires_at' => $addon?->expires_at,
            'settings' => $addon?->settings ?? [],
        ];

        Cache::put($cacheKey, $entry, $this->ttlFor($addon));

        return $entry;
    }

    /**
     * @param  array{enabled: bool, expires_at: \DateTimeInterface|null, settings: array<string, mixed>}  $entry
     */
    private function isFresh(array $entry): bool
    {
        $expiresAt = $entry['expires_at'] ?? null;

        return $expiresAt === null || now()->lessThan($expiresAt);
    }

    private function ttlFor(?Addon $addon): \DateTimeInterface
    {
        if ($addon?->expires_at !== null && $addon->expires_at->isFuture()) {
            return $addon->expires_at;
        }

        return now()->addSeconds(self::CACHE_FALLBACK_SECONDS);
    }

    private function forget(string $key): void
    {
        Cache::forget($this->cacheKey($key));
    }

    private function cacheKey(string $key): string
    {
        return self::CACHE_PREFIX.Str::lower(trim($key));
    }
}
