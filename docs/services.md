# Clothing Retail ERP: Service Layer, Facades and Provider

Laravel 13 · matches `schema.md` and `models.md`

Each service has its `php artisan make:class` command followed by the class skeleton (typed signatures and the business rules as comments). Method bodies are intentionally left as step lists, not implementation.

## Architecture rules

1. **Filament resources, Livewire components, jobs and commands never touch stock, cost or documents directly.** They call a service.
2. **Every public mutating method runs inside `DB::transaction()`** and re-checks state inside the transaction.
3. **Only `StockService` writes to `stock_levels` and `stock_movements`.** Only `CostingService` writes `product_variants.average_cost` and `cost_adjustments`.
4. **Row locking:** stock rows use `lockForUpdate()` and are always locked in a consistent order (by `product_variant_id`, then `warehouse_id`) to avoid deadlocks.
5. **Status changes** go through the enum: `$model->status->canTransitionTo($next)`, otherwise throw `InvalidStatusTransitionException`.
6. **Approvals** are checked by the service with `Gate::authorize(...)` (policies), including financial thresholds.
7. **Posted documents are never edited.** Corrections are new documents or `CostAdjustment` rows.
8. **Services are singletons**, stateless, and use constructor injection. Facades are a convenience for controllers, Filament actions and tinker. Inside other services, prefer constructor injection.

## Folder structure

```
app/
├── Enums/
├── Exceptions/
├── Facades/
├── Providers/ErpServiceProvider.php
└── Services/
    ├── Core/        DocumentNumberService, AddonService
    ├── Catalog/     CatalogService
    ├── Inventory/   StockService, CostingService, TransferService, StocktakeService
    ├── Purchasing/  PurchasingService, ReceivingService, SupplierBillingService, SupplierReturnService
    ├── Sales/       PricingService, SalesService, OrderService, SaleReturnService, ShiftService
    └── Reporting/   ReportService
```

## Service and facade map

| Service | Facade | Responsibility |
|---|---|---|
| `DocumentNumberService` | `DocNumber` | Gap-safe document numbering |
| `AddonService` | `Addons` | Paid add-on and license checks |
| `CatalogService` | `Catalog` | Products, variants, SKUs, barcodes |
| `StockService` | `Stock` | Balances, ledger, reservations (sole writer) |
| `CostingService` | `Costing` | Weighted-average cost, adjustments (sole writer) |
| `TransferService` | `Transfers` | Draft, approve, send, receive |
| `StocktakeService` | `Stocktakes` | Count, review, approve variances |
| `PurchasingService` | `Purchasing` | Purchase requests and orders |
| `ReceivingService` | `Receiving` | Goods receipts and posting |
| `SupplierBillingService` | `SupplierBilling` | Invoices, three-way match, payments, expenses |
| `SupplierReturnService` | `SupplierReturns` | Supplier returns and settlement |
| `PricingService` | `Pricing` | Price, discounts, coupons, totals |
| `SalesService` | `Sales` | POS sales and checkout |
| `OrderService` | `Orders` | Online order lifecycle |
| `SaleReturnService` | `SaleReturns` | Customer returns and exchanges |
| `ShiftService` | `Shifts` | Cashier shifts and daily closing |
| `CustomerCreditService` | `CustomerCredit` | Customer receivables, payments and credit limit |
| `ExpenseService` | `Expenses` | Operating expenses and till cash movements |
| `ReportService` | `Reports` | Read-only analytics |
| `WishlistService` | `Wishlist` | Account wishlist |
| `BackInStockService` | `BackInStock` | Back-in-stock requests and notifications |
| `ContentService` | `Content` | Content pages and banners |
| `NewsletterService` | `Newsletter` | Newsletter subscriptions |

---

# 1. Enums used here

All enums come from `models.md` (section 0). Nothing new to create.

# 2. Exceptions

```bash
php artisan make:exception InsufficientStockException
php artisan make:exception InvalidStatusTransitionException
php artisan make:exception AddonDisabledException
php artisan make:exception DiscountLimitExceededException
php artisan make:exception ReturnQuantityExceededException
php artisan make:exception MatchingVarianceException
php artisan make:exception CreditLimitExceededException
```

```php
namespace App\Exceptions;

class InsufficientStockException extends \DomainException
{
    public function __construct(
        public readonly int $variantId,
        public readonly int $warehouseId,
        public readonly int $requested,
        public readonly int $available,
    ) {
        parent::__construct("Insufficient stock for variant {$variantId}: requested {$requested}, available {$available}.");
    }
}

class InvalidStatusTransitionException extends \DomainException
{
    public static function for(object $model, \BackedEnum $from, \BackedEnum $to): self
    {
        return new self(class_basename($model) . ": cannot move from {$from->value} to {$to->value}.");
    }
}

class AddonDisabledException extends \DomainException {}                    // thrown by Addons::assertEnabled()
class DiscountLimitExceededException extends \DomainException {}            // discount above the user's limit, no approver
class ReturnQuantityExceededException extends \DomainException {}           // return more than sold minus returned
class MatchingVarianceException extends \DomainException {}                 // invoice variance beyond tolerance
class CreditLimitExceededException extends \DomainException {}             // credit sale above the customer's limit, no permissioned override
```

(Each exception goes in its own file; they are shown together for brevity.)

---

# 3. Services

## Core

### DocumentNumberService

```bash
php artisan make:class Services/Core/DocumentNumberService
```

```php
namespace App\Services\Core;

class DocumentNumberService
{
    /**
     * Next number like "PO-2026-000123". Uses document_sequences with lockForUpdate(),
     * so numbers are unique and gap-free per (type, branch, year).
     */
    public function next(string $documentType, ?int $branchId = null): string
    {
        // 1. Begin transaction (or join the caller's).
        // 2. Locate or create the sequence row for (type, branch, current year).
        // 3. lockForUpdate(), increment last_number, save.
        // 4. Return prefix . '-' . year . '-' . str_pad(number, padding, '0', STR_PAD_LEFT).
    }
}
```

### AddonService

```bash
php artisan make:class Services/Core/AddonService
```

```php
namespace App\Services\Core;

class AddonService
{
    public function enabled(string $key): bool
    {
        // Cached read of addons (Cache::remember, forget on change). Respect expires_at.
    }

    public function assertEnabled(string $key): void
    {
        // throw AddonDisabledException when not enabled.
    }

    public function enable(string $key, ?string $licenseKey = null, ?\DateTimeInterface $expiresAt = null): Addon {}
    public function disable(string $key): Addon {}
    public function setting(string $key, string $path, mixed $default = null): mixed {}
}
```

## Catalog

### CatalogService

```bash
php artisan make:class Services/Catalog/CatalogService
```

```php
namespace App\Services\Catalog;

class CatalogService
{
    public function __construct(private DocumentNumberService $numbers) {}

    /**
     * Create a product with its color x size variants in one go.
     * $data: product attributes. $colorIds / $sizeIds: the variant grid.
     * Optional $overrides[colorId][sizeId] = ['price' => ..., 'reorder_level' => ...].
     */
    public function createProductWithVariants(array $data, array $colorIds, array $sizeIds, array $overrides = []): Product
    {
        // 1. Validate sizes belong to product.size_group_id.
        // 2. Create product, then one variant per color x size (skip existing).
        // 3. Generate SKU and an internal primary barcode for each variant.
        // 4. Reject compare_at_price below the effective selling price.
    }

    public function syncVariants(Product $product, array $colorIds, array $sizeIds): Product {}  // adds new, deactivates removed (never hard delete if it has movements)
    public function generateSku(Product $product, Color $color, Size $size): string {}           // TS100-BLK-M
    public function generateInternalBarcode(ProductVariant $variant): ProductBarcode {}          // EAN-13 from a sequence, with check digit
    public function addBarcode(ProductVariant $variant, string $code, BarcodeType $type, ?Supplier $supplier = null): ProductBarcode {}
    public function findByBarcode(string $code): ?ProductVariant {}                              // POS scan entry point
    public function changePrice(Product|ProductVariant $target, float $price): void {}           // logs activity
    public function importFromSpreadsheet(string $path): array {}                                // returns ['created' => n, 'updated' => n, 'errors' => []]
}
```

## Inventory

### StockService (sole writer of `stock_levels` and `stock_movements`)

```bash
php artisan make:class Services/Inventory/StockService
```

```php
namespace App\Services\Inventory;

class StockService
{
    /** on_hand - reserved for one warehouse (0 if no row). */
    public function available(int|ProductVariant $variant, int|Warehouse $warehouse): int {}

    /** Sum of available across the branch's sellable warehouses. */
    public function availableAtBranch(int|ProductVariant $variant, int|Branch $branch): int {}

    /** Available across all warehouses flagged as online fulfillment. */
    public function availableOnline(int|ProductVariant $variant): int {}

    /**
     * Add stock. Creates the stock_levels row if missing, writes the ledger row
     * with balance_after. $unitCost is stored on the movement for valuation.
     */
    public function increase(
        ProductVariant $variant, Warehouse $warehouse, int $qty, StockMovementType $type,
        ?Model $reference = null, ?float $unitCost = null, ?string $note = null,
    ): StockMovement {}

    /**
     * Remove stock. Locks the row, verifies available() >= $qty,
     * throws InsufficientStockException otherwise.
     * $allowNegative is only true for an explicit, permissioned override with a reason.
     */
    public function decrease(
        ProductVariant $variant, Warehouse $warehouse, int $qty, StockMovementType $type,
        ?Model $reference = null, ?float $unitCost = null, ?string $note = null, bool $allowNegative = false,
    ): StockMovement {}

    /** Move on_hand into damaged (or back). Ledger type: damage. */
    public function markDamaged(ProductVariant $variant, Warehouse $warehouse, int $qty, ?Model $reference = null, ?string $note = null): StockMovement {}

    /** Stocktake approval: set on_hand to counted quantity, ledger the signed difference. */
    public function adjustTo(ProductVariant $variant, Warehouse $warehouse, int $newOnHand, ?Model $reference, string $reason): StockMovement {}

    /** Assert every line is available, before touching anything. Lines: [['variant' => id, 'qty' => n], ...]. */
    public function assertAvailable(Warehouse $warehouse, array $lines): void {}

    // Reservations (online orders)
    public function reserve(SaleItem $item, Warehouse $warehouse, int $qty, ?\DateTimeInterface $expiresAt = null): StockReservation {}
    public function release(StockReservation $reservation, ReservationStatus $as = ReservationStatus::Released): void {}   // reserved -= qty
    public function fulfillReservation(StockReservation $reservation): StockMovement {}                                  // reserved -= qty AND on_hand -= qty, as one step
    public function releaseExpired(): int {}                                                                             // returns count, called by the scheduler
}
```

### CostingService (sole writer of `average_cost` and `cost_adjustments`)

```bash
php artisan make:class Services/Inventory/CostingService
```

```php
namespace App\Services\Inventory;

class CostingService
{
    /**
     * Moving weighted average, calculated company-wide.
     * Call BEFORE the receipt's stock is increased, so the existing quantity is correct:
     *   newAvg = (existingQty * currentAvg + acceptedQty * unitCost) / (existingQty + acceptedQty)
     * existingQty = sum(on_hand) of the variant across all warehouses.
     * Also updates last_purchase_cost and product_supplier.last_cost.
     */
    public function applyReceipt(ProductVariant $variant, int $acceptedQty, float $unitCost): float {}

    /** Current average (used as the cost snapshot on sales and as the supplier-return value). */
    public function currentCost(ProductVariant $variant): float {}

    /**
     * Late invoice or price correction. Does NOT change old sales rows.
     * Recomputes the average, stores a CostAdjustment with the value difference and reason.
     */
    public function adjust(ProductVariant $variant, float $newUnitCost, int $affectedQty, string $reason, ?SupplierInvoice $invoice = null, ?GoodsReceipt $receipt = null): CostAdjustment {}

    /** Valuation = sum(on_hand * average_cost), optionally per warehouse or branch. */
    public function stockValue(?Warehouse $warehouse = null, ?Branch $branch = null): float {}
}
```

> Transfers never call `CostingService`. A transfer moves quantity at the existing company-wide average, so the average does not change.

### TransferService

```bash
php artisan make:class Services/Inventory/TransferService
```

```php
namespace App\Services\Inventory;

class TransferService
{
    public function __construct(private StockService $stock, private DocumentNumberService $numbers, private CostingService $costing) {}

    public function create(Warehouse $from, Warehouse $to, array $lines, User $by, ?string $notes = null): StockTransfer {}   // draft, no stock effect
    public function updateDraft(StockTransfer $transfer, array $lines): StockTransfer {}                                       // only while draft
    public function approve(StockTransfer $transfer, User $by): StockTransfer {}                                               // Gate: approve-transfer
    public function send(StockTransfer $transfer, User $by, ?array $sentQuantities = null): StockTransfer
    {
        // Verify availability at source, decrease source stock (type transfer_out),
        // set quantity_sent, snapshot unit_cost. Stock is now "in transit" (exists only on the document).
    }
    public function receive(StockTransfer $transfer, array $received, User $by): StockTransfer
    {
        // $received = [itemId => ['received' => n, 'damaged' => n]].
        // Increase destination stock (transfer_in) for received, damaged goes to the damaged balance.
        // Any shortfall remains a recorded discrepancy (sent - received - damaged), never silently lost.
    }
    public function cancel(StockTransfer $transfer, User $by, string $reason): StockTransfer {}                               // draft/approved only
}
```

### StocktakeService

```bash
php artisan make:class Services/Inventory/StocktakeService
```

```php
namespace App\Services\Inventory;

class StocktakeService
{
    public function __construct(private StockService $stock, private CostingService $costing, private DocumentNumberService $numbers) {}

    public function create(Warehouse $warehouse, StocktakeType $type, User $by, ?Category $scope = null): Stocktake {}
    public function start(Stocktake $stocktake): Stocktake {}                                              // snapshot system_quantity for every item in scope
    public function recordCount(Stocktake $stocktake, ProductVariant $variant, int $counted, User $by): StocktakeItem {}
    public function submitForReview(Stocktake $stocktake): Stocktake {}                                   // compute variance and variance_value
    public function approve(Stocktake $stocktake, User $by): Stocktake
    {
        // Requires a reason on every non-zero variance. Gate: approve-stocktake-variance.
        // Variance value above the user's threshold needs a manager.
        // For each variance: StockService::adjustTo(). Update stock_levels.last_counted_at.
        // Note: movements since the snapshot are accounted for by comparing against live on_hand at approval time.
    }
    public function cancel(Stocktake $stocktake, User $by): Stocktake {}
}
```

## Purchasing

### PurchasingService

```bash
php artisan make:class Services/Purchasing/PurchasingService
```

```php
namespace App\Services\Purchasing;

class PurchasingService
{
    public function __construct(private DocumentNumberService $numbers) {}

    // Purchase requests
    public function createRequest(Warehouse $warehouse, array $lines, User $by, ?string $notes = null): PurchaseRequest {}
    public function submitRequest(PurchaseRequest $request): PurchaseRequest {}
    public function approveRequest(PurchaseRequest $request, User $by): PurchaseRequest {}
    public function rejectRequest(PurchaseRequest $request, User $by, string $reason): PurchaseRequest {}

    // Purchase orders
    public function createOrder(Supplier $supplier, Warehouse $warehouse, array $lines, User $by, ?PurchaseRequest $fromRequest = null): PurchaseOrder {}
    public function createOrdersFromRequest(PurchaseRequest $request, User $by): Collection {}        // one PO per suggested supplier
    public function recalculateTotals(PurchaseOrder $order): PurchaseOrder {}
    public function submitForApproval(PurchaseOrder $order): PurchaseOrder {}                          // auto-approves if total <= user's limit
    public function approveOrder(PurchaseOrder $order, User $by): PurchaseOrder {}                     // Gate + financial threshold
    public function markSent(PurchaseOrder $order): PurchaseOrder {}
    public function cancel(PurchaseOrder $order, User $by, string $reason): PurchaseOrder {}           // not allowed once anything is received
    public function close(PurchaseOrder $order, User $by, ?string $note = null): PurchaseOrder {}      // forces closure: every remaining qty needs a recorded outcome
    public function quickPurchase(Supplier $supplier, Warehouse $warehouse, array $lines, User $by): GoodsReceipt {}   // simplified path for small purchases (permissioned)
}
```

### ReceivingService

```bash
php artisan make:class Services/Purchasing/ReceivingService
```

```php
namespace App\Services\Purchasing;

class ReceivingService
{
    public function __construct(
        private StockService $stock, private CostingService $costing,
        private DocumentNumberService $numbers, private BackInStockService $backInStock,
    ) {}

    public function createFromOrder(PurchaseOrder $order, User $by): GoodsReceipt {}                    // prefilled with pending quantities
    public function createDirect(Supplier $supplier, Warehouse $warehouse, User $by): GoodsReceipt {}
    public function recordLine(GoodsReceipt $receipt, ProductVariant $variant, int $received, int $accepted, int $damaged, float $unitCost, ?PurchaseOrderItem $orderItem = null): GoodsReceiptItem
    {
        // Rule: received == accepted + damaged. quantity_short is derived from the order line.
    }
    public function post(GoodsReceipt $receipt, User $by): GoodsReceipt
    {
        // Per line, in order:
        // 1. CostingService::applyReceipt(variant, accepted, unit_cost)   (before stock changes)
        // 2. StockService::increase(accepted -> sellable stock, type purchase_receipt)
        // 3. StockService::markDamaged for damaged quantity (kept visible, not sellable)
        // 4. Update purchase_order_items.quantity_received / quantity_accepted
        // 5. Update the PO status: partially_received or received
        // 6. BackInStockService::notifyFor(variant) when the variant became sellable
        // Receipt becomes immutable (status posted).
    }
    public function cancel(GoodsReceipt $receipt, User $by): GoodsReceipt {}                            // draft/inspecting only
}
```

### SupplierBillingService

```bash
php artisan make:class Services/Purchasing/SupplierBillingService
```

```php
namespace App\Services\Purchasing;

class SupplierBillingService
{
    public function __construct(private CostingService $costing, private DocumentNumberService $numbers) {}

    // Invoices and matching
    public function createInvoice(Supplier $supplier, string $supplierInvoiceNumber, array $header, array $lines, User $by): SupplierInvoice {}
    public function createFromReceipts(Supplier $supplier, array $receiptIds, string $supplierInvoiceNumber, User $by): SupplierInvoice {}
    public function runMatch(SupplierInvoice $invoice): SupplierInvoice
    {
        // Three-way match per line: PO price/qty vs receipt accepted qty/cost vs invoice qty/cost.
        // Sets match_status (matched / variance) and variance_amount.
    }
    public function approve(SupplierInvoice $invoice, User $by, ?string $varianceReason = null): SupplierInvoice
    {
        // matched: approve.
        // variance within tolerance and within user's limit: approve_with_variance (reason required).
        // beyond tolerance: throw MatchingVarianceException (needs manager).
        // On approval: refresh supplier balance; if a unit cost differs from the receipt cost -> CostingService::adjust().
    }
    public function cancel(SupplierInvoice $invoice, User $by, string $reason): SupplierInvoice {}

    // Late cost fix: a separate dated adjustment, old sales are not touched
    public function applyLateCostAdjustment(SupplierInvoice $invoice, User $by): Collection {}

    // Expenses (kept separate from item cost)
    public function addExpense(PurchaseExpenseType $type, float $amount, User $by, ?GoodsReceipt $receipt = null, ?SupplierInvoice $invoice = null, ?Supplier $supplier = null): PurchaseExpense {}

    // Payments (phase 2: credit and partial)
    public function recordPayment(Supplier $supplier, PaymentMethod $method, float $amount, User $by, ?string $reference = null): SupplierPayment {}
    public function allocatePayment(SupplierPayment $payment, array $allocations): SupplierPayment {}   // [invoiceId => amount], cannot exceed outstanding or unallocated
    public function refreshSupplierBalance(Supplier $supplier): Supplier {}                              // invoices - payments - settled returns
    public function agingReport(?Supplier $supplier = null): array {}                                    // 0-30, 31-60, 61-90, 90+
}
```

### SupplierReturnService

```bash
php artisan make:class Services/Purchasing/SupplierReturnService
```

```php
namespace App\Services\Purchasing;

class SupplierReturnService
{
    public function __construct(private StockService $stock, private CostingService $costing, private DocumentNumberService $numbers) {}

    public function create(Supplier $supplier, Warehouse $warehouse, array $lines, User $by, ?GoodsReceipt $receipt = null, ?string $reason = null): SupplierReturn {}
    public function approve(SupplierReturn $return, User $by): SupplierReturn {}
    public function ship(SupplierReturn $return, User $by): SupplierReturn
    {
        // Value at the CURRENT average cost (CostingService::currentCost), not the original invoice cost.
        // StockService::decrease(type supplier_return). Does not change average_cost.
    }
    public function settle(SupplierReturn $return, string $creditNoteNumber, float $creditAmount, User $by): SupplierReturn
    {
        // Record the credit, reduce the supplier balance. Any difference between credit_amount
        // and total_value is recorded as a cost adjustment.
    }
    public function cancel(SupplierReturn $return, User $by): SupplierReturn {}
}
```

## Sales

### PricingService

```bash
php artisan make:class Services/Sales/PricingService
```

```php
namespace App\Services\Sales;

class PricingService
{
    public function priceFor(ProductVariant $variant): float {}                                       // variant price, else product default
    public function taxRateFor(ProductVariant $variant): ?TaxRate {}                                  // product.tax_rate_id; null = zero-rated

    /** Discount limit (percent) per role, taken from config('erp.discount_limits'). */
    public function discountLimitFor(User $user): float {}

    /**
     * Apply a manual line discount. If it exceeds the user's limit, an approver is required
     * (stored in sale_items.discount_approved_by), otherwise DiscountLimitExceededException.
     */
    public function applyLineDiscount(SaleItem $item, float $amount, User $by, ?User $approver = null): SaleItem {}

    public function applyCoupon(Sale $sale, string $code): Sale
    {
        // Validate usable scope (Coupon::usable()), channel, min_order_total, max_discount.
        // Increment used_count only when the sale is confirmed, not when the coupon is applied.
    }
    public function removeCoupon(Sale $sale): Sale {}
    public function calculateTotals(Sale $sale): Sale {}                                              // subtotal, discounts, tax snapshots, shipping, total
}
```

### SalesService (POS)

```bash
php artisan make:class Services/Sales/SalesService
```

```php
namespace App\Services\Sales;

class SalesService
{
    public function __construct(
        private StockService $stock, private CostingService $costing, private PricingService $pricing,
        private DocumentNumberService $numbers, private ShiftService $shifts,
        private CustomerCreditService $credit,
    ) {}

    public function start(Register $register, User $cashier, ?Customer $customer = null): Sale {}      // requires an open shift on the register
    public function addByBarcode(Sale $sale, string $barcode, int $qty = 1): SaleItem {}               // Catalog::findByBarcode
    public function addVariant(Sale $sale, ProductVariant $variant, int $qty = 1): SaleItem {}
    public function updateQuantity(SaleItem $item, int $qty): SaleItem {}
    public function removeItem(SaleItem $item): void {}
    public function hold(Sale $sale): Sale {}
    public function resume(Sale $sale): Sale {}

    /**
     * $payments = [['method' => paymentMethodId, 'amount' => x, 'reference' => '...'], ...]
     * Inside ONE transaction:
     *  1. Re-check availability (StockService::assertAvailable), block if insufficient.
     *     A permissioned override may allow it, with a mandatory reason.
     *  2. Snapshot unit_cost from CostingService::currentCost on each item.
     *  3. Recalculate totals, verify payments cover the total.
     *  4. StockService::decrease(type sale) for each line.
     *  5. Create sale_payments linked to the open shift. Mark coupon use.
     *  6. Status completed, payment_status paid.
     */
    public function checkout(Sale $sale, array $payments, User $by): Sale {}

    /**
     * Credit sale: the same transaction as checkout(), but no payment rows.
     * Requires a Customer and calls CustomerCreditService::charge().
     * Blocks with CreditLimitExceededException when balance + total exceeds credit_limit,
     * unless a permissioned override is supplied with its mandatory reason.
     */
    public function checkoutOnCredit(Sale $sale, User $by, ?string $overrideReason = null): Sale {}

    public function cancel(Sale $sale, User $by, string $reason): Sale
    {
        // Permissioned. Only same-day / same-shift, otherwise a return must be used.
        // Reverses stock with ledger entries (type sale_return) and refunds payments.
    }
}
```

### OrderService (online)

```bash
php artisan make:class Services/Sales/OrderService
```

```php
namespace App\Services\Sales;

class OrderService
{
    public function __construct(private StockService $stock, private PricingService $pricing, private DocumentNumberService $numbers) {}

    /** Cart to pending order. No stock effect yet (reservation happens at confirm). */
    public function place(Customer $customer, array $cart, CustomerAddress $address, PaymentMethod $method, ?string $couponCode = null): Sale {}

    /**
     * After payment confirmation (online) or order acceptance (COD).
     * Chooses the fulfilling warehouse (Addons-aware, from online-fulfillment branches),
     * creates reservations with expires_at, status confirmed.
     */
    public function confirm(Sale $order, User|null $by = null): Sale {}

    public function ship(Sale $order, User $by, ?string $courier = null, ?string $tracking = null): Sale
    {
        // Fulfil reservations: StockService::fulfillReservation() per item (on_hand and reserved both drop).
        // Snapshot cost, create/update sale_shipments, status shipped.
    }
    public function markDelivered(Sale $order, User $by): Sale {}                                      // status completed, COD payment completed
    public function markDeliveryFailed(Sale $order, User $by, string $reason): Sale {}                 // restock or return flow
    public function cancel(Sale $order, User $by, string $reason): Sale {}                            // releases active reservations
    public function extendReservation(Sale $order, \DateTimeInterface $until): Sale {}
}
```

### SaleReturnService

```bash
php artisan make:class Services/Sales/SaleReturnService
```

```php
namespace App\Services\Sales;

class SaleReturnService
{
    public function __construct(
        private StockService $stock, private SalesService $sales,
        private DocumentNumberService $numbers, private ShiftService $shifts,
    ) {}

    /**
     * $lines = [['sale_item_id' => x, 'qty' => n, 'condition' => ReturnCondition, 'reason_code' => '...'], ...]
     * Validates qty <= SaleItem::returnableQuantity (else ReturnQuantityExceededException).
     * Resellable returns are restocked into $warehouse (type sale_return), damaged go to the damaged balance.
     * Refund: cash (reduces shift cash), card, or store_credit on the customer.
     * Uses the ORIGINAL sale's unit_cost, so margin reports stay accurate.
     */
    public function createReturn(Sale $sale, Warehouse $warehouse, array $lines, RefundMethod $refund, User $by, ?string $reasonCode = null): SaleReturn {}

    /**
     * Exchange (e.g. size change): a return plus a new sale in one transaction.
     * exchange_difference > 0: customer pays the difference; < 0: refunded or credited.
     */
    public function createExchange(Sale $sale, Warehouse $warehouse, array $returnLines, array $newLines, User $by, array $payments = []): SaleReturn {}

    public function approve(SaleReturn $return, User $by): SaleReturn {}      // for returns over the time limit or amount threshold
    public function reject(SaleReturn $return, User $by, string $reason): SaleReturn {}
}
```

### ShiftService

```bash
php artisan make:class Services/Sales/ShiftService
```

```php
namespace App\Services\Sales;

class ShiftService
{
    public function open(Register $register, User $user, float $openingCash): CashierShift {}          // one open shift per register
    public function current(Register $register): ?CashierShift {}
    public function expectedCash(CashierShift $shift): float {}                                          // opening + cash sales + cash receipts - refunds + cash in - cash out
    public function close(CashierShift $shift, float $countedCash, User $by, ?string $notes = null): CashierShift
    {
        // difference = counted - expected (positive over, negative short). Status closed, immutable.
    }

    // Daily closing per branch
    public function closeDay(Branch $branch, \DateTimeInterface $date, float $cashCounted, User $by): DailyClosing
    {
        // Requires every shift of the day to be closed. Aggregates sales, returns and cash totals.
    }
    public function reopenDay(DailyClosing $closing, User $by, string $reason): DailyClosing {}          // manager only
}
```

## Finance

### CustomerCreditService (sole writer of `customers.balance`)

```bash
php artisan make:class Services/Finance/CustomerCreditService
```

```php
namespace App\Services\Finance;

class CustomerCreditService
{
    public function __construct(private DocumentNumberService $numbers) {}

    /**
     * Called by SalesService::checkoutOnCredit inside the checkout transaction.
     * Locks the customer row (lockForUpdate), re-checks the credit limit, creates the
     * receivable and increments customers.balance in the same transaction.
     */
    public function charge(Customer $customer, Sale $sale, User $by): CustomerReceivable {}

    /**
     * $allocations = [['receivable' => id, 'amount' => x], ...]
     * One transaction: lock the customer and the receivables in id order, reject
     * over-allocation or a payment above the open balance, create the payment and
     * allocation rows, update paid_amount/status through ReceivableStatus::canTransitionTo()
     * and decrement customers.balance.
     */
    public function createPayment(Customer $customer, PaymentMethod $method, float $amount, array $allocations, User $by, ?CashierShift $shift = null): CustomerPayment {}

    /** Writes off the remaining balance with a reason. The original sale is never edited. */
    public function writeOff(CustomerReceivable $receivable, User $by, string $reason): CustomerReceivable {}

    public function assertWithinCreditLimit(Customer $customer, float $amount): void {}              // CreditLimitExceededException
    public function refreshBalance(Customer $customer): void {}                                       // sum of outstanding receivables, locked
}
```

### ExpenseService

```bash
php artisan make:class Services/Finance/ExpenseService
```

```php
namespace App\Services\Finance;

class ExpenseService
{
    public function __construct(private DocumentNumberService $numbers) {}

    /**
     * Creates a dated expense. The optional receipt file is attached to the
     * "attachment" media collection. When a cash PaymentMethod and an open shift
     * are supplied, the matching cash movement is recorded in the same transaction.
     * Expenses are immutable: corrections are new dated entries, never edits.
     */
    public function create(Branch $branch, ExpenseCategory $category, float $amount, \DateTimeInterface $date, User $by, ?PaymentMethod $method = null, ?CashierShift $shift = null, array $data = []): Expense {}

    /** Adds cash in/out to an open shift. ShiftService::expectedCash includes these rows. */
    public function recordCashMovement(CashierShift $shift, CashMovementType $type, float $amount, string $reason, User $by): CashMovement {}

    public function forShift(CashierShift $shift): Collection {}                                       // ordered by occurred_at
}
```

## Reporting

### ReportService

```bash
php artisan make:class Services/Reporting/ReportService
```

```php
namespace App\Services\Reporting;

/** Read-only. Never mutates data. Heavy queries should be cached or run through a materialised summary. */
class ReportService
{
    public function bestSellers(DateRange $range, ?Branch $branch = null, int $limit = 20): Collection {}
    public function sizeColorDemand(DateRange $range, ?Category $category = null): Collection {}
    public function slowMoving(int $days = 90, ?Branch $branch = null): Collection {}
    public function salesByBranch(DateRange $range): Collection {}
    public function salesByChannel(DateRange $range): Collection {}
    public function grossProfit(DateRange $range, ?Branch $branch = null): array {}                      // sale_items.margin, net of returns
    public function stockValuation(?Warehouse $warehouse = null): array {}                               // delegates to Costing::stockValue
    public function stockMovements(ProductVariant $variant, DateRange $range): Collection {}
    public function lowStock(?Branch $branch = null): Collection {}
    public function supplierBalances(): Collection {}
    public function stocktakeVariances(DateRange $range): Collection {}
    public function cashierPerformance(DateRange $range): Collection {}
    public function customerAging(?Branch $branch = null): Collection {}                               // buckets: current, 1-30, 31-60, 61-90, 90+
    public function profitAndLoss(DateRange $range, ?Branch $branch = null): array {}                 // gross profit - operating expenses
}
```

## Storefront

### WishlistService

```bash
php artisan make:class Services/Storefront/WishlistService
```

```php
namespace App\Services\Storefront;

class WishlistService
{
    public function add(Customer $customer, ProductVariant $variant): WishlistItem {}
    public function remove(Customer $customer, ProductVariant $variant): void {}
    public function toggle(Customer $customer, ProductVariant $variant): bool {}                      // true = added
    public function items(Customer $customer): Collection {}                                          // eager-loads variant.product
}
```

> Guests keep their wishlist in the browser. Logged-in lists are merged on login.

### BackInStockService

```bash
php artisan make:class Services/Storefront/BackInStockService
```

```php
namespace App\Services\Storefront;

class BackInStockService
{
    /** Requires at least one of email or phone, otherwise InvalidArgumentException. */
    public function request(ProductVariant $variant, ?Customer $customer = null, ?string $email = null, ?string $phone = null): BackInStockRequest {}

    public function pending(ProductVariant $variant): Collection {}
    public function markNotified(BackInStockRequest $request): BackInStockRequest {}

    /** Called by ReceivingService after a receipt (and by any other stock-in flow). Returns the number notified. */
    public function notifyFor(ProductVariant $variant): int {}
}
```

### ContentService

```bash
php artisan make:class Services/Storefront/ContentService
```

```php
namespace App\Services\Storefront;

class ContentService
{
    /** Published page by slug; throws ModelNotFoundException when missing or unpublished. */
    public function page(string $slug): ContentPage {}

    /** Active banners for a placement, inside their schedule, ordered by sort_order. */
    public function banners(string $placement): Collection {}
}
```

### NewsletterService

```bash
php artisan make:class Services/Storefront/NewsletterService
```

```php
namespace App\Services\Storefront;

class NewsletterService
{
    /** Idempotent: resubscribes an inactive address and refreshes its locale. */
    public function subscribe(string $email, string $locale = 'ar'): NewsletterSubscriber {}

    public function unsubscribe(string $email): bool {}
}
```

---

# 4. Facades

```bash
php artisan make:class Facades/DocNumber
php artisan make:class Facades/Addons
php artisan make:class Facades/Catalog
php artisan make:class Facades/Stock
php artisan make:class Facades/Costing
php artisan make:class Facades/Transfers
php artisan make:class Facades/Stocktakes
php artisan make:class Facades/Purchasing
php artisan make:class Facades/Receiving
php artisan make:class Facades/SupplierBilling
php artisan make:class Facades/SupplierReturns
php artisan make:class Facades/Pricing
php artisan make:class Facades/Sales
php artisan make:class Facades/Orders
php artisan make:class Facades/SaleReturns
php artisan make:class Facades/Shifts
php artisan make:class Facades/CustomerCredit
php artisan make:class Facades/Expenses
php artisan make:class Facades/Reports
php artisan make:class Facades/Wishlist
php artisan make:class Facades/BackInStock
php artisan make:class Facades/Content
php artisan make:class Facades/Newsletter
```

Every facade has the same shape. Examples (the `@method` lines give IDE autocompletion; add one per public method you want hinted):

```php
namespace App\Facades;

use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static int available(int|\App\Models\ProductVariant $variant, int|\App\Models\Warehouse $warehouse)
 * @method static int availableAtBranch(int|\App\Models\ProductVariant $variant, int|\App\Models\Branch $branch)
 * @method static \App\Models\StockMovement increase(\App\Models\ProductVariant $variant, \App\Models\Warehouse $warehouse, int $qty, \App\Enums\StockMovementType $type, ?\Illuminate\Database\Eloquent\Model $reference = null, ?float $unitCost = null, ?string $note = null)
 * @method static \App\Models\StockMovement decrease(\App\Models\ProductVariant $variant, \App\Models\Warehouse $warehouse, int $qty, \App\Enums\StockMovementType $type, ?\Illuminate\Database\Eloquent\Model $reference = null, ?float $unitCost = null, ?string $note = null, bool $allowNegative = false)
 * @method static \App\Models\StockReservation reserve(\App\Models\SaleItem $item, \App\Models\Warehouse $warehouse, int $qty, ?\DateTimeInterface $expiresAt = null)
 * @method static int releaseExpired()
 *
 * @see StockService
 */
class Stock extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return StockService::class;
    }
}
```

```php
namespace App\Facades;

use App\Services\Core\AddonService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool enabled(string $key)
 * @method static void assertEnabled(string $key)
 *
 * @see AddonService
 */
class Addons extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AddonService::class;
    }
}
```

The remaining facades follow the same pattern, changing only the class name and accessor:

| Facade | `getFacadeAccessor()` returns |
|---|---|
| `DocNumber` | `DocumentNumberService::class` |
| `Catalog` | `CatalogService::class` |
| `Costing` | `CostingService::class` |
| `Transfers` | `TransferService::class` |
| `Stocktakes` | `StocktakeService::class` |
| `Purchasing` | `PurchasingService::class` |
| `Receiving` | `ReceivingService::class` |
| `SupplierBilling` | `SupplierBillingService::class` |
| `SupplierReturns` | `SupplierReturnService::class` |
| `Pricing` | `PricingService::class` |
| `Sales` | `SalesService::class` |
| `Orders` | `OrderService::class` |
| `SaleReturns` | `SaleReturnService::class` |
| `Shifts` | `ShiftService::class` |
| `CustomerCredit` | `CustomerCreditService::class` |
| `Expenses` | `ExpenseService::class` |
| `Reports` | `ReportService::class` |
| `Wishlist` | `WishlistService::class` |
| `BackInStock` | `BackInStockService::class` |
| `Content` | `ContentService::class` |
| `Newsletter` | `NewsletterService::class` |

---

# 5. Service Provider (with facade registration)

```bash
php artisan make:provider ErpServiceProvider
```

```php
namespace App\Providers;

use App\Facades;
use App\Models;
use App\Services;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;

class ErpServiceProvider extends ServiceProvider
{
    /**
     * Services registered as singletons. Services get their dependencies by constructor injection.
     *
     * @var array<int, class-string>
     */
    protected array $services = [
        Services\Core\DocumentNumberService::class,
        Services\Core\AddonService::class,
        Services\Catalog\CatalogService::class,
        Services\Inventory\StockService::class,
        Services\Inventory\CostingService::class,
        Services\Inventory\TransferService::class,
        Services\Inventory\StocktakeService::class,
        Services\Purchasing\PurchasingService::class,
        Services\Purchasing\ReceivingService::class,
        Services\Purchasing\SupplierBillingService::class,
        Services\Purchasing\SupplierReturnService::class,
        Services\Sales\PricingService::class,
        Services\Sales\SalesService::class,
        Services\Sales\OrderService::class,
        Services\Sales\SaleReturnService::class,
        Services\Sales\ShiftService::class,
        Services\Finance\CustomerCreditService::class,
        Services\Finance\ExpenseService::class,
        Services\Reporting\ReportService::class,
        Services\Storefront\WishlistService::class,
        Services\Storefront\BackInStockService::class,
        Services\Storefront\ContentService::class,
        Services\Storefront\NewsletterService::class,
    ];

    /**
     * Global alias => facade class. Lets you write Stock::available() without a `use`
     * statement in Blade, tinker and Filament closures.
     *
     * @var array<string, class-string>
     */
    protected array $facades = [
        'DocNumber'       => Facades\DocNumber::class,
        'Addons'          => Facades\Addons::class,
        'Catalog'         => Facades\Catalog::class,
        'Stock'           => Facades\Stock::class,
        'Costing'         => Facades\Costing::class,
        'Transfers'       => Facades\Transfers::class,
        'Stocktakes'      => Facades\Stocktakes::class,
        'Purchasing'      => Facades\Purchasing::class,
        'Receiving'       => Facades\Receiving::class,
        'SupplierBilling' => Facades\SupplierBilling::class,
        'SupplierReturns' => Facades\SupplierReturns::class,
        'Pricing'         => Facades\Pricing::class,
        'Sales'           => Facades\Sales::class,
        'Orders'          => Facades\Orders::class,
        'SaleReturns'     => Facades\SaleReturns::class,
        'Shifts'          => Facades\Shifts::class,
        'CustomerCredit'  => Facades\CustomerCredit::class,
        'Expenses'        => Facades\Expenses::class,
        'Reports'         => Facades\Reports::class,
        'Wishlist'        => Facades\Wishlist::class,
        'BackInStock'     => Facades\BackInStock::class,
        'Content'         => Facades\Content::class,
        'Newsletter'      => Facades\Newsletter::class,
    ];

    public function register(): void
    {
        // config/erp.php is loaded automatically by Laravel (see section below).
        foreach ($this->services as $service) {
            $this->app->singleton($service);
        }
    }

    public function boot(): void
    {
        // 1. Register facade aliases.
        $loader = AliasLoader::getInstance();
        foreach ($this->facades as $alias => $facade) {
            $loader->alias($alias, $facade);
        }

        // 2. Morph map: short, stable names for stock_movements.reference_type.
        Relation::enforceMorphMap([
            'goods_receipt'   => Models\GoodsReceipt::class,
            'sale'            => Models\Sale::class,
            'sale_return'     => Models\SaleReturn::class,
            'stock_transfer'  => Models\StockTransfer::class,
            'stocktake'       => Models\Stocktake::class,
            'supplier_return' => Models\SupplierReturn::class,
            'cost_adjustment' => Models\CostAdjustment::class,
            'user'            => Models\User::class,
        ]);

        // 3. Mass assignment: guarded at the service/Filament layer, not on each model.
        Model::unguard();

        // 4. Developer safety nets (non-production only).
        Model::shouldBeStrict(! $this->app->isProduction());      // lazy loading, missing attributes, silent discards
    }
}
```

> **Facade name clashes:** `Sales`, `Orders`, `Reports`, `Catalog` are common words. They only clash if another package registers the same global alias. If one does, drop that alias from `$facades` and import the facade with a normal `use App\Facades\Sales;`.

### Register the provider

```php
// bootstrap/providers.php
return [
    App\Providers\AppServiceProvider::class,
    App\Providers\Filament\AdminPanelProvider::class,
    App\Providers\ErpServiceProvider::class,
];
```

### Config file used by the provider

```bash
php artisan make:config erp
```

```php
// config/erp.php
return [
    'discount_limits' => [            // max manual discount % per role without approval
        'cashier' => 5,
        'branch-manager' => 20,
        'admin' => 100,
    ],
    'purchase_approval_limits' => [   // max PO total (EGP) a role can approve alone
        'purchaser' => 10000,
        'purchasing-manager' => 100000,
        'admin' => null,              // unlimited
    ],
    'invoice_match_tolerance' => 0.01, // fraction of invoice line value allowed as variance
    'reservation_ttl_minutes' => [
        'online_payment' => 30,
        'cod' => 1440,
    ],
    'return_window_days' => 14,
    'allow_negative_stock' => false,
];
```

> Laravel loads every file in `config/` automatically, so the provider does not need `mergeConfigFrom`. If `make:config` is not available in your version, just create `config/erp.php` by hand.

---

# 6. Scheduled work and commands

```bash
php artisan make:command ReleaseExpiredReservations
php artisan make:command CloseStaleHeldSales
php artisan make:command RefreshSupplierBalances
```

```php
// ReleaseExpiredReservations::handle()
$count = Stock::releaseExpired();
$this->info("Released {$count} expired reservations.");
```

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('app:release-expired-reservations')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('app:close-stale-held-sales')->dailyAt('03:00');
Schedule::command('app:refresh-supplier-balances')->dailyAt('02:00');
```

---

# 7. Typical call flow examples

```php
// POS checkout
$sale = Sales::start($register, $cashier);
Sales::addByBarcode($sale, '6221234567890');
Sales::checkout($sale, [['method' => $cash->id, 'amount' => 350]], $cashier);

// Receive a PO
$receipt = Receiving::createFromOrder($po, $user);
Receiving::recordLine($receipt, $variant, received: 92, accepted: 89, damaged: 3, unitCost: 200, orderItem: $line);
Receiving::post($receipt, $user);

// Online order
$order = Orders::place($customer, $cart, $address, $method);
Orders::confirm($order);   // reserves stock
Orders::ship($order, $user, 'Aramex', 'TRK123');

// Credit sale and later receipt
$sale = Sales::start($register, $cashier, $customer);
Sales::addByBarcode($sale, '6221234567890');
Sales::checkoutOnCredit($sale, $cashier);   // creates the receivable, blocks above credit_limit
$payment = CustomerCredit::createPayment($customer, $cash, 350, [['receivable' => $sale->receivable->id, 'amount' => 350]], $cashier);

// Petty cash out of the till
Expenses::create($branch, $rentCategory, 1200, today(), $manager, $cash, $shift);   // records the cash-out too
```

Next steps: policies and permissions (Filament Shield), the Filament resources, and the Livewire POS and storefront components.
