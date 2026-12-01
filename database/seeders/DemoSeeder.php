<?php

namespace Database\Seeders;

use App\Enums\OpenClosed;
use App\Enums\PaymentStatus;
use App\Enums\SaleChannel;
use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\ProductVariant;
use App\Models\Register;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Seed demo branches, catalog, opening stock and a few completed sales.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            PaymentMethodSeeder::class,
            SizeGroupSeeder::class,
            SizeSeeder::class,
            ColorSeeder::class,
            CategorySeeder::class,
            DocumentSequenceSeeder::class,
            AddonSeeder::class,
            WarehouseSeeder::class,
            BranchSeeder::class,
            RegisterSeeder::class,
            BrandSeeder::class,
            SupplierSeeder::class,
            ProductSeeder::class,
            ProductVariantSeeder::class,
            ProductBarcodeSeeder::class,
        ]);

        $mainWarehouse = Warehouse::query()->where('code', 'WH-MAIN')->firstOrFail();
        $branches = Branch::query()->orderBy('id')->get();
        $firstBranch = $branches->firstOrFail();
        $branchWarehouse = Warehouse::query()->where('code', 'WH-'.$firstBranch->code)->firstOrFail();
        $register = Register::query()->where('branch_id', $firstBranch->id)->firstOrFail();

        $admin = $this->demoUser('admin@vestora.test', 'Demo Admin', null, $mainWarehouse->id);
        $cashier = $this->demoUser('cashier@vestora.test', 'Demo Cashier', $firstBranch->id, $branchWarehouse->id);
        $manager = $this->demoUser('manager@vestora.test', 'Demo Manager', $firstBranch->id, $branchWarehouse->id);

        $admin->syncRoles(['super-admin']);
        $cashier->syncRoles(['cashier']);
        $manager->syncRoles(['branch-manager']);

        Customer::factory()->count(5)->create();

        $this->seedOpeningStock($admin, $mainWarehouse, $branchWarehouse);
        $this->seedCompletedSales($firstBranch, $branchWarehouse, $register, $cashier);
    }

    /**
     * Create (or reuse) a demo user.
     */
    protected function demoUser(string $email, string $name, ?int $branchId, ?int $warehouseId): User
    {
        return User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => 'password',
                'email_verified_at' => now(),
                'branch_id' => $branchId,
                'default_warehouse_id' => $warehouseId,
                'is_active' => true,
            ],
        );
    }

    /**
     * Seed opening balances in every sellable warehouse.
     */
    protected function seedOpeningStock(User $user, Warehouse ...$warehouses): void
    {
        $variants = ProductVariant::query()->orderBy('id')->get();

        foreach ($variants as $variant) {
            foreach ($warehouses as $warehouse) {
                $quantity = fake()->numberBetween(10, 60);

                $level = StockLevel::query()->firstOrCreate(
                    [
                        'product_variant_id' => $variant->id,
                        'warehouse_id' => $warehouse->id,
                    ],
                    [
                        'on_hand' => $quantity,
                        'reserved' => 0,
                        'damaged' => 0,
                        'last_counted_at' => now(),
                    ],
                );

                if (! $level->wasRecentlyCreated) {
                    continue;
                }

                StockMovement::query()->create([
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $warehouse->id,
                    'type' => StockMovementType::OpeningBalance,
                    'quantity' => $quantity,
                    'balance_after' => $quantity,
                    'unit_cost' => $variant->average_cost,
                    'reference_type' => null,
                    'reference_id' => null,
                    'user_id' => $user->id,
                    'note' => 'Opening balance',
                    'occurred_at' => now(),
                ]);
            }
        }
    }

    /**
     * Seed a few completed POS sales with items, payments and ledger rows.
     */
    protected function seedCompletedSales(Branch $branch, Warehouse $warehouse, Register $register, User $cashier): void
    {
        $cash = PaymentMethod::query()->where('code', 'cash')->firstOrFail();

        $shift = CashierShift::query()->firstOrCreate(
            [
                'register_id' => $register->id,
                'user_id' => $cashier->id,
                'status' => OpenClosed::Closed->value,
            ],
            [
                'opening_cash' => 500,
                'expected_cash' => 0,
                'counted_cash' => 0,
                'difference' => 0,
                'opened_at' => now()->subHours(8),
                'closed_at' => now(),
            ],
        );

        for ($n = 1; $n <= 3; $n++) {
            $number = 'SALE-DEMO-'.str_pad((string) $n, 3, '0', STR_PAD_LEFT);

            if (Sale::query()->where('number', $number)->exists()) {
                continue;
            }

            $variants = ProductVariant::query()
                ->with(['product:id,default_price'])
                ->inRandomOrder()
                ->limit(3)
                ->get();

            $subtotal = 0.0;
            $taxTotal = 0.0;
            $lines = [];

            foreach ($variants as $variant) {
                $quantity = random_int(1, 3);
                $unitPrice = (float) ($variant->price ?? $variant->product->default_price);
                $net = $quantity * $unitPrice;
                $tax = round($net * 0.14, 2);

                $lines[] = [
                    'variant' => $variant,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'tax_amount' => $tax,
                    'line_total' => round($net + $tax, 2),
                ];

                $subtotal += $net;
                $taxTotal += $tax;
            }

            $total = round($subtotal + $taxTotal, 2);

            $sale = Sale::factory()->completed()->create([
                'number' => $number,
                'channel' => SaleChannel::Pos,
                'payment_status' => PaymentStatus::Paid,
                'branch_id' => $branch->id,
                'warehouse_id' => $warehouse->id,
                'register_id' => $register->id,
                'cashier_shift_id' => $shift->id,
                'user_id' => $cashier->id,
                'subtotal' => round($subtotal, 2),
                'discount_total' => 0,
                'tax_total' => round($taxTotal, 2),
                'shipping_fee' => 0,
                'total' => $total,
                'paid_total' => $total,
            ]);

            foreach ($lines as $line) {
                $variant = $line['variant'];

                SaleItem::query()->create([
                    'sale_id' => $sale->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $line['quantity'],
                    'returned_quantity' => 0,
                    'unit_price' => $line['unit_price'],
                    'unit_cost' => $variant->average_cost,
                    'discount_amount' => 0,
                    'tax_rate' => 14,
                    'tax_amount' => $line['tax_amount'],
                    'line_total' => $line['line_total'],
                ]);

                SalePayment::query()->create([
                    'sale_id' => $sale->id,
                    'payment_method_id' => $cash->id,
                    'cashier_shift_id' => $shift->id,
                    'amount' => $line['line_total'],
                    'status' => 'completed',
                    'paid_at' => now(),
                ]);

                $level = StockLevel::query()
                    ->where('product_variant_id', $variant->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->first();

                if ($level === null) {
                    continue;
                }

                $level->decrement('on_hand', $line['quantity']);

                StockMovement::query()->create([
                    'product_variant_id' => $variant->id,
                    'warehouse_id' => $warehouse->id,
                    'type' => StockMovementType::Sale,
                    'quantity' => -$line['quantity'],
                    'balance_after' => (int) StockLevel::query()->whereKey($level->id)->value('on_hand'),
                    'unit_cost' => $variant->average_cost,
                    'reference_type' => 'sale',
                    'reference_id' => $sale->id,
                    'user_id' => $cashier->id,
                    'note' => 'Demo sale '.$number,
                    'occurred_at' => now(),
                ]);
            }
        }
    }
}
