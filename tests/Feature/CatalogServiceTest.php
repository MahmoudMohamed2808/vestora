<?php

use App\Enums\BarcodeType;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\SizeGroup;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Catalog\CatalogService;
use Spatie\Activitylog\Models\Activity;

function catalogService(): CatalogService
{
    return app(CatalogService::class);
}

/**
 * @param  array<int, string>  $names
 * @return array{0: SizeGroup, 1: array<string, Size>}
 */
function catalogSizeGroup(array $names = ['S', 'M']): array
{
    $group = SizeGroup::factory()->create();
    $sizes = [];

    foreach ($names as $index => $name) {
        $sizes[$name] = Size::factory()->create([
            'size_group_id' => $group->id,
            'name' => $name,
            'sort_order' => $index,
        ]);
    }

    return [$group, $sizes];
}

/**
 * @return array<string, mixed>
 */
function catalogProductData(SizeGroup $group, string $code = 'TS-100', float $price = 250): array
{
    return [
        'code' => $code,
        'name' => "Classic Tee {$code}",
        'slug' => fake()->unique()->slug(3),
        'category_id' => Category::factory()->create()->id,
        'size_group_id' => $group->id,
        'default_price' => $price,
        'tax_rate' => 14,
        'is_active' => true,
        'is_online' => false,
    ];
}

function assertValidEan13(string $barcode): void
{
    expect($barcode)->toMatch('/^\d{13}$/');

    $payload = substr($barcode, 0, 12);
    $sum = 0;

    foreach (str_split($payload) as $index => $digit) {
        $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
    }

    expect((int) $barcode[12])->toBe((10 - ($sum % 10)) % 10);
}

it('builds the color x size grid with unique SKUs and EAN-13 barcodes', function () {
    [$group, $sizes] = catalogSizeGroup(['S', 'M']);
    $black = Color::factory()->create(['name' => 'Black']);
    $white = Color::factory()->create(['name' => 'White']);

    $product = catalogService()->createProductWithVariants(
        catalogProductData($group),
        [$black->id, $white->id],
        [$sizes['S']->id, $sizes['M']->id],
        [
            $black->id => [
                $sizes['M']->id => ['price' => 275.0, 'reorder_level' => 5],
            ],
        ],
    );

    expect($product->variants)->toHaveCount(4)
        ->and($product->variants->pluck('sku')->all())->toBe([
            'TS100-BLK-S',
            'TS100-BLK-M',
            'TS100-WHT-S',
            'TS100-WHT-M',
        ]);

    $blackMedium = $product->variants->firstWhere('sku', 'TS100-BLK-M');

    expect((float) $blackMedium->price)->toBe(275.0)
        ->and($blackMedium->reorder_level)->toBe(5)
        ->and($blackMedium->barcodes)->toHaveCount(1)
        ->and($blackMedium->barcodes->first()->is_primary)->toBeTrue();

    foreach ($product->variants as $variant) {
        expect($variant->barcodes)->toHaveCount(1);

        $barcode = $variant->barcodes->first();

        expect($barcode->type)->toBe(BarcodeType::Internal);

        assertValidEan13($barcode->barcode);
    }
});

it('finds a variant by any of its barcodes and returns null for unknown codes', function () {
    [$group, $sizes] = catalogSizeGroup(['S']);
    $black = Color::factory()->create(['name' => 'Black']);

    $product = catalogService()->createProductWithVariants(
        catalogProductData($group),
        [$black->id],
        [$sizes['S']->id],
    );

    $variant = $product->variants->first();
    $barcode = $variant->barcodes->first()->barcode;

    $found = catalogService()->findByBarcode($barcode);

    expect($found)->not->toBeNull()
        ->and($found->is($variant))->toBeTrue()
        ->and($found->product->is($product))->toBeTrue()
        ->and(catalogService()->findByBarcode('0000000000000'))->toBeNull();
});

it('generates a unique SKU when the base SKU is already taken', function () {
    [$group, $sizes] = catalogSizeGroup(['S']);
    $black = Color::factory()->create(['name' => 'Black']);

    $product = catalogService()->createProductWithVariants(
        catalogProductData($group),
        [$black->id],
        [$sizes['S']->id],
    );

    $existingSku = $product->variants->first()->sku;
    $nextSku = catalogService()->generateSku($product, $black, $sizes['S']);

    expect($nextSku)->toBe("{$existingSku}-2")
        ->and(ProductVariant::query()->where('sku', $nextSku)->exists())->toBeFalse();

    ProductVariant::query()->create([
        'product_id' => $product->id,
        'color_id' => $black->id,
        'size_id' => Size::factory()->create(['size_group_id' => $group->id, 'name' => 'XL'])->id,
        'sku' => $nextSku,
    ]);

    expect(catalogService()->generateSku($product, $black, $sizes['S']))->toBe("{$existingSku}-3");
});

it('rejects sizes that do not belong to the product size group', function () {
    [$groupA, $sizesA] = catalogSizeGroup(['S', 'M']);
    [, $sizesB] = catalogSizeGroup(['L']);
    $black = Color::factory()->create(['name' => 'Black']);

    $data = catalogProductData($groupA, 'BAD-100');

    expect(fn () => catalogService()->createProductWithVariants(
        $data,
        [$black->id],
        [$sizesA['S']->id, $sizesB['L']->id],
    ))->toThrow(InvalidArgumentException::class, 'Every size must belong to the product size group.');

    expect(Product::query()->where('code', 'BAD-100')->exists())->toBeFalse()
        ->and(ProductVariant::query()->count())->toBe(0);
});

it('rejects a compare-at price below the effective selling price', function () {
    [$group, $sizes] = catalogSizeGroup(['S']);
    $black = Color::factory()->create(['name' => 'Black']);

    $data = catalogProductData($group, 'SALE-100', 250);
    $data['compare_at_price'] = 200;

    expect(fn () => catalogService()->createProductWithVariants(
        $data,
        [$black->id],
        [$sizes['S']->id],
    ))->toThrow(InvalidArgumentException::class, 'The compare-at price cannot be below the product price.');

    expect(Product::query()->count())->toBe(0);
});

it('keeps barcodes unique and supports supplier barcodes', function () {
    [$group, $sizes] = catalogSizeGroup(['S']);
    $black = Color::factory()->create(['name' => 'Black']);
    $supplier = Supplier::factory()->create();

    $product = catalogService()->createProductWithVariants(
        catalogProductData($group),
        [$black->id],
        [$sizes['S']->id],
    );

    $variant = $product->variants->first();

    $barcode = catalogService()->addBarcode($variant, 'SUP-123456', BarcodeType::Supplier, $supplier);

    expect($barcode->type)->toBe(BarcodeType::Supplier)
        ->and($barcode->supplier_id)->toBe($supplier->id)
        ->and($barcode->is_primary)->toBeFalse()
        ->and(catalogService()->findByBarcode('SUP-123456')->is($variant))->toBeTrue();

    expect(fn () => catalogService()->addBarcode($variant, 'SUP-123456', BarcodeType::Supplier, $supplier))
        ->toThrow(InvalidArgumentException::class, 'Barcode [SUP-123456] is already assigned to a variant.');

    expect(ProductBarcode::query()->where('barcode', 'SUP-123456')->count())->toBe(1);
});

it('changes prices and writes the old and new value to the activity log', function () {
    [$group, $sizes] = catalogSizeGroup(['S']);
    $black = Color::factory()->create(['name' => 'Black']);

    $product = catalogService()->createProductWithVariants(
        catalogProductData($group),
        [$black->id],
        [$sizes['S']->id],
    );

    $variant = $product->variants->first();

    catalogService()->changePrice($variant, 275.50);

    expect((float) $variant->refresh()->price)->toBe(275.50);

    $activity = Activity::query()
        ->where('event', 'price_changed')
        ->where('subject_type', 'product_variant')
        ->where('subject_id', $variant->id)
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and((float) $activity->getProperty('new_price'))->toBe(275.50)
        ->and($activity->getProperty('old_price'))->toBeNull();

    catalogService()->changePrice($product, 300.0);

    expect((float) $product->refresh()->default_price)->toBe(300.0);

    $variant->compare_at_price = 260;
    $variant->save();

    expect(fn () => catalogService()->changePrice($variant, 300.0))
        ->toThrow(InvalidArgumentException::class);
});

it('deactivates a removed variant that has stock history instead of deleting it', function () {
    [$group, $sizes] = catalogSizeGroup(['S', 'M', 'L']);
    $black = Color::factory()->create(['name' => 'Black']);
    $white = Color::factory()->create(['name' => 'White']);

    $product = catalogService()->createProductWithVariants(
        catalogProductData($group),
        [$black->id, $white->id],
        [$sizes['S']->id, $sizes['M']->id],
    );

    $whiteSmall = $product->variants
        ->first(fn (ProductVariant $variant): bool => $variant->color_id === $white->id && $variant->size_id === $sizes['S']->id);

    $whiteMedium = $product->variants
        ->first(fn (ProductVariant $variant): bool => $variant->color_id === $white->id && $variant->size_id === $sizes['M']->id);

    StockMovement::factory()->create([
        'product_variant_id' => $whiteMedium->id,
        'warehouse_id' => Warehouse::factory()->create()->id,
    ]);

    catalogService()->syncVariants($product, [$black->id], [$sizes['S']->id, $sizes['M']->id]);

    $whiteSmall = ProductVariant::query()->withTrashed()->findOrFail($whiteSmall->id);
    $whiteMedium = ProductVariant::query()->withTrashed()->findOrFail($whiteMedium->id);

    expect($whiteSmall->trashed())->toBeTrue()
        ->and($whiteSmall->is_active)->toBeFalse()
        ->and($whiteMedium->trashed())->toBeFalse()
        ->and($whiteMedium->is_active)->toBeFalse()
        ->and($whiteMedium->movements()->count())->toBe(1)
        ->and(ProductVariant::query()->where('product_id', $product->id)->count())->toBe(3)
        ->and(ProductVariant::query()->withTrashed()->where('product_id', $product->id)->count())->toBe(4);
});

it('deactivates a removed variant that only has a stock level', function () {
    [$group, $sizes] = catalogSizeGroup(['S', 'M']);
    $black = Color::factory()->create(['name' => 'Black']);

    $product = catalogService()->createProductWithVariants(
        catalogProductData($group),
        [$black->id],
        [$sizes['S']->id, $sizes['M']->id],
    );

    $medium = $product->variants
        ->first(fn (ProductVariant $variant): bool => $variant->size_id === $sizes['M']->id);

    StockLevel::factory()->create([
        'product_variant_id' => $medium->id,
        'warehouse_id' => Warehouse::factory()->create()->id,
        'on_hand' => 4,
    ]);

    catalogService()->syncVariants($product, [$black->id], [$sizes['S']->id]);

    $retired = ProductVariant::query()->withTrashed()->findOrFail($medium->id);

    expect($retired->trashed())->toBeFalse()
        ->and($retired->is_active)->toBeFalse()
        ->and($retired->stockLevels()->count())->toBe(1);
});

it('restores a removed variant and adds new combinations on the next sync', function () {
    [$group, $sizes] = catalogSizeGroup(['S', 'M', 'L']);
    $black = Color::factory()->create(['name' => 'Black']);
    $white = Color::factory()->create(['name' => 'White']);

    $product = catalogService()->createProductWithVariants(
        catalogProductData($group),
        [$black->id, $white->id],
        [$sizes['S']->id, $sizes['M']->id],
    );

    $whiteSmall = $product->variants
        ->first(fn (ProductVariant $variant): bool => $variant->color_id === $white->id && $variant->size_id === $sizes['S']->id);

    catalogService()->syncVariants($product, [$black->id], [$sizes['S']->id]);

    $removed = ProductVariant::query()->withTrashed()->findOrFail($whiteSmall->id);
    expect($removed->trashed())->toBeTrue();

    $product = catalogService()->syncVariants(
        $product->refresh(),
        [$black->id, $white->id],
        [$sizes['S']->id, $sizes['M']->id, $sizes['L']->id],
    );

    $restored = ProductVariant::query()->withTrashed()->findOrFail($whiteSmall->id);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->is_active)->toBeTrue()
        ->and(ProductVariant::query()->where('product_id', $product->id)->count())->toBe(6)
        ->and(ProductVariant::query()
            ->where('product_id', $product->id)
            ->where('color_id', $white->id)
            ->where('size_id', $sizes['L']->id)
            ->first()
            ->barcodes()
            ->count())->toBe(1);
});
