<?php

use App\Models\Addon;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;

beforeEach(function () {
    Addon::factory()->enabled()->create(['key' => 'ecommerce']);
});

test('the storefront home page lists active categories and online products', function () {
    $category = Category::factory()->create(['name' => 'Women']);
    $product = Product::factory()->online()->create([
        'name' => 'Linen Shirt',
        'category_id' => $category->id,
    ]);

    ProductVariant::factory()->create(['product_id' => $product->id]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Women')
        ->assertSee('Linen Shirt');
});

test('the storefront home page hides inactive categories and offline products', function () {
    $category = Category::factory()->inactive()->create(['name' => 'Hidden Category']);
    $product = Product::factory()->create([
        'name' => 'Offline Product',
        'category_id' => $category->id,
    ]);

    ProductVariant::factory()->create(['product_id' => $product->id]);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Hidden Category')
        ->assertDontSee('Offline Product');
});

test('the storefront home page redirects to login when the ecommerce add-on is disabled', function () {
    Addon::query()->where('key', 'ecommerce')->update(['is_enabled' => false]);
    cache()->forget('erp.addons.ecommerce');

    $this->get(route('home'))
        ->assertRedirect(route('login'));
});
