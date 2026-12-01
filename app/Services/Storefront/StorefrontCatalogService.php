<?php

namespace App\Services\Storefront;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Services\Inventory\StockService;
use App\Services\Reporting\DateRange;
use App\Services\Reporting\ReportService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Tags\Tag;

class StorefrontCatalogService
{
    public function __construct(
        private StockService $stock,
        private ReportService $reports,
    ) {}

    /**
     * @return Collection<int, Product>
     */
    public function newArrivals(int $limit = 8): Collection
    {
        return Product::query()
            ->online()
            ->with($this->cardRelations())
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function bestSellers(int $limit = 8): Collection
    {
        $rows = $this->reports->bestSellers(new DateRange(now()->subDays(90), now()), null, $limit);
        $variantIds = $rows->pluck('product_variant_id')->map(fn ($id): int => (int) $id)->all();

        if ($variantIds === []) {
            return collect();
        }

        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('id', $variantIds)
            ->get()
            ->keyBy('id');

        return $rows
            ->map(fn (array $row) => $variants->get((int) $row['product_variant_id'])?->product)
            ->filter(fn (?Product $product): bool => $product !== null && $product->is_active && $product->is_online)
            ->unique('id')
            ->take($limit)
            ->values();
    }

    /**
     * @return Collection<int, Category>
     */
    public function menuCategories(): Collection
    {
        return Category::query()
            ->active()
            ->roots()
            ->with(['children' => fn ($query) => $query->active()->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return Collection<int, Category>
     */
    public function featuredCategories(int $limit = 6): Collection
    {
        return $this->menuCategories()->take($limit)->values();
    }

    /**
     * @return Collection<int, Tag>
     */
    public function collections(int $limit = 6): Collection
    {
        return Tag::query()
            ->where(function ($query): void {
                $query->where('type', 'collection')->orWhereNull('type');
            })
            ->orderBy('order_column')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listing(array $filters = [], ?Category $category = null, ?string $tag = null, int $perPage = 12): LengthAwarePaginator
    {
        $query = Product::query()
            ->online()
            ->with($this->cardRelations())
            ->when($category !== null, fn (Builder $query) => $query->whereIn('category_id', $this->categoryIds($category)))
            ->when($tag !== null && $tag !== '', fn (Builder $query) => $query->withAnyTags([$tag]));

        $this->applyFilters($query, $filters);
        $this->applySort($query, (string) ($filters['sort'] ?? 'newest'));

        return $query->paginate($perPage)->withQueryString();
    }

    public function product(string $slug): Product
    {
        return Product::query()
            ->online()
            ->where('slug', $slug)
            ->with([
                ...$this->cardRelations(),
                'variants.color',
                'variants.size',
                'taxRate',
                'sizeGroup',
            ])
            ->firstOrFail();
    }

    /**
     * @return Collection<int, Product>
     */
    public function related(Product $product, int $limit = 8): Collection
    {
        return Product::query()
            ->online()
            ->with($this->cardRelations())
            ->whereKeyNot($product->getKey())
            ->when($product->category_id !== null, fn (Builder $query) => $query->where('category_id', $product->category_id))
            ->inRandomOrder()
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function recentlyViewed(int $limit = 8): Collection
    {
        $ids = collect(session()->get('storefront.recently_viewed', []))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->take($limit)
            ->values()
            ->all();

        if ($ids === []) {
            return collect();
        }

        $products = Product::query()
            ->online()
            ->with($this->cardRelations())
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $products->get($id))
            ->filter()
            ->values();
    }

    public function pushRecentlyViewed(Product $product): void
    {
        $ids = collect(session()->get('storefront.recently_viewed', []))
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === $product->getKey())
            ->prepend($product->getKey())
            ->take((int) config('storefront.recently_viewed_limit', 8))
            ->values()
            ->all();

        session()->put('storefront.recently_viewed', $ids);
    }

    /**
     * One availability query for a whole page of products.
     *
     * @param  iterable<Product>  $products
     * @return array<int, int> variant id => available
     */
    public function availability(iterable $products): array
    {
        $variantIds = [];

        foreach ($products as $product) {
            foreach ($product->variants as $variant) {
                $variantIds[] = $variant->getKey();
            }
        }

        return $this->stock->availableOnlineMany(array_values(array_unique($variantIds)));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function suggestions(string $term, int $limit = 5): array
    {
        $term = trim($term);

        if (Str::length($term) < 2) {
            return [];
        }

        $products = Product::query()
            ->online()
            ->where(function (Builder $query) use ($term): void {
                $this->applySearch($query, $term);
            })
            ->limit($limit)
            ->get();

        return $products->map(fn (Product $product): array => [
            'type' => 'product',
            'label' => $product->name,
            'url' => route('storefront.product', $product->slug),
            'image' => $product->getFirstMediaUrl('cover', 'thumb') ?: $product->getFirstMediaUrl('cover'),
            'price' => (float) $product->default_price,
        ])->all();
    }

    /**
     * @return array{sizes: Collection<int, Size>, colors: Collection<int, Color>, brands: Collection<int, Brand>, price_range: array{min: float, max: float}}
     */
    public function filterOptions(): array
    {
        $priceRange = Product::query()->online()->selectRaw('MIN(default_price) as min_price, MAX(default_price) as max_price')->first();

        return [
            'sizes' => Size::query()->orderBy('sort_order')->get(),
            'colors' => Color::query()->orderBy('name')->get(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'price_range' => [
                'min' => (float) ($priceRange->min_price ?? 0),
                'max' => (float) ($priceRange->max_price ?? 0),
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function popularSearches(int $limit = 6): array
    {
        return Tag::query()
            ->orderByDesc('order_column')
            ->limit($limit)
            ->get()
            ->map(fn (Tag $tag): string => (string) $tag->name)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function categoryIds(Category $category): array
    {
        return [$category->getKey(), ...$category->children()->pluck('id')->all()];
    }

    /**
     * @return array<int, string>
     */
    private function cardRelations(): array
    {
        return [
            'category',
            'brand',
            'media',
            'variants' => fn ($query) => $query->where('is_active', true),
            'variants.color',
            'variants.size',
            'variants.media',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));

        if ($search !== '') {
            $this->applySearch($query, $search);
        }

        $sizes = array_filter((array) ($filters['sizes'] ?? []));
        $colors = array_filter((array) ($filters['colors'] ?? []));
        $brands = array_filter((array) ($filters['brands'] ?? []));

        if ($sizes !== []) {
            $query->whereHas('variants', fn (Builder $variant) => $variant->where('is_active', true)->whereIn('size_id', $sizes));
        }

        if ($colors !== []) {
            $query->whereHas('variants', fn (Builder $variant) => $variant->where('is_active', true)->whereIn('color_id', $colors));
        }

        if ($brands !== []) {
            $query->whereIn('brand_id', $brands);
        }

        if (! empty($filters['min_price'])) {
            $query->where('default_price', '>=', (float) $filters['min_price']);
        }

        if (! empty($filters['max_price'])) {
            $query->where('default_price', '<=', (float) $filters['max_price']);
        }

        if (! empty($filters['in_stock'])) {
            $query->whereHas('variants', function (Builder $variant): void {
                $variant->where('is_active', true)->whereHas('stockLevels', function (Builder $level): void {
                    $level->whereColumn('stock_levels.on_hand', '>', 'stock_levels.reserved')
                        ->whereHas('warehouse', function (Builder $warehouse): void {
                            $warehouse->where('is_sellable', true)
                                ->whereHas('branch', fn (Builder $branch) => $branch->where('is_online_fulfillment', true));
                        });
                });
            });
        }
    }

    private function applySearch(Builder $query, string $term): void
    {
        $like = '%'.trim($term).'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->where('name', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('variants', function (Builder $variant) use ($like): void {
                    $variant->where('sku', 'like', $like)
                        ->orWhereHas('barcodes', fn (Builder $barcode) => $barcode->where('barcode', 'like', $like));
                })
                ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like))
                ->orWhereHas('tags', fn (Builder $tag) => $tag->where('name', 'like', $like));
        });
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('default_price'),
            'price_desc' => $query->orderByDesc('default_price'),
            'best_selling' => $this->orderByBestSelling($query),
            default => $query->latest('id'),
        };
    }

    private function orderByBestSelling(Builder $query): void
    {
        $sales = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('product_variants', 'product_variants.id', '=', 'sale_items.product_variant_id')
            ->where('sales.status', 'completed')
            ->groupBy('product_variants.product_id')
            ->select('product_variants.product_id', DB::raw('SUM(sale_items.quantity) as sold_quantity'));

        $query->leftJoinSub($sales, 'sales_stats', 'sales_stats.product_id', '=', 'products.id')
            ->select('products.*')
            ->orderByDesc('sales_stats.sold_quantity')
            ->orderByDesc('products.id');
    }
}
