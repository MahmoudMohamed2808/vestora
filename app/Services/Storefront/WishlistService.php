<?php

namespace App\Services\Storefront;

use App\Models\Customer;
use App\Models\ProductVariant;
use App\Models\WishlistItem;
use Illuminate\Support\Collection;

class WishlistService
{
    public function add(Customer $customer, ProductVariant $variant): WishlistItem
    {
        return WishlistItem::query()->firstOrCreate([
            'customer_id' => $customer->getKey(),
            'product_variant_id' => $variant->getKey(),
        ]);
    }

    public function remove(Customer $customer, ProductVariant $variant): void
    {
        WishlistItem::query()
            ->where('customer_id', $customer->getKey())
            ->where('product_variant_id', $variant->getKey())
            ->delete();
    }

    /**
     * True = added.
     */
    public function toggle(Customer $customer, ProductVariant $variant): bool
    {
        $existing = WishlistItem::query()
            ->where('customer_id', $customer->getKey())
            ->where('product_variant_id', $variant->getKey())
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        $this->add($customer, $variant);

        return true;
    }

    /**
     * Eager-loads variant.product.
     *
     * @return Collection<int, WishlistItem>
     */
    public function items(Customer $customer): Collection
    {
        return WishlistItem::query()
            ->where('customer_id', $customer->getKey())
            ->with(['variant.product', 'variant.color', 'variant.size'])
            ->latest('id')
            ->get();
    }
}
