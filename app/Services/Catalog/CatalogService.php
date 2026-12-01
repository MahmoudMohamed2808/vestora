<?php

namespace App\Services\Catalog;

use App\Enums\BarcodeType;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Models\SaleItem;
use App\Models\Size;
use App\Models\Supplier;
use App\Services\Core\DocumentNumberService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CatalogService
{
    /**
     * Human-friendly abbreviations for the colours shipped with the ERP.
     * Anything else falls back to the first three characters of the name.
     *
     * @var array<string, string>
     */
    private const COLOR_CODES = [
        'black' => 'BLK',
        'white' => 'WHT',
        'navy' => 'NVY',
        'beige' => 'BEG',
        'red' => 'RED',
        'green' => 'GRN',
        'blue' => 'BLU',
        'grey' => 'GRY',
        'gray' => 'GRY',
        'brown' => 'BRN',
        'pink' => 'PNK',
        'purple' => 'PUR',
        'orange' => 'ORG',
        'yellow' => 'YLW',
        'silver' => 'SLV',
        'gold' => 'GLD',
        'cream' => 'CRM',
        'maroon' => 'MAR',
        'olive' => 'OLV',
        'teal' => 'TEL',
    ];

    public function __construct(private DocumentNumberService $numbers) {}

    /**
     * Create a product with its color x size variants in one go.
     * $data: product attributes. $colorIds / $sizeIds: the variant grid.
     * Optional $overrides[colorId][sizeId] = ['price' => ..., 'reorder_level' => ...].
     */
    public function createProductWithVariants(array $data, array $colorIds, array $sizeIds, array $overrides = []): Product
    {
        $colorIds = $this->normaliseIds($colorIds);
        $sizeIds = $this->normaliseIds($sizeIds);

        return DB::transaction(function () use ($data, $colorIds, $sizeIds, $overrides): Product {
            $this->assertSizesBelongToGroup($data['size_group_id'] ?? null, $sizeIds);

            $colors = $this->colors($colorIds);
            $sizes = $this->sizes($sizeIds);

            $this->assertCompareAtPrice($data, $overrides);

            if (! isset($data['slug']) || $data['slug'] === '') {
                $data['slug'] = $this->uniqueSlug($data['name'] ?? $data['code'] ?? 'product');
            }

            $product = Product::query()->create($data);

            foreach ($colors as $color) {
                foreach ($sizes as $size) {
                    $override = $overrides[$color->getKey()][$size->getKey()] ?? [];

                    $variant = ProductVariant::query()->create([
                        'product_id' => $product->getKey(),
                        'color_id' => $color->getKey(),
                        'size_id' => $size->getKey(),
                        'sku' => $this->generateSku($product, $color, $size),
                        'price' => $override['price'] ?? null,
                        'compare_at_price' => $override['compare_at_price'] ?? null,
                        'reorder_level' => $override['reorder_level'] ?? 0,
                        'is_active' => true,
                    ]);

                    $this->generateInternalBarcode($variant);
                }
            }

            return $product->load(['variants.barcodes', 'variants.color', 'variants.size']);
        });
    }

    /**
     * Adds new combos, restores returning combos, and retires removed ones.
     * A variant that has stock history is deactivated instead of deleted.
     */
    public function syncVariants(Product $product, array $colorIds, array $sizeIds): Product
    {
        $colorIds = $this->normaliseIds($colorIds);
        $sizeIds = $this->normaliseIds($sizeIds);

        return DB::transaction(function () use ($product, $colorIds, $sizeIds): Product {
            $this->assertSizesBelongToGroup($product->size_group_id, $sizeIds);

            $colors = $this->colors($colorIds);
            $sizes = $this->sizes($sizeIds);

            $existing = $product->variants()
                ->withTrashed()
                ->get()
                ->keyBy(fn (ProductVariant $variant): string => "{$variant->color_id}-{$variant->size_id}");

            $desired = [];

            foreach ($colors as $color) {
                foreach ($sizes as $size) {
                    $key = "{$color->getKey()}-{$size->getKey()}";
                    $desired[$key] = true;

                    $variant = $existing->get($key);

                    if ($variant !== null) {
                        if ($variant->trashed()) {
                            $variant->restore();
                        }

                        if (! $variant->is_active) {
                            $variant->is_active = true;
                            $variant->save();
                        }

                        continue;
                    }

                    $variant = ProductVariant::query()->create([
                        'product_id' => $product->getKey(),
                        'color_id' => $color->getKey(),
                        'size_id' => $size->getKey(),
                        'sku' => $this->generateSku($product, $color, $size),
                        'price' => null,
                        'reorder_level' => 0,
                        'is_active' => true,
                    ]);

                    $this->generateInternalBarcode($variant);
                }
            }

            foreach ($existing as $key => $variant) {
                if (isset($desired[$key])) {
                    continue;
                }

                $this->retireVariant($variant);
            }

            return $product->load(['variants.barcodes', 'variants.color', 'variants.size']);
        });
    }

    /**
     * Build a unique SKU in the form CODE-COLORCODE-SIZE (for example TS100-BLK-M).
     */
    public function generateSku(Product $product, Color $color, Size $size): string
    {
        $base = implode('-', [
            $this->productCode($product),
            $this->colorCode($color),
            $this->sizeCode($size),
        ]);

        $base = Str::limit($base, 55, '');
        $sku = $base;
        $suffix = 2;

        while (ProductVariant::query()->withTrashed()->where('sku', $sku)->exists()) {
            $sku = "{$base}-{$suffix}";
            $suffix++;
        }

        return $sku;
    }

    /**
     * Generate an EAN-13 barcode from the product_barcode sequence, including
     * the required check digit, and attach it to the variant.
     */
    public function generateInternalBarcode(ProductVariant $variant): ProductBarcode
    {
        return DB::transaction(function () use ($variant): ProductBarcode {
            $variant = ProductVariant::query()
                ->whereKey($variant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $attempt = 0;

            do {
                if ($attempt++ >= 10) {
                    throw new \RuntimeException('Unable to generate a unique internal barcode.');
                }

                $number = $this->nextSequenceNumber('product_barcode');
                $payload = sprintf('%04d%08d', (int) now()->year, $number);
                $barcode = $payload.$this->ean13CheckDigit($payload);
            } while (ProductBarcode::query()->where('barcode', $barcode)->exists());

            return ProductBarcode::query()->create([
                'product_variant_id' => $variant->getKey(),
                'barcode' => $barcode,
                'type' => BarcodeType::Internal,
                'supplier_id' => null,
                'is_primary' => ! $variant->barcodes()->where('is_primary', true)->exists(),
            ]);
        });
    }

    public function addBarcode(ProductVariant $variant, string $code, BarcodeType $type, ?Supplier $supplier = null): ProductBarcode
    {
        $code = trim($code);

        if ($code === '') {
            throw new InvalidArgumentException('A barcode cannot be empty.');
        }

        return DB::transaction(function () use ($variant, $code, $type, $supplier): ProductBarcode {
            if (ProductBarcode::query()->where('barcode', $code)->exists()) {
                throw new InvalidArgumentException("Barcode [{$code}] is already assigned to a variant.");
            }

            $variant = ProductVariant::query()
                ->whereKey($variant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            return ProductBarcode::query()->create([
                'product_variant_id' => $variant->getKey(),
                'barcode' => $code,
                'type' => $type,
                'supplier_id' => $supplier?->getKey(),
                'is_primary' => ! $variant->barcodes()->exists(),
            ]);
        });
    }

    /**
     * POS scan entry point: one lookup on the unique barcode index.
     */
    public function findByBarcode(string $code): ?ProductVariant
    {
        $code = trim($code);

        if ($code === '') {
            return null;
        }

        return ProductVariant::query()
            ->whereHas('barcodes', fn ($query) => $query->where('barcode', $code))
            ->with(['product', 'color', 'size'])
            ->first();
    }

    /**
     * Change the selling price and record the old/new value in the activity log.
     */
    public function changePrice(Product|ProductVariant $target, float $price): void
    {
        if ($price < 0) {
            throw new InvalidArgumentException('A price cannot be negative.');
        }

        DB::transaction(function () use ($target, $price): void {
            $model = $target->newQuery()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $field = $model instanceof Product ? 'default_price' : 'price';

            if ($model->compare_at_price !== null && $price > (float) $model->compare_at_price) {
                throw new InvalidArgumentException(
                    "The selling price cannot exceed the compare-at price of {$model->compare_at_price}."
                );
            }

            $oldPrice = $model->{$field} === null ? null : (float) $model->{$field};

            $model->{$field} = $price;
            $model->save();

            activity()
                ->performedOn($model)
                ->event('price_changed')
                ->withProperties([
                    'field' => $field,
                    'old_price' => $oldPrice,
                    'new_price' => $price,
                ])
                ->log('Price changed');
        });
    }

    public function importFromSpreadsheet(string $path): array
    {
        throw new \LogicException('Not implemented');
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int, int>
     */
    private function normaliseIds(array $ids): array
    {
        return array_values(array_unique(array_map(
            fn (int|string $id): int => (int) $id,
            $ids,
        )));
    }

    /**
     * @param  array<int, int>  $sizeIds
     */
    private function assertSizesBelongToGroup(int|string|null $sizeGroupId, array $sizeIds): void
    {
        if ($sizeGroupId === null) {
            throw new InvalidArgumentException('A size group is required to build product variants.');
        }

        if ($sizeIds === []) {
            return;
        }

        $matching = Size::query()
            ->whereIn('id', $sizeIds)
            ->where('size_group_id', $sizeGroupId)
            ->count();

        if ($matching !== count($sizeIds)) {
            throw new InvalidArgumentException('Every size must belong to the product size group.');
        }
    }

    /**
     * @param  array<int, int>  $colorIds
     * @return Collection<int, Color>
     */
    private function colors(array $colorIds): Collection
    {
        $colors = Color::query()->whereIn('id', $colorIds)->get()->keyBy('id');

        if ($colors->count() !== count($colorIds)) {
            throw new InvalidArgumentException('One or more selected colors do not exist.');
        }

        return $colors;
    }

    /**
     * @param  array<int, int>  $sizeIds
     * @return Collection<int, Size>
     */
    private function sizes(array $sizeIds): Collection
    {
        $sizes = Size::query()->whereIn('id', $sizeIds)->get()->keyBy('id');

        if ($sizes->count() !== count($sizeIds)) {
            throw new InvalidArgumentException('One or more selected sizes do not exist.');
        }

        return $sizes;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int|string, array<int|string, array<string, mixed>>>  $overrides
     */
    private function assertCompareAtPrice(array $data, array $overrides): void
    {
        if (! isset($data['compare_at_price'])) {
            return;
        }

        $compareAtPrice = (float) $data['compare_at_price'];
        $defaultPrice = (float) ($data['default_price'] ?? 0);

        if ($compareAtPrice < $defaultPrice) {
            throw new InvalidArgumentException('The compare-at price cannot be below the product price.');
        }

        foreach ($overrides as $sizes) {
            foreach ($sizes as $override) {
                if (isset($override['price']) && (float) $override['price'] > $compareAtPrice) {
                    throw new InvalidArgumentException('The compare-at price cannot be below a variant price.');
                }
            }
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::query()->withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function productCode(Product $product): string
    {
        $code = preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii((string) $product->code)));

        return Str::limit($code ?: 'PROD', 20, '');
    }

    private function colorCode(Color $color): string
    {
        $name = Str::lower(trim(Str::ascii((string) $color->name)));

        if (isset(self::COLOR_CODES[$name])) {
            return self::COLOR_CODES[$name];
        }

        $code = preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii((string) $color->name)));

        return Str::limit($code ?: 'CLR', 3, '');
    }

    private function sizeCode(Size $size): string
    {
        $code = preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii((string) $size->name)));

        return Str::limit($code ?: 'SZ', 6, '');
    }

    private function nextSequenceNumber(string $documentType): int
    {
        $formatted = $this->numbers->next($documentType);
        $position = strrpos($formatted, '-');

        return (int) substr($formatted, $position === false ? 0 : $position + 1);
    }

    private function ean13CheckDigit(string $payload): int
    {
        $sum = 0;

        foreach (str_split($payload) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return (10 - ($sum % 10)) % 10;
    }

    private function retireVariant(ProductVariant $variant): void
    {
        if (! $variant->trashed() && $variant->is_active) {
            $variant->is_active = false;
            $variant->save();
        }

        if (! $this->variantHasHistory($variant)) {
            $variant->delete();
        }
    }

    private function variantHasHistory(ProductVariant $variant): bool
    {
        return $variant->movements()->exists()
            || $variant->stockLevels()->exists()
            || SaleItem::query()->where('product_variant_id', $variant->getKey())->exists();
    }
}
