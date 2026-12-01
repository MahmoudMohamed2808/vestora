<?php

namespace App\Services\Sales;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\SaleChannel;
use App\Enums\SalePaymentStatus;
use App\Enums\SaleStatus;
use App\Enums\ShipmentStatus;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\PaymentMethod;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\ShippingZone;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Core\DocumentNumberService;
use App\Services\Inventory\StockService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private StockService $stock,
        private PricingService $pricing,
        private DocumentNumberService $numbers,
    ) {}

    /**
     * Cart to pending order. No stock effect yet (reservation happens at confirm).
     *
     * @param  array<int, array{variant_id: int, quantity: int}>  $cart
     */
    public function place(Customer $customer, array $cart, CustomerAddress $address, PaymentMethod $method, ?string $couponCode = null): Sale
    {
        $lines = $this->normaliseCart($cart);

        if ($lines === []) {
            throw new InvalidArgumentException(__('storefront.cart.empty'));
        }

        return DB::transaction(function () use ($customer, $lines, $address, $method, $couponCode): Sale {
            $variants = ProductVariant::query()
                ->with(['product.taxRate', 'product'])
                ->whereIn('id', array_keys($lines))
                ->get()
                ->keyBy('id');

            foreach ($lines as $variantId => $quantity) {
                $variant = $variants->get($variantId);

                if ($variant === null || ! $variant->is_active || $variant->product === null
                    || ! $variant->product->is_active || ! $variant->product->is_online) {
                    throw new InvalidArgumentException(
                        __('storefront.cart.unavailable_item', ['name' => $variant?->product?->name ?? '#'.$variantId]),
                    );
                }
            }

            $warehouse = $this->fulfilmentWarehouseFor($lines);
            $availability = $this->stock->availableMany(array_keys($lines), $warehouse);

            foreach ($lines as $variantId => $quantity) {
                $available = (int) ($availability[$variantId] ?? 0);

                if ($available < $quantity) {
                    throw new InsufficientStockException($variantId, $warehouse->getKey(), $quantity, $available);
                }
            }

            $sale = Sale::query()->create([
                'number' => $this->numbers->next('sale', $warehouse->branch_id),
                'channel' => SaleChannel::Online,
                'status' => SaleStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
                'branch_id' => $warehouse->branch_id,
                'warehouse_id' => $warehouse->getKey(),
                'customer_id' => $customer->getKey(),
                'user_id' => $customer->user_id,
                'subtotal' => 0,
                'discount_total' => 0,
                'tax_total' => 0,
                'shipping_fee' => 0,
                'total' => 0,
                'paid_total' => 0,
            ]);

            foreach ($lines as $variantId => $quantity) {
                /** @var ProductVariant $variant */
                $variant = $variants->get($variantId);
                $taxRate = $this->pricing->taxRateFor($variant);
                $rateValue = $taxRate !== null
                    ? (float) $taxRate->rate
                    : (float) ($variant->product?->tax_rate ?? 0);
                $price = $this->pricing->priceFor($variant);
                $net = round($price * $quantity, 2);
                $tax = round($net * ($rateValue / 100), 2);

                $sale->items()->create([
                    'product_variant_id' => $variant->getKey(),
                    'quantity' => $quantity,
                    'returned_quantity' => 0,
                    'unit_price' => $price,
                    'unit_cost' => (float) $variant->average_cost,
                    'discount_amount' => 0,
                    'tax_rate_id' => $taxRate?->getKey(),
                    'tax_rate' => $rateValue,
                    'tax_amount' => $tax,
                    'line_total' => $net + $tax,
                ]);
            }

            $sale->load('items');
            $this->pricing->calculateTotals($sale);

            $zone = $this->shippingZoneFor($address->governorate);
            $sale->shipping_fee = $this->shippingFeeFor(
                $zone,
                (float) $sale->subtotal - (float) $sale->discount_total,
            );
            $sale->save();

            if ($couponCode !== null && trim($couponCode) !== '') {
                $this->pricing->applyCoupon($sale, $couponCode);
            }

            $sale->shipment()->create([
                'shipping_zone_id' => $zone?->getKey(),
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'governorate' => $address->governorate,
                'city' => $address->city,
                'address_line' => $address->address_line,
                'courier' => null,
                'tracking_number' => null,
                'fee' => $sale->shipping_fee,
                'cod_amount' => $method->type === PaymentMethodType::Cod ? (float) $sale->total : 0,
                'status' => ShipmentStatus::Pending,
            ]);

            return $sale->fresh(['items', 'shipment', 'coupon']);
        });
    }

    /**
     * After payment confirmation (online) or order acceptance (COD).
     */
    public function confirm(Sale $order, ?User $by = null): Sale
    {
        return DB::transaction(function () use ($order, $by): Sale {
            /** @var Sale $order */
            $order = Sale::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($order->status === SaleStatus::Confirmed) {
                return $order;
            }

            if ($order->status !== SaleStatus::Pending) {
                throw InvalidStatusTransitionException::for($order, $order->status, SaleStatus::Confirmed);
            }

            $warehouse = $order->warehouse ?? $this->fulfilmentWarehouseFor([]);
            $order->loadMissing('items');

            $availability = $this->stock->availableMany(
                $order->items->pluck('product_variant_id')->all(),
                $warehouse,
            );

            foreach ($order->items as $item) {
                $available = (int) ($availability[$item->product_variant_id] ?? 0);

                if ($available < (int) $item->quantity) {
                    throw new InsufficientStockException(
                        (int) $item->product_variant_id,
                        $warehouse->getKey(),
                        (int) $item->quantity,
                        $available,
                    );
                }
            }

            $expiresAt = now()->addMinutes((int) config('erp.reservation_ttl_minutes.cod', 1440));

            foreach ($order->items as $item) {
                $this->stock->reserve($item, $warehouse, (int) $item->quantity, $expiresAt);
            }

            $order->status = SaleStatus::Confirmed;
            $order->confirmed_at = now();

            if ($by !== null) {
                $order->user_id = $by->getKey();
            }

            $order->save();

            if ($order->coupon_id !== null) {
                Coupon::query()->whereKey($order->coupon_id)->increment('used_count');
            }

            return $order->fresh(['items', 'shipment']);
        });
    }

    public function ship(Sale $order, User $by, ?string $courier = null, ?string $tracking = null): Sale
    {
        return DB::transaction(function () use ($order, $courier, $tracking): Sale {
            /** @var Sale $order */
            $order = Sale::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($order->status === SaleStatus::Shipped) {
                return $order;
            }

            if ($order->status !== SaleStatus::Confirmed) {
                throw InvalidStatusTransitionException::for($order, $order->status, SaleStatus::Shipped);
            }

            $order->loadMissing(['items.reservations', 'shipment']);

            foreach ($order->items as $item) {
                foreach ($item->reservations->where('status', ReservationStatus::Active) as $reservation) {
                    $this->stock->fulfillReservation($reservation);
                }
            }

            $order->shipment?->update([
                'status' => ShipmentStatus::Shipped,
                'shipped_at' => now(),
                'courier' => $courier ?? $order->shipment->courier,
                'tracking_number' => $tracking ?? $order->shipment->tracking_number,
            ]);

            $order->status = SaleStatus::Shipped;
            $order->save();

            return $order->fresh(['items', 'shipment']);
        });
    }

    public function markDelivered(Sale $order, User $by): Sale
    {
        return DB::transaction(function () use ($order): Sale {
            /** @var Sale $order */
            $order = Sale::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($order->status === SaleStatus::Completed) {
                return $order;
            }

            if ($order->status !== SaleStatus::Shipped) {
                throw InvalidStatusTransitionException::for($order, $order->status, SaleStatus::Completed);
            }

            $order->shipment?->update([
                'status' => ShipmentStatus::Delivered,
                'delivered_at' => now(),
            ]);

            $order->status = SaleStatus::Completed;
            $order->completed_at = now();
            $order->payment_status = PaymentStatus::Paid;
            $order->paid_total = $order->total;
            $order->save();

            if ($order->payments()->count() === 0) {
                $cod = PaymentMethod::query()->where('type', PaymentMethodType::Cod)->first();

                if ($cod !== null) {
                    $order->payments()->create([
                        'payment_method_id' => $cod->getKey(),
                        'amount' => $order->total,
                        'status' => SalePaymentStatus::Completed,
                        'reference' => null,
                        'paid_at' => now(),
                    ]);
                }
            }

            return $order->fresh(['items', 'shipment', 'payments']);
        });
    }

    public function markDeliveryFailed(Sale $order, User $by, string $reason): Sale
    {
        return DB::transaction(function () use ($order, $by, $reason): Sale {
            /** @var Sale $order */
            $order = Sale::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $order->loadMissing(['items.reservations', 'shipment']);

            $order->shipment?->update(['status' => ShipmentStatus::Failed]);

            $active = $order->items->flatMap(
                fn ($item) => $item->reservations->where('status', ReservationStatus::Active),
            );

            if ($active->isNotEmpty()) {
                foreach ($active as $reservation) {
                    $this->stock->release($reservation);
                }
            } else {
                $warehouse = $order->warehouse;

                if ($warehouse !== null) {
                    foreach ($order->items as $item) {
                        $this->stock->increase(
                            $item->variant,
                            $warehouse,
                            (int) $item->quantity,
                            StockMovementType::SaleReturn,
                            $order,
                            (float) $item->unit_cost,
                            __('storefront.account.delivery_failed_reason', ['reason' => $reason]),
                        );
                    }
                }
            }

            $order->status = SaleStatus::Cancelled;
            $order->cancelled_at = now();
            $order->cancelled_by = $by->getKey();
            $order->cancel_reason = $reason;
            $order->save();

            return $order->fresh(['items', 'shipment']);
        });
    }

    public function cancel(Sale $order, User $by, string $reason): Sale
    {
        return DB::transaction(function () use ($order, $by, $reason): Sale {
            /** @var Sale $order */
            $order = Sale::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($order->status === SaleStatus::Cancelled) {
                return $order;
            }

            if (! $order->status->canTransitionTo(SaleStatus::Cancelled)) {
                throw InvalidStatusTransitionException::for($order, $order->status, SaleStatus::Cancelled);
            }

            $order->loadMissing('items.reservations');

            foreach ($order->items as $item) {
                foreach ($item->reservations->where('status', ReservationStatus::Active) as $reservation) {
                    $this->stock->release($reservation);
                }
            }

            $order->status = SaleStatus::Cancelled;
            $order->cancelled_at = now();
            $order->cancelled_by = $by->getKey();
            $order->cancel_reason = $reason;
            $order->save();

            return $order->fresh(['items', 'shipment']);
        });
    }

    public function extendReservation(Sale $order, \DateTimeInterface $until): Sale
    {
        $order->loadMissing('items.reservations');

        foreach ($order->items as $item) {
            foreach ($item->reservations->where('status', ReservationStatus::Active) as $reservation) {
                $reservation->expires_at = $until;
                $reservation->save();
            }
        }

        return $order;
    }

    /**
     * @param  array<int, array{variant_id: int|string, quantity: int|string}>  $cart
     * @return array<int, int>
     */
    private function normaliseCart(array $cart): array
    {
        $lines = [];

        foreach ($cart as $line) {
            $variantId = (int) ($line['variant_id'] ?? $line['id'] ?? 0);
            $quantity = (int) ($line['quantity'] ?? $line['qty'] ?? 0);

            if ($variantId <= 0 || $quantity <= 0) {
                continue;
            }

            $lines[$variantId] = ($lines[$variantId] ?? 0) + $quantity;
        }

        return $lines;
    }

    /**
     * @param  array<int, int>  $lines
     */
    private function fulfilmentWarehouseFor(array $lines): Warehouse
    {
        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->where('is_sellable', true)
            ->whereHas('branch', fn ($query) => $query->where('is_active', true)->where('is_online_fulfillment', true))
            ->orderBy('id')
            ->get();

        if ($warehouses->isEmpty()) {
            $warehouses = Warehouse::query()
                ->where('is_active', true)
                ->where('is_sellable', true)
                ->orderBy('id')
                ->get();
        }

        if ($warehouses->isEmpty()) {
            throw new InvalidArgumentException(__('storefront.checkout.no_warehouse'));
        }

        if ($lines === []) {
            return $warehouses->first();
        }

        foreach ($warehouses as $warehouse) {
            $availability = $this->stock->availableMany(array_keys($lines), $warehouse);

            $canFulfil = true;

            foreach ($lines as $variantId => $quantity) {
                if ((int) ($availability[$variantId] ?? 0) < $quantity) {
                    $canFulfil = false;
                    break;
                }
            }

            if ($canFulfil) {
                return $warehouse;
            }
        }

        return $warehouses->first();
    }

    private function shippingZoneFor(?string $governorate): ?ShippingZone
    {
        if ($governorate === null || $governorate === '') {
            return null;
        }

        return ShippingZone::query()->forGovernorate($governorate)->orderBy('fee')->first();
    }

    private function shippingFeeFor(?ShippingZone $zone, float $net): float
    {
        if ($zone === null) {
            return 0.0;
        }

        if ($zone->free_shipping_over !== null && $net >= (float) $zone->free_shipping_over) {
            return 0.0;
        }

        return (float) $zone->fee;
    }
}
