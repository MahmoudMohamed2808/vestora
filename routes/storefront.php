<?php

use App\Http\Controllers\Storefront\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::get('locale/{locale}', function (string $locale) {
    abort_unless(array_key_exists($locale, config('app.available_locales', [])), 404);

    session(['locale' => $locale]);

    return back();
})->name('locale.switch');

Route::middleware(['ecommerce'])->group(function (): void {
    Route::livewire('/', 'pages::storefront.home')->name('home');

    Route::livewire('shop', 'pages::storefront.shop')->name('storefront.shop');
    Route::livewire('shop/{category}', 'pages::storefront.shop')->name('storefront.category');
    Route::livewire('collections/{tag}', 'pages::storefront.shop')->name('storefront.collection');

    Route::livewire('products/{slug}', 'pages::storefront.product')->name('storefront.product');
    Route::livewire('search', 'pages::storefront.search')->name('storefront.search');
    Route::livewire('cart', 'pages::storefront.cart')->name('storefront.cart');

    Route::livewire('checkout', 'pages::storefront.checkout')
        ->middleware('throttle:60,1')
        ->name('storefront.checkout');
    Route::livewire('checkout/success/{number}', 'pages::storefront.confirmation')
        ->middleware('signed')
        ->name('storefront.checkout.success');

    Route::livewire('track-order', 'pages::storefront.track-order')
        ->middleware('throttle:30,1')
        ->name('storefront.track-order');

    Route::livewire('stores', 'pages::storefront.stores')->name('storefront.stores');
    Route::livewire('pages/{slug}', 'pages::storefront.page')->name('storefront.page');

    Route::middleware(['auth'])->prefix('account')->name('account.')->group(function (): void {
        Route::livewire('/', 'pages::account.overview')->name('overview');
        Route::livewire('orders', 'pages::account.orders')->name('orders');
        Route::livewire('orders/{number}', 'pages::account.order')->name('order');
        Route::get('orders/{number}/invoice', [InvoiceController::class, 'show'])->name('orders.invoice');
        Route::livewire('orders/{number}/return', 'pages::account.return')->name('orders.return');
        Route::livewire('addresses', 'pages::account.addresses')->name('addresses');
        Route::livewire('profile', 'pages::account.profile')->name('profile');
        Route::livewire('security', 'pages::account.security')->name('security');
    });
});
