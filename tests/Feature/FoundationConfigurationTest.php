<?php

test('the application is configured for cairo with arabic as the default locale', function () {
    expect(config('app.timezone'))->toBe('Africa/Cairo')
        ->and(config('app.locale'))->toBe('ar')
        ->and(config('app.fallback_locale'))->toBe('en');
});

test('the erp config matches docs/services.md section 5', function () {
    expect(config('erp'))->toBe([
        'discount_limits' => [
            'cashier' => 5,
            'branch-manager' => 20,
            'admin' => 100,
        ],
        'purchase_approval_limits' => [
            'purchaser' => 10000,
            'purchasing-manager' => 100000,
            'admin' => null,
        ],
        'invoice_match_tolerance' => 0.01,
        'reservation_ttl_minutes' => [
            'online_payment' => 30,
            'cod' => 1440,
        ],
        'return_window_days' => 14,
        'allow_negative_stock' => false,
    ]);
});

test('the starter kit layout renders right to left for arabic', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('dir="rtl"', false);
});

test('the filament panel renders right to left for arabic', function () {
    $this->get(route('filament.admin.auth.login'))
        ->assertOk()
        ->assertSee('dir="rtl"', false);
});
