<?php

namespace App\Services\Storefront;

use App\Exceptions\InsufficientStockException;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Services\Inventory\StockService;
use App\Services\Sales\PricingService;
use Illuminate\Support\Collection;

class CartService
{
    private const CART_KEY = 'storefront.cart';

    private const COUPON_KEY = 'storefront.coupon';

    private const GOVERNORATE_KEY = 'storefront.governorate';

    public function __construct(
        private PricingService $pricing,
        private StockService $stock,
    ) {}

    /**
     * @return array<int, int> variant id => quantity
     */
    public function raw(): array
    {
        $raw = session()->get(self::CART_KEY, []);

        if (! is_array($raw)) {
            return [];
        }

        $clean = [];

        foreach ($raw as $variantId => $quantity) {
            $variantId = (int) $variantId;
            $quantity = (int) $quantity;

            if ($variantId > 0 && $quantity > 0) {
                $clean[$variantId] = $quantity;
            }
        }

        return $clean;
    }

    public function add(ProductVariant $variant, int $quantity = 1): void
    {
        $quantity = max(1, $quantity);
        $raw = $this->raw();
        $newQuantity = ($raw[$variant->getKey()] ?? 0) + $quantity;
        $available = $this->stock->availableOnline($variant);

        if ($newQuantity > $available) {
            throw new InsufficientStockException($variant->getKey(), 0, $newQuantity, $available);
        }

        $raw[$variant->getKey()] = $newQuantity;
        session()->put(self::CART_KEY, $raw);
    }

    /**
     * @return array{quantity: int, clamped: bool}
     */
    public function update(ProductVariant $variant, int $quantity): array
    {
        $raw = $this->raw();

        if ($quantity <= 0) {
            unset($raw[$variant->getKey()]);
            session()->put(self::CART_KEY, $raw);

            return ['quantity' => 0, 'clamped' => false];
        }

        $available = $this->stock->availableOnline($variant);
        $clamped = $quantity > $available;
        $raw[$variant->getKey()] = min($quantity, $available);
        session()->put(self::CART_KEY, $raw);

        return ['quantity' => $raw[$variant->getKey()], 'clamped' => $clamped];
    }

    public function remove(ProductVariant $variant): void
    {
        $raw = $this->raw();
        unset($raw[$variant->getKey()]);
        session()->put(self::CART_KEY, $raw);
    }

    public function removeById(int $variantId): void
    {
        $raw = $this->raw();
        unset($raw[$variantId]);
        session()->put(self::CART_KEY, $raw);
    }

    public function clear(): void
    {
        session()->forget([self::CART_KEY, self::COUPON_KEY, self::GOVERNORATE_KEY]);
    }

    public function isEmpty(): bool
    {
        return $this->raw() === [];
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lines(): array
    {
        $raw = $this->raw();

        if ($raw === []) {
            return [];
        }

        $variants = ProductVariant::query()
            ->with(['product', 'color', 'size'])
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        $availability = $this->stock->availableOnlineMany(array_keys($raw));
        $lines = [];

        foreach ($raw as $variantId => $quantity) {
            /** @var ProductVariant|null $variant */
            $variant = $variants->get($variantId);

            if ($variant === null || ! $variant->is_active || $variant->product === null
                || ! $variant->product->is_active || ! $variant->product->is_online) {
                continue;
            }

            $available = (int) ($availability[$variantId] ?? 0);
            $taxRate = $this->pricing->taxRateFor($variant);

            $lines[] = [
                'variant' => $variant,
                'product' => $variant->product,
                'quantity' => $quantity,
                'available' => $available,
                'price' => $this->pricing->priceFor($variant),
                'tax_rate' => $taxRate !== null ? (float) $taxRate->rate : (float) ($variant->product->tax_rate ?? 0),
                'low_stock' => $available > 0 && $available <= (int) config('storefront.low_stock_threshold', 3),
                'unavailable' => $available < $quantity,
            ];
        }

        return $lines;
    }

    /**
     * @return array<int, array{variant_id: int, quantity: int}>
     */
    public function toOrderLines(): array
    {
        return collect($this->lines())
            ->map(fn (array $line): array => [
                'variant_id' => (int) $line['variant']->getKey(),
                'quantity' => (int) $line['quantity'],
            ])
            ->all();
    }

    public function couponCode(): ?string
    {
        $code = session()->get(self::COUPON_KEY);

        return is_string($code) && $code !== '' ? $code : null;
    }

    public function coupon(): ?Coupon
    {
        $code = $this->couponCode();

        if ($code === null) {
            return null;
        }

        try {
            return $this->pricing->validateCoupon($code, $this->subtotal());
        } catch (\InvalidArgumentException) {
            session()->forget(self::COUPON_KEY);

            return null;
        }
    }

    public function applyCoupon(string $code): Coupon
    {
        $coupon = $this->pricing->validateCoupon($code, $this->subtotal());
        session()->put(self::COUPON_KEY, $coupon->code);

        return $coupon;
    }

    public function removeCoupon(): void
    {
        session()->forget(self::COUPON_KEY);
    }

    public function governorate(): ?string
    {
        $governorate = session()->get(self::GOVERNORATE_KEY);

        return is_string($governorate) && $governorate !== '' ? $governorate : null;
    }

    public function setGovernorate(?string $governorate): void
    {
        if ($governorate === null || $governorate === '') {
            session()->forget(self::GOVERNORATE_KEY);

            return;
        }

        session()->put(self::GOVERNORATE_KEY, $governorate);
    }

    public function subtotal(): float
    {
        return round(collect($this->lines())->sum(
            fn (array $line): float => (float) $line['price'] * (int) $line['quantity'],
        ), 2);
    }

    /**
     * @return array{subtotal: float, discount_total: float, tax_total: float, shipping_fee: float, total: float, coupon_discount: float, items: array<int, array<string, mixed>>, lines: array<int, array<string, mixed>>, coupon: ?Coupon, free_shipping_remaining: ?float}
     */
    public function totals(?string $governorate = null): array
    {
        $lines = $this->lines();
        $governorate = $governorate ?? $this->governorate();
        $coupon = $this->coupon();

        $quoteLines = collect($lines)
            ->map(fn (array $line): array => [
                'variant' => $line['variant'],
                'quantity' => (int) $line['quantity'],
            ])
            ->all();

        $shipping = $this->shippingFeeFor($governorate, $this->subtotalAfterDiscount($coupon));
        $quote = $this->pricing->quote($quoteLines, $coupon, $shipping);

        $threshold = $this->freeShippingThreshold();
        $net = max(0, $quote['subtotal'] - $quote['discount_total']);

        return [
            ...$quote,
            'lines' => $lines,
            'coupon' => $coupon,
            'free_shipping_remaining' => $threshold !== null && $net < $threshold
                ? round($threshold - $net, 2)
                : null,
        ];
    }

    public function shippingFeeFor(?string $governorate, float $net): float
    {
        if ($governorate === null || $governorate === '') {
            return 0.0;
        }

        $zone = ShippingZone::query()->forGovernorate($governorate)->orderBy('fee')->first();

        if ($zone === null) {
            return 0.0;
        }

        if ($zone->free_shipping_over !== null && $net >= (float) $zone->free_shipping_over) {
            return 0.0;
        }

        return (float) $zone->fee;
    }

    public function freeShippingThreshold(): ?float
    {
        $threshold = ShippingZone::query()
            ->where('is_active', true)
            ->whereNotNull('free_shipping_over')
            ->min('free_shipping_over');

        return $threshold !== null ? (float) $threshold : null;
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    public function variants(): Collection
    {
        return collect($this->lines())->pluck('variant');
    }

    private function subtotalAfterDiscount(?Coupon $coupon): float
    {
        $subtotal = $this->subtotal();

        if ($coupon === null) {
            return $subtotal;
        }

        return max(0, $subtotal - $this->pricing->couponDiscountFor($coupon, $subtotal));
    }
}
