<?php

namespace App\Services\Reporting;

use App\Enums\SaleStatus;
use App\Models\Branch;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\Inventory\CostingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only. Never mutates data. Heavy queries should be cached or run through a materialised summary.
 */
class ReportService
{
    public function __construct(private CostingService $costing) {}

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function bestSellers(DateRange $range, ?Branch $branch = null, int $limit = 20): Collection
    {
        $rows = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('product_variants', 'product_variants.id', '=', 'sale_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('colors', 'colors.id', '=', 'product_variants.color_id')
            ->leftJoin('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween(DB::raw('COALESCE(sales.completed_at, sales.created_at)'), [$range->from, $range->to])
            ->when($branch !== null, fn ($query) => $query->where('sales.branch_id', $branch->getKey()))
            ->groupBy(
                'sale_items.product_variant_id',
                'product_variants.sku',
                'products.name',
                'products.code',
                'colors.name',
                'sizes.name',
            )
            ->orderByDesc(DB::raw('SUM(sale_items.quantity)'))
            ->limit($limit)
            ->get([
                'sale_items.product_variant_id',
                'product_variants.sku',
                'products.name as product',
                'products.code as model_code',
                'colors.name as color',
                'sizes.name as size',
                DB::raw('SUM(sale_items.quantity) as quantity'),
                DB::raw('SUM(sale_items.line_total) as revenue'),
                DB::raw('SUM(sale_items.line_total - (sale_items.unit_cost * sale_items.quantity)) as gross_profit'),
            ]);

        return $rows->map(fn (object $row): array => [
            'product_variant_id' => (int) $row->product_variant_id,
            'sku' => $row->sku,
            'product' => $row->product,
            'model_code' => $row->model_code,
            'color' => $row->color,
            'size' => $row->size,
            'quantity' => (int) $row->quantity,
            'revenue' => round((float) $row->revenue, 2),
            'gross_profit' => round((float) $row->gross_profit, 2),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function sizeColorDemand(DateRange $range, ?Category $category = null): Collection
    {
        $rows = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('product_variants', 'product_variants.id', '=', 'sale_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('colors', 'colors.id', '=', 'product_variants.color_id')
            ->leftJoin('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween(DB::raw('COALESCE(sales.completed_at, sales.created_at)'), [$range->from, $range->to])
            ->when($category !== null, fn ($query) => $query->where('products.category_id', $category->getKey()))
            ->groupBy('categories.name', 'sizes.name', 'colors.name')
            ->orderBy('categories.name')
            ->orderBy('sizes.sort_order')
            ->orderBy('colors.name')
            ->get([
                'categories.name as category',
                'sizes.name as size',
                'colors.name as color',
                DB::raw('SUM(sale_items.quantity) as quantity'),
            ]);

        return $rows->map(fn (object $row): array => [
            'category' => $row->category,
            'size' => $row->size,
            'color' => $row->color,
            'quantity' => (int) $row->quantity,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function slowMoving(int $days = 90, ?Branch $branch = null): Collection
    {
        $cutoff = Carbon::now()->subDays($days);

        $rows = DB::table('product_variants')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('colors', 'colors.id', '=', 'product_variants.color_id')
            ->leftJoin('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->join('stock_levels', 'stock_levels.product_variant_id', '=', 'product_variants.id')
            ->when($branch !== null, fn ($query) => $query->whereIn(
                'stock_levels.warehouse_id',
                Warehouse::query()->where('branch_id', $branch->getKey())->select('id'),
            ))
            ->whereNull('product_variants.deleted_at')
            ->whereNotExists(function ($query) use ($cutoff, $branch): void {
                $query->select(DB::raw(1))
                    ->from('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->whereColumn('sale_items.product_variant_id', 'product_variants.id')
                    ->where('sales.status', SaleStatus::Completed->value)
                    ->where(DB::raw('COALESCE(sales.completed_at, sales.created_at)'), '>=', $cutoff)
                    ->when($branch !== null, fn ($q) => $q->where('sales.branch_id', $branch->getKey()));
            })
            ->groupBy(
                'product_variants.id',
                'product_variants.sku',
                'product_variants.average_cost',
                'products.name',
                'colors.name',
                'sizes.name',
            )
            ->havingRaw('SUM(stock_levels.on_hand) > 0')
            ->orderByDesc(DB::raw('SUM(stock_levels.on_hand)'))
            ->get([
                'product_variants.id',
                'product_variants.sku',
                'product_variants.average_cost',
                'products.name as product',
                'colors.name as color',
                'sizes.name as size',
                DB::raw('SUM(stock_levels.on_hand) as on_hand'),
                DB::raw('MAX(stock_levels.last_counted_at) as last_counted_at'),
            ]);

        return $rows->map(fn (object $row): array => [
            'product_variant_id' => (int) $row->id,
            'sku' => $row->sku,
            'product' => $row->product,
            'color' => $row->color,
            'size' => $row->size,
            'on_hand' => (int) $row->on_hand,
            'average_cost' => round((float) $row->average_cost, 2),
            'stock_value' => round((float) $row->on_hand * (float) $row->average_cost, 2),
            'last_counted_at' => $row->last_counted_at,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function salesByBranch(DateRange $range): Collection
    {
        $sales = DB::table('sales')
            ->join('branches', 'branches.id', '=', 'sales.branch_id')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween(DB::raw('COALESCE(sales.completed_at, sales.created_at)'), [$range->from, $range->to])
            ->groupBy('branches.id', 'branches.name')
            ->get([
                'branches.id',
                'branches.name',
                DB::raw('COUNT(sales.id) as sales_count'),
                DB::raw('SUM(sales.total) as revenue'),
                DB::raw('SUM(sales.discount_total) as discounts'),
            ])
            ->keyBy('id');

        $returns = DB::table('sale_returns')
            ->whereIn('status', ['approved', 'completed'])
            ->whereBetween('created_at', [$range->from, $range->to])
            ->groupBy('branch_id')
            ->get([
                'branch_id',
                DB::raw('SUM(return_total) as returns'),
            ])
            ->keyBy('branch_id');

        return $sales->map(function (object $row) use ($returns): array {
            $returned = (float) ($returns[$row->id]->returns ?? 0);
            $revenue = (float) $row->revenue;

            return [
                'branch_id' => (int) $row->id,
                'branch' => $row->name,
                'sales_count' => (int) $row->sales_count,
                'revenue' => round($revenue, 2),
                'discounts' => round((float) $row->discounts, 2),
                'returns' => round($returned, 2),
                'net' => round($revenue - $returned, 2),
            ];
        })->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function salesByChannel(DateRange $range): Collection
    {
        $sales = DB::table('sales')
            ->where('status', SaleStatus::Completed->value)
            ->whereBetween(DB::raw('COALESCE(completed_at, created_at)'), [$range->from, $range->to])
            ->groupBy('channel')
            ->get([
                'channel',
                DB::raw('COUNT(id) as sales_count'),
                DB::raw('SUM(total) as revenue'),
                DB::raw('SUM(discount_total) as discounts'),
            ])
            ->keyBy('channel');

        $returns = DB::table('sale_returns')
            ->join('sales', 'sales.id', '=', 'sale_returns.sale_id')
            ->whereIn('sale_returns.status', ['approved', 'completed'])
            ->whereBetween('sale_returns.created_at', [$range->from, $range->to])
            ->groupBy('sales.channel')
            ->get([
                'sales.channel',
                DB::raw('SUM(sale_returns.return_total) as returns'),
            ])
            ->keyBy('channel');

        return $sales->map(function (object $row) use ($returns): array {
            $returned = (float) ($returns[$row->channel]->returns ?? 0);
            $revenue = (float) $row->revenue;

            return [
                'channel' => $row->channel,
                'sales_count' => (int) $row->sales_count,
                'revenue' => round($revenue, 2),
                'discounts' => round((float) $row->discounts, 2),
                'returns' => round($returned, 2),
                'net' => round($revenue - $returned, 2),
            ];
        })->values();
    }

    /**
     * sale_items.margin, net of returns.
     *
     * @return array<string, float|int>
     */
    public function grossProfit(DateRange $range, ?Branch $branch = null): array
    {
        $sales = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween(DB::raw('COALESCE(sales.completed_at, sales.created_at)'), [$range->from, $range->to])
            ->when($branch !== null, fn ($query) => $query->where('sales.branch_id', $branch->getKey()))
            ->first([
                DB::raw('COALESCE(SUM(sale_items.line_total), 0) as revenue'),
                DB::raw('COALESCE(SUM(sale_items.unit_cost * sale_items.quantity), 0) as cost'),
                DB::raw('COALESCE(SUM(sale_items.quantity), 0) as quantity'),
            ]);

        $returns = DB::table('sale_return_items')
            ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
            ->whereIn('sale_returns.status', ['approved', 'completed'])
            ->whereBetween('sale_returns.created_at', [$range->from, $range->to])
            ->when($branch !== null, fn ($query) => $query->where('sale_returns.branch_id', $branch->getKey()))
            ->first([
                DB::raw('COALESCE(SUM(sale_return_items.unit_price * sale_return_items.quantity), 0) as revenue'),
                DB::raw('COALESCE(SUM(sale_return_items.unit_cost * sale_return_items.quantity), 0) as cost'),
                DB::raw('COALESCE(SUM(sale_return_items.quantity), 0) as quantity'),
            ]);

        $revenue = (float) $sales->revenue - (float) $returns->revenue;
        $cost = (float) $sales->cost - (float) $returns->cost;
        $profit = $revenue - $cost;

        return [
            'revenue' => round($revenue, 2),
            'cost' => round($cost, 2),
            'returns' => round((float) $returns->revenue, 2),
            'gross_profit' => round($profit, 2),
            'margin' => $revenue > 0 ? round(($profit / $revenue) * 100, 2) : 0.0,
            'quantity' => (int) $sales->quantity - (int) $returns->quantity,
        ];
    }

    /**
     * Delegates to Costing::stockValue.
     *
     * @return array<string, mixed>
     */
    public function stockValuation(?Warehouse $warehouse = null): array
    {
        $rows = DB::table('stock_levels')
            ->join('product_variants', 'product_variants.id', '=', 'stock_levels.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('warehouses', 'warehouses.id', '=', 'stock_levels.warehouse_id')
            ->join('branches', 'branches.id', '=', 'warehouses.branch_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->when($warehouse !== null, fn ($query) => $query->where('stock_levels.warehouse_id', $warehouse->getKey()))
            ->groupBy('warehouses.id', 'warehouses.name', 'branches.name', 'categories.id', 'categories.name')
            ->orderBy('branches.name')
            ->orderBy('warehouses.name')
            ->orderBy('categories.name')
            ->get([
                'warehouses.id as warehouse_id',
                'warehouses.name as warehouse',
                'branches.name as branch',
                'categories.id as category_id',
                'categories.name as category',
                DB::raw('SUM(stock_levels.on_hand) as on_hand'),
                DB::raw('SUM(stock_levels.on_hand * product_variants.average_cost) as stock_value'),
            ]);

        $total = $warehouse !== null
            ? $this->costing->stockValue($warehouse)
            : $this->costing->stockValue();

        return [
            'total' => $total,
            'on_hand' => (int) $rows->sum('on_hand'),
            'rows' => $rows->map(fn (object $row): array => [
                'warehouse_id' => (int) $row->warehouse_id,
                'warehouse' => $row->warehouse,
                'branch' => $row->branch,
                'category_id' => (int) $row->category_id,
                'category' => $row->category,
                'on_hand' => (int) $row->on_hand,
                'stock_value' => round((float) $row->stock_value, 2),
            ])->values(),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function stockMovements(ProductVariant $variant, DateRange $range): Collection
    {
        return DB::table('stock_movements')
            ->join('warehouses', 'warehouses.id', '=', 'stock_movements.warehouse_id')
            ->leftJoin('users', 'users.id', '=', 'stock_movements.user_id')
            ->where('stock_movements.product_variant_id', $variant->getKey())
            ->whereBetween('stock_movements.occurred_at', [$range->from, $range->to])
            ->orderByDesc('stock_movements.occurred_at')
            ->get([
                'stock_movements.id',
                'stock_movements.type',
                'stock_movements.quantity',
                'stock_movements.balance_after',
                'stock_movements.unit_cost',
                'stock_movements.reference_type',
                'stock_movements.reference_id',
                'stock_movements.note',
                'stock_movements.occurred_at',
                'warehouses.name as warehouse',
                'users.name as user',
            ])
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'type' => $row->type,
                'warehouse' => $row->warehouse,
                'quantity' => (int) $row->quantity,
                'balance_after' => (int) $row->balance_after,
                'unit_cost' => $row->unit_cost !== null ? round((float) $row->unit_cost, 2) : null,
                'reference_type' => $row->reference_type,
                'reference_id' => $row->reference_id,
                'note' => $row->note,
                'occurred_at' => $row->occurred_at,
                'user' => $row->user,
            ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function lowStock(?Branch $branch = null): Collection
    {
        $rows = DB::table('product_variants')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('colors', 'colors.id', '=', 'product_variants.color_id')
            ->leftJoin('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->leftJoin('stock_levels', 'stock_levels.product_variant_id', '=', 'product_variants.id')
            ->when($branch !== null, fn ($query) => $query->where(function ($q) use ($branch): void {
                $q->whereNull('stock_levels.warehouse_id')
                    ->orWhereIn(
                        'stock_levels.warehouse_id',
                        Warehouse::query()->where('branch_id', $branch->getKey())->select('id'),
                    );
            }))
            ->whereNull('product_variants.deleted_at')
            ->where('product_variants.is_active', true)
            ->groupBy(
                'product_variants.id',
                'product_variants.sku',
                'product_variants.reorder_level',
                'products.name',
                'colors.name',
                'sizes.name',
            )
            ->havingRaw('COALESCE(SUM(stock_levels.on_hand), 0) <= product_variants.reorder_level')
            ->orderBy('products.name')
            ->get([
                'product_variants.id',
                'product_variants.sku',
                'product_variants.reorder_level',
                'products.name as product',
                'colors.name as color',
                'sizes.name as size',
                DB::raw('COALESCE(SUM(stock_levels.on_hand), 0) as on_hand'),
            ]);

        return $rows->map(fn (object $row): array => [
            'product_variant_id' => (int) $row->id,
            'sku' => $row->sku,
            'product' => $row->product,
            'color' => $row->color,
            'size' => $row->size,
            'on_hand' => (int) $row->on_hand,
            'reorder_level' => (int) $row->reorder_level,
            'shortage' => max(0, (int) $row->reorder_level - (int) $row->on_hand),
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function supplierBalances(): Collection
    {
        $invoices = DB::table('supplier_invoices')
            ->join('suppliers', 'suppliers.id', '=', 'supplier_invoices.supplier_id')
            ->whereNotIn('supplier_invoices.status', ['cancelled', 'paid'])
            ->whereRaw('supplier_invoices.total - supplier_invoices.paid_total > 0')
            ->orderBy('suppliers.name')
            ->get([
                'suppliers.id as supplier_id',
                'suppliers.name as supplier',
                'supplier_invoices.total',
                'supplier_invoices.paid_total',
                'supplier_invoices.due_date',
            ]);

        $today = Carbon::today();

        return $invoices->groupBy('supplier_id')->map(function (Collection $group) use ($today): array {
            $buckets = ['current' => 0.0, '1_30' => 0.0, '31_60' => 0.0, '61_90' => 0.0, '90_plus' => 0.0];

            foreach ($group as $invoice) {
                $outstanding = (float) $invoice->total - (float) $invoice->paid_total;
                $dueDate = $invoice->due_date ? Carbon::parse($invoice->due_date) : $today;
                $overdue = $dueDate->greaterThan($today) ? 0 : $today->diffInDays($dueDate);

                $buckets[match (true) {
                    $overdue <= 0 => 'current',
                    $overdue <= 30 => '1_30',
                    $overdue <= 60 => '31_60',
                    $overdue <= 90 => '61_90',
                    default => '90_plus',
                }] += $outstanding;
            }

            $first = $group->first();

            return [
                'supplier_id' => (int) $first->supplier_id,
                'supplier' => $first->supplier,
                'current' => round($buckets['current'], 2),
                'bucket_1_30' => round($buckets['1_30'], 2),
                'bucket_31_60' => round($buckets['31_60'], 2),
                'bucket_61_90' => round($buckets['61_90'], 2),
                'bucket_90_plus' => round($buckets['90_plus'], 2),
                'total' => round(array_sum($buckets), 2),
            ];
        })->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function stocktakeVariances(DateRange $range): Collection
    {
        return DB::table('stocktake_items')
            ->join('stocktakes', 'stocktakes.id', '=', 'stocktake_items.stocktake_id')
            ->join('product_variants', 'product_variants.id', '=', 'stocktake_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('warehouses', 'warehouses.id', '=', 'stocktakes.warehouse_id')
            ->where('stocktakes.status', 'approved')
            ->whereBetween(DB::raw('COALESCE(stocktakes.approved_at, stocktakes.updated_at)'), [$range->from, $range->to])
            ->orderByDesc('stocktakes.approved_at')
            ->get([
                'stocktakes.number',
                'warehouses.name as warehouse',
                'product_variants.sku',
                'products.name as product',
                'stocktake_items.variance',
                'stocktake_items.variance_value',
                'stocktake_items.reason',
                'stocktakes.approved_at',
            ])
            ->map(fn (object $row): array => [
                'number' => $row->number,
                'warehouse' => $row->warehouse,
                'sku' => $row->sku,
                'product' => $row->product,
                'variance_quantity' => (int) $row->variance,
                'variance_value' => round((float) $row->variance_value, 2),
                'reason' => $row->reason,
                'approved_at' => $row->approved_at,
            ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function cashierPerformance(DateRange $range): Collection
    {
        $sales = DB::table('sales')
            ->join('users', 'users.id', '=', 'sales.user_id')
            ->where('sales.status', SaleStatus::Completed->value)
            ->whereBetween(DB::raw('COALESCE(sales.completed_at, sales.created_at)'), [$range->from, $range->to])
            ->groupBy('users.id', 'users.name')
            ->get([
                'users.id',
                'users.name',
                DB::raw('COUNT(sales.id) as sales_count'),
                DB::raw('SUM(sales.total) as revenue'),
                DB::raw('SUM(sales.discount_total) as discounts'),
            ])
            ->keyBy('id');

        $returns = DB::table('sale_returns')
            ->join('users', 'users.id', '=', 'sale_returns.created_by')
            ->whereIn('sale_returns.status', ['approved', 'completed'])
            ->whereBetween('sale_returns.created_at', [$range->from, $range->to])
            ->groupBy('users.id')
            ->get([
                'users.id',
                DB::raw('SUM(sale_returns.return_total) as returns'),
            ])
            ->keyBy('id');

        $shifts = DB::table('cashier_shifts')
            ->join('users', 'users.id', '=', 'cashier_shifts.user_id')
            ->whereBetween('cashier_shifts.closed_at', [$range->from, $range->to])
            ->groupBy('users.id')
            ->get([
                'users.id',
                DB::raw('SUM(cashier_shifts.difference) as cash_difference'),
            ])
            ->keyBy('id');

        $userIds = $sales->keys()->merge($returns->keys())->merge($shifts->keys())->unique();

        return $userIds->map(function (int|string $userId) use ($sales, $returns, $shifts): array {
            $sale = $sales[$userId] ?? null;
            $return = $returns[$userId] ?? null;
            $shift = $shifts[$userId] ?? null;

            $revenue = (float) ($sale->revenue ?? 0);
            $returned = (float) ($return->returns ?? 0);

            return [
                'cashier' => $sale->name ?? $return->name ?? $shift->name ?? '—',
                'sales_count' => (int) ($sale->sales_count ?? 0),
                'revenue' => round($revenue, 2),
                'discounts' => round((float) ($sale->discounts ?? 0), 2),
                'returns' => round($returned, 2),
                'net' => round($revenue - $returned, 2),
                'cash_difference' => round((float) ($shift->cash_difference ?? 0), 2),
            ];
        })->values();
    }

    /**
     * Buckets: current, 1-30, 31-60, 61-90, 90+.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function customerAging(?Branch $branch = null): Collection
    {
        $receivables = DB::table('customer_receivables')
            ->join('customers', 'customers.id', '=', 'customer_receivables.customer_id')
            ->whereIn('customer_receivables.status', ['open', 'partial'])
            ->whereRaw('customer_receivables.amount - customer_receivables.paid_amount - customer_receivables.written_off_amount > 0')
            ->when($branch !== null, fn ($query) => $query->whereIn(
                'customer_receivables.sale_id',
                DB::table('sales')->where('branch_id', $branch->getKey())->select('id'),
            ))
            ->orderBy('customers.name')
            ->get([
                'customers.id as customer_id',
                'customers.name as customer',
                'customer_receivables.amount',
                'customer_receivables.paid_amount',
                'customer_receivables.written_off_amount',
                'customer_receivables.due_date',
            ]);

        $today = Carbon::today();

        return $receivables->groupBy('customer_id')->map(function (Collection $group) use ($today): array {
            $buckets = ['current' => 0.0, '1_30' => 0.0, '31_60' => 0.0, '61_90' => 0.0, '90_plus' => 0.0];

            foreach ($group as $receivable) {
                $outstanding = (float) $receivable->amount
                    - (float) $receivable->paid_amount
                    - (float) $receivable->written_off_amount;
                $dueDate = $receivable->due_date ? Carbon::parse($receivable->due_date) : $today;
                $overdue = $dueDate->greaterThan($today) ? 0 : $today->diffInDays($dueDate);

                $buckets[match (true) {
                    $overdue <= 0 => 'current',
                    $overdue <= 30 => '1_30',
                    $overdue <= 60 => '31_60',
                    $overdue <= 90 => '61_90',
                    default => '90_plus',
                }] += $outstanding;
            }

            $first = $group->first();

            return [
                'customer_id' => (int) $first->customer_id,
                'customer' => $first->customer,
                'current' => round($buckets['current'], 2),
                'bucket_1_30' => round($buckets['1_30'], 2),
                'bucket_31_60' => round($buckets['31_60'], 2),
                'bucket_61_90' => round($buckets['61_90'], 2),
                'bucket_90_plus' => round($buckets['90_plus'], 2),
                'total' => round(array_sum($buckets), 2),
            ];
        })->values();
    }

    /**
     * Gross profit - operating expenses.
     *
     * @return array<string, float>
     */
    public function profitAndLoss(DateRange $range, ?Branch $branch = null): array
    {
        $gross = $this->grossProfit($range, $branch);

        $operatingExpenses = (float) DB::table('expenses')
            ->whereBetween('expense_date', [$range->from->toDateString(), $range->to->toDateString()])
            ->when($branch !== null, fn ($query) => $query->where('branch_id', $branch->getKey()))
            ->sum('amount');

        $purchaseExpenses = (float) DB::table('purchase_expenses')
            ->whereBetween('expense_date', [$range->from->toDateString(), $range->to->toDateString()])
            ->sum('amount');

        $expenses = $operatingExpenses + $purchaseExpenses;

        return [
            'revenue' => (float) $gross['revenue'],
            'returns' => (float) $gross['returns'],
            'cost' => (float) $gross['cost'],
            'gross_profit' => (float) $gross['gross_profit'],
            'operating_expenses' => round($operatingExpenses, 2),
            'purchase_expenses' => round($purchaseExpenses, 2),
            'expenses' => round($expenses, 2),
            'profit' => round((float) $gross['gross_profit'] - $expenses, 2),
        ];
    }
}
