<?php

namespace App\Services\Sales;

use App\Enums\CouponType;
use App\Enums\SaleChannel;
use App\Exceptions\DiscountLimitExceededException;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PricingService
{
    /**
     * Variant price, else product default.
     */
    public function priceFor(ProductVariant $variant): float
    {
        $variant->loadMissing('product');

        if ($variant->price !== null) {
            return (float) $variant->price;
        }

        return (float) ($variant->product?->default_price ?? 0);
    }

    /**
     * Product tax_rate_id; null = zero-rated.
     */
    public function taxRateFor(ProductVariant $variant): ?TaxRate
    {
        $variant->loadMissing('product.taxRate');

        $taxRate = $variant->product?->taxRate;

        return $taxRate?->is_active ? $taxRate : null;
    }

    /**
     * Discount limit (percent) per role, taken from config('erp.discount_limits').
     */
    public function discountLimitFor(User $user): float
    {
        $limits = (array) config('erp.discount_limits', []);
        $limit = 0.0;

        foreach ($user->getRoleNames() as $role) {
            if (isset($limits[$role])) {
                $limit = max($limit, (float) $limits[$role]);
            }
        }

        return $limit;
    }

    /**
     * Apply a manual line discount. If it exceeds the user's limit, an approver is required
     * (stored in sale_items.discount_approved_by), otherwise DiscountLimitExceededException.
     */
    public function applyLineDiscount(SaleItem $item, float $amount, User $by, ?User $approver = null): SaleItem
    {
        $item->loadMissing('sale');

        $gross = round((float) $item->unit_price * (int) $item->quantity, 2);
        $amount = round(max(0, min($amount, $gross)), 2);
        $percent = $gross > 0 ? ($amount / $gross) * 100 : 0.0;
        $limit = $this->discountLimitFor($by);

        if ($percent > $limit) {
            if ($approver === null) {
                throw new DiscountLimitExceededException(
                    __('storefront.discount_limit_exceeded', ['limit' => $limit]),
                );
            }

            if ($percent > $this->discountLimitFor($approver)) {
                throw new DiscountLimitExceededException(
                    __('storefront.discount_limit_exceeded', ['limit' => $limit]),
                );
            }

            $item->discount_approved_by = $approver->getKey();
        }

        $item->discount_amount = $amount;
        $this->refreshItemTotals($item);
        $item->save();

        if ($item->sale !== null) {
            $this->calculateTotals($item->sale);
        }

        return $item;
    }

    /**
     * Validate a coupon for the given subtotal and sales channel.
     *
     * @throws InvalidArgumentException with a customer-facing message
     */
    public function validateCoupon(string $code, float $subtotal, SaleChannel|string|null $channel = SaleChannel::Online): Coupon
    {
        $coupon = Coupon::query()->where('code', strtoupper(trim($code)))->first();

        if ($coupon === null) {
            throw new InvalidArgumentException(__('storefront.coupon.invalid'));
        }

        if (! $coupon->is_active) {
            throw new InvalidArgumentException(__('storefront.coupon.inactive'));
        }

        if (($coupon->starts_at !== null && $coupon->starts_at->isFuture())
            || ($coupon->ends_at !== null && $coupon->ends_at->isPast())) {
            throw new InvalidArgumentException(__('storefront.coupon.expired'));
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            throw new InvalidArgumentException(__('storefront.coupon.exhausted'));
        }

        $channelValue = $channel instanceof SaleChannel ? $channel->value : (string) ($channel ?? SaleChannel::Online->value);

        if ($channelValue === SaleChannel::Online->value && ! $coupon->applies_online) {
            throw new InvalidArgumentException(__('storefront.coupon.not_online'));
        }

        if ($channelValue === SaleChannel::Pos->value && ! $coupon->applies_to_pos) {
            throw new InvalidArgumentException(__('storefront.coupon.not_pos'));
        }

        if ($coupon->min_order_total !== null && $subtotal < (float) $coupon->min_order_total) {
            throw new InvalidArgumentException(
                __('storefront.coupon.min_order', ['amount' => number_format((float) $coupon->min_order_total, 2)]),
            );
        }

        return $coupon;
    }

    /**
     * Apply a coupon to a sale. used_count is only incremented when the order is confirmed.
     */
    public function applyCoupon(Sale $sale, string $code): Sale
    {
        $sale->loadMissing('items');

        $subtotal = $sale->items->sum(fn (SaleItem $item): float => (float) $item->unit_price * (int) $item->quantity);
        $coupon = $this->validateCoupon($code, (float) $subtotal, $sale->channel);

        $sale->coupon_id = $coupon->getKey();
        $sale->save();

        return $this->calculateTotals($sale);
    }

    public function removeCoupon(Sale $sale): Sale
    {
        $sale->coupon_id = null;
        $sale->save();

        return $this->calculateTotals($sale);
    }

    /**
     * Recalculate subtotal, discounts, tax snapshots, shipping and total.
     */
    public function calculateTotals(Sale $sale): Sale
    {
        $sale->loadMissing(['items', 'coupon']);

        $subtotal = 0.0;
        $lineDiscountTotal = 0.0;
        $taxTotal = 0.0;

        foreach ($sale->items as $item) {
            $gross = round((float) $item->unit_price * (int) $item->quantity, 2);
            $discount = min((float) $item->discount_amount, $gross);

            $item->discount_amount = $discount;
            $this->refreshItemTotals($item);

            if ($item->isDirty()) {
                $item->save();
            }

            $subtotal += $gross;
            $lineDiscountTotal += $discount;
            $taxTotal += (float) $item->tax_amount;
        }

        $couponDiscount = 0.0;

        if ($sale->coupon !== null) {
            $couponDiscount = $this->couponDiscountFor($sale->coupon, max(0, $subtotal - $lineDiscountTotal));
        }

        $discountTotal = round($lineDiscountTotal + $couponDiscount, 2);
        $shipping = (float) $sale->shipping_fee;

        $sale->subtotal = round($subtotal, 2);
        $sale->discount_total = $discountTotal;
        $sale->tax_total = round($taxTotal, 2);
        $sale->total = max(0, round($sale->subtotal - $discountTotal + $sale->tax_total + $shipping, 2));
        $sale->save();

        return $sale;
    }

    /**
     * Quote a set of cart lines without persisting a sale.
     *
     * @param  array<int, array{variant: ProductVariant, quantity: int, discount?: float}>  $lines
     * @return array{subtotal: float, discount_total: float, tax_total: float, shipping_fee: float, total: float, coupon_discount: float, items: array<int, array<string, mixed>>}
     */
    public function quote(array $lines, ?Coupon $coupon = null, float $shippingFee = 0.0): array
    {
        $subtotal = 0.0;
        $lineDiscountTotal = 0.0;
        $taxTotal = 0.0;
        $quoted = [];

        foreach ($lines as $line) {
            $variant = $line['variant'];
            $quantity = max(0, (int) $line['quantity']);
            $price = $this->priceFor($variant);
            $gross = round($price * $quantity, 2);
            $discount = min((float) ($line['discount'] ?? 0), $gross);
            $net = max(0, $gross - $discount);
            $rate = $this->taxRateFor($variant);
            $rateValue = $rate !== null ? (float) $rate->rate : (float) ($variant->product?->tax_rate ?? 0);
            $tax = round($net * ($rateValue / 100), 2);

            $subtotal += $gross;
            $lineDiscountTotal += $discount;
            $taxTotal += $tax;

            $quoted[] = [
                'variant' => $variant,
                'quantity' => $quantity,
                'unit_price' => $price,
                'discount_amount' => $discount,
                'tax_rate' => $rateValue,
                'tax_amount' => $tax,
                'line_total' => $net + $tax,
            ];
        }

        $couponDiscount = $coupon !== null
            ? $this->couponDiscountFor($coupon, max(0, $subtotal - $lineDiscountTotal))
            : 0.0;

        $discountTotal = round($lineDiscountTotal + $couponDiscount, 2);

        return [
            'subtotal' => round($subtotal, 2),
            'discount_total' => $discountTotal,
            'tax_total' => round($taxTotal, 2),
            'shipping_fee' => round($shippingFee, 2),
            'total' => max(0, round($subtotal - $discountTotal + $taxTotal + $shippingFee, 2)),
            'coupon_discount' => round($couponDiscount, 2),
            'items' => $quoted,
        ];
    }

    public function couponDiscountFor(Coupon $coupon, float $net): float
    {
        if ($net <= 0) {
            return 0.0;
        }

        $discount = $coupon->type === CouponType::Percent
            ? $net * ((float) $coupon->value / 100)
            : (float) $coupon->value;

        if ($coupon->max_discount !== null) {
            $discount = min($discount, (float) $coupon->max_discount);
        }

        return round(min($discount, $net), 2);
    }

    private function refreshItemTotals(SaleItem $item): void
    {
        $gross = round((float) $item->unit_price * (int) $item->quantity, 2);
        $net = max(0, $gross - (float) $item->discount_amount);
        $rate = (float) $item->tax_rate;

        if ($rate === 0.0 && $item->relationLoaded('taxRate') && $item->taxRate !== null) {
            $rate = (float) $item->taxRate->rate;
        }

        $item->tax_amount = round($net * ($rate / 100), 2);
        $item->line_total = round($net + (float) $item->tax_amount, 2);
    }
}
