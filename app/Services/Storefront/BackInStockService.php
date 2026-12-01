<?php

namespace App\Services\Storefront;

use App\Models\BackInStockRequest;
use App\Models\Customer;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class BackInStockService
{
    /**
     * Requires at least one of email or phone, otherwise InvalidArgumentException.
     */
    public function request(ProductVariant $variant, ?Customer $customer = null, ?string $email = null, ?string $phone = null): BackInStockRequest
    {
        $email = $email !== null ? mb_strtolower(trim($email)) : null;
        $phone = $phone !== null ? trim($phone) : null;

        if (($email === null || $email === '') && ($phone === null || $phone === '')) {
            throw new InvalidArgumentException(__('storefront.product.notify_contact_required'));
        }

        return BackInStockRequest::query()->create([
            'product_variant_id' => $variant->getKey(),
            'customer_id' => $customer?->getKey(),
            'email' => $email ?: $customer?->email,
            'phone' => $phone ?: $customer?->phone,
            'notified_at' => null,
        ]);
    }

    /**
     * @return Collection<int, BackInStockRequest>
     */
    public function pending(ProductVariant $variant): Collection
    {
        return BackInStockRequest::query()
            ->where('product_variant_id', $variant->getKey())
            ->pending()
            ->get();
    }

    public function markNotified(BackInStockRequest $request): BackInStockRequest
    {
        $request->notified_at = now();
        $request->save();

        return $request;
    }

    /**
     * Called by ReceivingService after a receipt (and by any other stock-in flow).
     * Returns the number notified.
     */
    public function notifyFor(ProductVariant $variant): int
    {
        return BackInStockRequest::query()
            ->where('product_variant_id', $variant->getKey())
            ->pending()
            ->update(['notified_at' => now()]);
    }
}
