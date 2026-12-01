<?php

namespace Database\Factories;

use App\Models\GoodsReceiptItem;
use App\Models\ProductVariant;
use App\Models\PurchaseOrderItem;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierInvoiceItem>
 */
class SupplierInvoiceItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 50);
        $unitCost = fake()->randomFloat(4, 20, 500);
        $discount = fake()->randomFloat(2, 0, 50);

        return [
            'supplier_invoice_id' => SupplierInvoice::factory(),
            'goods_receipt_item_id' => null,
            'purchase_order_item_id' => null,
            'product_variant_id' => ProductVariant::factory(),
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'discount' => $discount,
            'tax_rate' => 14,
            'tax_rate_id' => null,
            'line_total' => round(($quantity * $unitCost) - $discount, 2),
            'variance_note' => null,
        ];
    }

    public function forReceiptItem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'goods_receipt_item_id' => GoodsReceiptItem::factory(),
        ]);
    }

    public function forOrderItem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_order_item_id' => PurchaseOrderItem::factory(),
        ]);
    }
}
