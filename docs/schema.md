# Clothing Retail ERP: Database Schema

Laravel 13 · Filament v5 · Livewire 4 + Flux starter kit (Fortify) · spatie/laravel-medialibrary · spatie/laravel-tags

Each table below has its `php artisan` command followed by the `Schema::create` block only (not the full migration file).

## Conventions

- **Run the commands in the order of this file.** Migration timestamps follow creation order, so foreign keys resolve correctly.
- **Money:** `decimal(12, 2)`. **Average cost:** `decimal(12, 4)`. **Quantities:** `integer` (whole pieces).
- **Statuses and types:** stored as `string` and cast to PHP backed enums in the models. Allowed values are listed in the column comments. This avoids DB `enum` and is easier to extend.
- **Document numbers** (`number`) are unique strings generated from `document_sequences`.
- **Soft deletes** only on master data. Transactional documents are cancelled via status, never deleted.
- **Additions:** new columns on an existing table are documented in section F as `Schema::table` migrations. Never edit a create block whose migration has already run.
- **One installation per client**, so there is no `tenant_id` anywhere.
- **Costing:** moving weighted average, calculated **company-wide**, stored in `product_variants.average_cost`. (This is the recommended option from the discussion. Change it if you decide otherwise.)
- **Online orders and POS sales share one `sales` table**, distinguished by `channel`.

## Tables provided by packages (do NOT create with `make:model`)

| Package | Tables |
|---|---|
| spatie/laravel-medialibrary | `media` |
| spatie/laravel-tags | `tags`, `taggables` |
| spatie/laravel-permission (assumed for roles and permissions; used by Filament Shield or similar) | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` |
| spatie/laravel-activitylog (optional, for the audit log) | `activity_log` |
| Laravel starter kit | `users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, and so on |

Model traits: `Product` uses `HasMedia` and `HasTags`. `ProductVariant` can use `HasMedia` for color-specific images.

---

# A. Foundation

### A1. branches

```bash
php artisan make:model Branch -mfs
```

```php
Schema::create('branches', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('code', 20)->unique();
    $table->string('phone', 30)->nullable();
    $table->string('address')->nullable();
    $table->string('city')->nullable();
    $table->boolean('is_active')->default(true);
    $table->boolean('is_online_fulfillment')->default(false); // can fulfil web orders
    $table->timestamps();
    $table->softDeletes();
});
```

### A2. warehouses

```bash
php artisan make:model Warehouse -mfs
```

```php
Schema::create('warehouses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete(); // null = main/central warehouse
    $table->string('name');
    $table->string('code', 20)->unique();
    $table->string('type', 20)->default('branch'); // main, branch, backroom, damaged
    $table->boolean('is_sellable')->default(true);  // stock here counts as available to sell
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});
```

### A3. users (alter the starter-kit table)

```bash
php artisan make:migration add_branch_fields_to_users_table --table=users
```

```php
Schema::table('users', function (Blueprint $table) {
    $table->foreignId('branch_id')->nullable()->after('email')->constrained()->nullOnDelete();
    $table->foreignId('default_warehouse_id')->nullable()->after('branch_id')->constrained('warehouses')->nullOnDelete();
    $table->string('phone', 30)->nullable()->after('default_warehouse_id');
    $table->boolean('is_active')->default(true)->after('phone');
    $table->timestamp('last_login_at')->nullable();
});
```

### A4. payment_methods

```bash
php artisan make:model PaymentMethod -mfs
```

```php
Schema::create('payment_methods', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('code', 30)->unique();
    $table->string('type', 20); // cash, card, wallet, bank, online, cod
    $table->boolean('is_active')->default(true);
    $table->boolean('available_in_pos')->default(true);
    $table->boolean('available_online')->default(false);
    $table->timestamps();
});
```

### A5. registers

```bash
php artisan make:model Register -mfs
```

```php
Schema::create('registers', function (Blueprint $table) {
    $table->id();
    $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
    $table->foreignId('warehouse_id')->constrained(); // warehouse this register sells from
    $table->string('name');
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

### A6. document_sequences

```bash
php artisan make:model DocumentSequence -mfs
```

```php
Schema::create('document_sequences', function (Blueprint $table) {
    $table->id();
    $table->string('document_type', 40);            // purchase_order, goods_receipt, sale, transfer ...
    $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
    $table->string('prefix', 10);
    $table->unsignedSmallInteger('year')->nullable(); // null = never resets
    $table->unsignedBigInteger('last_number')->default(0);
    $table->unsignedTinyInteger('padding')->default(6);
    $table->timestamps();

    $table->unique(['document_type', 'branch_id', 'year']);
});
```

### A7. addons (paid features and licensing)

```bash
php artisan make:model Addon -mfs
```

```php
Schema::create('addons', function (Blueprint $table) {
    $table->id();
    $table->string('key', 50)->unique();   // ecommerce, loyalty, advanced_reports, api ...
    $table->string('name');
    $table->boolean('is_enabled')->default(false);
    $table->string('license_key')->nullable();
    $table->timestamp('activated_at')->nullable();
    $table->timestamp('expires_at')->nullable();
    $table->json('settings')->nullable();
    $table->timestamps();
});
```

### A8. suppliers

```bash
php artisan make:model Supplier -mfs
```

```php
Schema::create('suppliers', function (Blueprint $table) {
    $table->id();
    $table->string('code', 30)->unique();
    $table->string('name');
    $table->string('contact_person')->nullable();
    $table->string('phone', 30)->nullable();
    $table->string('email')->nullable();
    $table->string('address')->nullable();
    $table->string('tax_number', 50)->nullable();
    $table->string('payment_terms', 20)->default('cash'); // cash, credit
    $table->unsignedSmallInteger('credit_days')->default(0);
    $table->decimal('credit_limit', 12, 2)->nullable();
    $table->decimal('balance', 12, 2)->default(0);        // payable, maintained by invoices/payments/returns
    $table->boolean('is_active')->default(true);
    $table->text('notes')->nullable();
    $table->timestamps();
    $table->softDeletes();
});
```

---

# B. Product Catalog

### B1. categories

```bash
php artisan make:model Category -mfs
```

```php
Schema::create('categories', function (Blueprint $table) {
    $table->id();
    $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete(); // Men / Women / Kids = top level
    $table->string('name');
    $table->string('slug')->unique();
    $table->unsignedInteger('sort_order')->default(0);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});
```

### B2. brands

```bash
php artisan make:model Brand -mfs
```

```php
Schema::create('brands', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('slug')->unique();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

### B3. size_groups

```bash
php artisan make:model SizeGroup -mfs
```

```php
Schema::create('size_groups', function (Blueprint $table) {
    $table->id();
    $table->string('name');                // Letter (S-XL), Kids numeric, Shoes ...
    $table->timestamps();
});
```

### B4. sizes

```bash
php artisan make:model Size -mfs
```

```php
Schema::create('sizes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('size_group_id')->constrained()->cascadeOnDelete();
    $table->string('name', 20);            // S, M, L, 42, 4Y ...
    $table->unsignedSmallInteger('sort_order')->default(0);
    $table->timestamps();

    $table->unique(['size_group_id', 'name']);
});
```

### B5. colors

```bash
php artisan make:model Color -mfs
```

```php
Schema::create('colors', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->string('hex', 7)->nullable();  // #RRGGBB
    $table->timestamps();
});
```

### B6. products (the "model")

```bash
php artisan make:model Product -mfs
```

```php
Schema::create('products', function (Blueprint $table) {
    $table->id();
    $table->string('code', 50)->unique();          // model code, e.g. TS-100
    $table->string('name');
    $table->string('slug')->unique();
    $table->text('description')->nullable();
    $table->foreignId('category_id')->constrained();
    $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('size_group_id')->constrained();
    $table->decimal('default_price', 12, 2);        // variants may override
    $table->decimal('tax_rate', 5, 2)->default(0);
    $table->boolean('is_active')->default(true);
    $table->boolean('is_online')->default(false);   // published on the storefront
    $table->string('meta_title')->nullable();
    $table->string('meta_description')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->index(['is_active', 'is_online']);
});
```

### B7. product_variants (color + size)

```bash
php artisan make:model ProductVariant -mfs
```

```php
Schema::create('product_variants', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_id')->constrained()->cascadeOnDelete();
    $table->foreignId('color_id')->constrained();
    $table->foreignId('size_id')->constrained();
    $table->string('sku', 60)->unique();            // TS100-BLK-M
    $table->decimal('price', 12, 2)->nullable();    // null = use products.default_price
    $table->decimal('average_cost', 12, 4)->default(0); // company-wide moving weighted average
    $table->decimal('last_purchase_cost', 12, 4)->nullable();
    $table->unsignedInteger('reorder_level')->default(0);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();

    $table->unique(['product_id', 'color_id', 'size_id']);
});
```

### B8. product_barcodes

```bash
php artisan make:model ProductBarcode -mfs
```

```php
Schema::create('product_barcodes', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
    $table->string('barcode', 64)->unique();
    $table->string('type', 20)->default('internal'); // internal, supplier
    $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
    $table->boolean('is_primary')->default(false);
    $table->timestamps();
});
```

### B9. product_supplier (items each supplier provides)

```bash
php artisan make:migration create_product_supplier_table
```

```php
Schema::create('product_supplier', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_id')->constrained()->cascadeOnDelete();
    $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
    $table->string('supplier_sku', 60)->nullable();
    $table->decimal('last_cost', 12, 4)->nullable();
    $table->boolean('is_preferred')->default(false);
    $table->timestamps();

    $table->unique(['product_id', 'supplier_id']);
});
```

---

# C. Inventory

### C1. stock_levels (current balance per variant per warehouse)

```bash
php artisan make:model StockLevel -mfs
```

```php
Schema::create('stock_levels', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
    $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
    $table->integer('on_hand')->default(0);          // physically present and sellable condition
    $table->integer('reserved')->default(0);         // held for online orders
    $table->integer('damaged')->default(0);          // present but not sellable
    $table->timestamp('last_counted_at')->nullable();
    $table->timestamps();

    // available_to_sell = on_hand - reserved   (computed in code, never stored)
    $table->unique(['product_variant_id', 'warehouse_id']);
});
```

### C2. stock_movements (immutable ledger)

```bash
php artisan make:model StockMovement -mfs
```

```php
Schema::create('stock_movements', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_variant_id')->constrained();
    $table->foreignId('warehouse_id')->constrained();
    $table->string('type', 30); // purchase_receipt, supplier_return, transfer_out, transfer_in, sale,
                                // sale_return, stocktake_adjustment, damage, manual_adjustment, opening_balance
    $table->integer('quantity');                      // signed: + in, - out
    $table->integer('balance_after');                 // on_hand after this movement
    $table->decimal('unit_cost', 12, 4)->nullable();  // cost at time of movement
    $table->nullableMorphs('reference');              // source document (receipt, sale, transfer ...)
    $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
    $table->string('note')->nullable();
    $table->timestamp('occurred_at');
    $table->timestamps();

    $table->index(['product_variant_id', 'warehouse_id', 'occurred_at']);
    $table->index('type');
});
```

### C3. stock_transfers

```bash
php artisan make:model StockTransfer -mfs
```

```php
Schema::create('stock_transfers', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('from_warehouse_id')->constrained('warehouses');
    $table->foreignId('to_warehouse_id')->constrained('warehouses');
    $table->string('status', 20)->default('draft'); // draft, approved, sent, received, cancelled
    $table->foreignId('requested_by')->constrained('users');
    $table->foreignId('approved_by')->nullable()->constrained('users');
    $table->foreignId('sent_by')->nullable()->constrained('users');
    $table->foreignId('received_by')->nullable()->constrained('users');
    $table->timestamp('approved_at')->nullable();
    $table->timestamp('sent_at')->nullable();
    $table->timestamp('received_at')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();

    $table->index('status');
});
```

### C4. stock_transfer_items

```bash
php artisan make:model StockTransferItem -mfs
```

```php
Schema::create('stock_transfer_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_variant_id')->constrained();
    $table->unsignedInteger('quantity_requested');
    $table->unsignedInteger('quantity_sent')->default(0);
    $table->unsignedInteger('quantity_received')->default(0);
    $table->unsignedInteger('quantity_damaged')->default(0); // damaged on arrival
    $table->decimal('unit_cost', 12, 4)->default(0);         // cost carried, average is NOT changed by transfers
    $table->string('note')->nullable();
    $table->timestamps();

    $table->unique(['stock_transfer_id', 'product_variant_id']);
});
```

### C5. stocktakes

```bash
php artisan make:model Stocktake -mfs
```

```php
Schema::create('stocktakes', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('warehouse_id')->constrained();
    $table->string('type', 10);                       // full, partial
    $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete(); // partial scope
    $table->string('status', 20)->default('draft');   // draft, counting, review, approved, cancelled
    $table->foreignId('created_by')->constrained('users');
    $table->foreignId('approved_by')->nullable()->constrained('users');
    $table->timestamp('started_at')->nullable();
    $table->timestamp('approved_at')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();
});
```

### C6. stocktake_items

```bash
php artisan make:model StocktakeItem -mfs
```

```php
Schema::create('stocktake_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('stocktake_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_variant_id')->constrained();
    $table->integer('system_quantity');               // snapshot when counting started
    $table->integer('counted_quantity')->nullable();
    $table->integer('variance')->nullable();          // counted - system
    $table->decimal('variance_value', 12, 2)->nullable(); // variance * average_cost
    $table->string('reason')->nullable();             // required on approval if variance != 0
    $table->foreignId('counted_by')->nullable()->constrained('users');
    $table->timestamps();

    $table->unique(['stocktake_id', 'product_variant_id']);
});
```

### C7. stock_reservations

```bash
php artisan make:model StockReservation -mfs
```

```php
Schema::create('stock_reservations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_variant_id')->constrained();
    $table->foreignId('warehouse_id')->constrained();
    $table->foreignId('sale_item_id')->constrained('sale_items')->cascadeOnDelete();
    $table->unsignedInteger('quantity');
    $table->string('status', 20)->default('active');  // active, released, expired, fulfilled
    $table->timestamp('expires_at')->nullable();
    $table->timestamp('released_at')->nullable();
    $table->timestamps();

    $table->index(['status', 'expires_at']);
});
```

> ⚠️ **C7 references `sale_items`.** Run its command only AFTER E2 (see "Recommended run order" at the end).

---

# D. Purchasing

### D1. purchase_requests

```bash
php artisan make:model PurchaseRequest -mfs
```

```php
Schema::create('purchase_requests', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('warehouse_id')->constrained();  // destination
    $table->string('status', 20)->default('draft');   // draft, submitted, approved, rejected, converted, cancelled
    $table->foreignId('requested_by')->constrained('users');
    $table->foreignId('approved_by')->nullable()->constrained('users');
    $table->timestamp('submitted_at')->nullable();
    $table->timestamp('approved_at')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();
});
```

### D2. purchase_request_items

```bash
php artisan make:model PurchaseRequestItem -mfs
```

```php
Schema::create('purchase_request_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('purchase_request_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_variant_id')->constrained();
    $table->unsignedInteger('quantity');
    $table->foreignId('suggested_supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
    $table->string('note')->nullable();
    $table->timestamps();
});
```

### D3. purchase_orders

```bash
php artisan make:model PurchaseOrder -mfs
```

```php
Schema::create('purchase_orders', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('supplier_id')->constrained();
    $table->foreignId('warehouse_id')->constrained();
    $table->foreignId('purchase_request_id')->nullable()->constrained()->nullOnDelete();
    $table->string('status', 25)->default('draft'); // draft, pending_approval, approved, sent,
                                                    // partially_received, received, closed, cancelled
    $table->date('order_date');
    $table->date('expected_date')->nullable();
    $table->string('payment_terms', 20)->default('cash'); // cash, credit
    $table->decimal('subtotal', 12, 2)->default(0);
    $table->decimal('discount_total', 12, 2)->default(0);
    $table->decimal('tax_total', 12, 2)->default(0);
    $table->decimal('total', 12, 2)->default(0);
    $table->foreignId('created_by')->constrained('users');
    $table->foreignId('approved_by')->nullable()->constrained('users');
    $table->timestamp('approved_at')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();

    $table->index(['supplier_id', 'status']);
});
```

### D4. purchase_order_items

```bash
php artisan make:model PurchaseOrderItem -mfs
```

```php
Schema::create('purchase_order_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_variant_id')->constrained();
    $table->unsignedInteger('quantity_ordered');
    $table->unsignedInteger('quantity_received')->default(0);  // running total from receipts
    $table->unsignedInteger('quantity_accepted')->default(0);  // accepted for sale
    $table->decimal('unit_cost', 12, 4);
    $table->decimal('discount', 12, 2)->default(0);
    $table->decimal('tax_rate', 5, 2)->default(0);
    $table->decimal('line_total', 12, 2);
    $table->timestamps();

    $table->unique(['purchase_order_id', 'product_variant_id']);
});
```

### D5. goods_receipts

```bash
php artisan make:model GoodsReceipt -mfs
```

```php
Schema::create('goods_receipts', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete(); // null = direct receipt
    $table->foreignId('supplier_id')->constrained();
    $table->foreignId('warehouse_id')->constrained();
    $table->string('status', 20)->default('draft'); // draft, inspecting, posted, cancelled
    $table->string('supplier_delivery_note', 60)->nullable();
    $table->timestamp('received_at')->nullable();
    $table->foreignId('received_by')->constrained('users');
    $table->foreignId('posted_by')->nullable()->constrained('users');
    $table->timestamp('posted_at')->nullable();      // stock and cost are updated at posting
    $table->text('notes')->nullable();
    $table->timestamps();
});
```

### D6. goods_receipt_items

```bash
php artisan make:model GoodsReceiptItem -mfs
```

```php
Schema::create('goods_receipt_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
    $table->foreignId('purchase_order_item_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('product_variant_id')->constrained();
    $table->unsignedInteger('quantity_received');             // physically arrived
    $table->unsignedInteger('quantity_accepted');             // goes to sellable stock
    $table->unsignedInteger('quantity_damaged')->default(0);  // rejected / damaged
    $table->unsignedInteger('quantity_short')->default(0);    // ordered but did not arrive
    $table->decimal('unit_cost', 12, 4);
    $table->string('note')->nullable();
    $table->timestamps();

    // app rule: quantity_received = quantity_accepted + quantity_damaged
});
```

### D7. supplier_invoices

```bash
php artisan make:model SupplierInvoice -mfs
```

```php
Schema::create('supplier_invoices', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();                 // internal number
    $table->string('supplier_invoice_number', 60);          // supplier's own number
    $table->foreignId('supplier_id')->constrained();
    $table->foreignId('purchase_order_id')->nullable()->constrained()->nullOnDelete();
    $table->string('status', 25)->default('draft');         // draft, matching, approved, approved_with_variance,
                                                            // partially_paid, paid, cancelled
    $table->string('match_status', 20)->default('pending'); // pending, matched, variance
    $table->date('invoice_date');
    $table->date('due_date')->nullable();
    $table->decimal('subtotal', 12, 2)->default(0);
    $table->decimal('discount_total', 12, 2)->default(0);
    $table->decimal('tax_total', 12, 2)->default(0);
    $table->decimal('total', 12, 2)->default(0);
    $table->decimal('paid_total', 12, 2)->default(0);
    $table->decimal('variance_amount', 12, 2)->default(0);
    $table->foreignId('approved_by')->nullable()->constrained('users');
    $table->timestamp('approved_at')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();

    $table->unique(['supplier_id', 'supplier_invoice_number']);
    $table->index(['status', 'due_date']);
});
```

### D8. supplier_invoice_items

```bash
php artisan make:model SupplierInvoiceItem -mfs
```

```php
Schema::create('supplier_invoice_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('supplier_invoice_id')->constrained()->cascadeOnDelete();
    $table->foreignId('goods_receipt_item_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('purchase_order_item_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('product_variant_id')->constrained();
    $table->unsignedInteger('quantity');
    $table->decimal('unit_cost', 12, 4);
    $table->decimal('discount', 12, 2)->default(0);
    $table->decimal('tax_rate', 5, 2)->default(0);
    $table->decimal('line_total', 12, 2);
    $table->string('variance_note')->nullable();
    $table->timestamps();
});
```

### D9. purchase_expenses (freight etc., kept separate from item cost)

```bash
php artisan make:model PurchaseExpense -mfs
```

```php
Schema::create('purchase_expenses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('goods_receipt_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('supplier_invoice_id')->nullable()->constrained()->nullOnDelete();
    $table->string('type', 30);                      // freight, customs, handling, insurance, other
    $table->decimal('amount', 12, 2);
    $table->date('expense_date');
    $table->boolean('is_allocated')->default(false); // reserved for future "allocate to item cost"
    $table->foreignId('created_by')->constrained('users');
    $table->string('notes')->nullable();
    $table->timestamps();
});
```

### D10. supplier_returns

```bash
php artisan make:model SupplierReturn -mfs
```

```php
Schema::create('supplier_returns', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('supplier_id')->constrained();
    $table->foreignId('warehouse_id')->constrained();
    $table->foreignId('goods_receipt_id')->nullable()->constrained()->nullOnDelete();
    $table->string('status', 20)->default('draft'); // draft, approved, shipped, settled, cancelled
    $table->string('reason')->nullable();
    $table->decimal('total_value', 12, 2)->default(0); // valued at current average cost at return time
    $table->string('credit_note_number', 60)->nullable();
    $table->decimal('credit_amount', 12, 2)->nullable();
    $table->foreignId('created_by')->constrained('users');
    $table->foreignId('approved_by')->nullable()->constrained('users');
    $table->timestamp('approved_at')->nullable();
    $table->timestamp('shipped_at')->nullable();
    $table->timestamp('settled_at')->nullable();
    $table->timestamps();
});
```

### D11. supplier_return_items

```bash
php artisan make:model SupplierReturnItem -mfs
```

```php
Schema::create('supplier_return_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('supplier_return_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_variant_id')->constrained();
    $table->unsignedInteger('quantity');
    $table->decimal('unit_cost', 12, 4);   // average cost at time of return
    $table->string('reason')->nullable();
    $table->timestamps();
});
```

### D12. supplier_payments (phase 2: credit and partial payments)

```bash
php artisan make:model SupplierPayment -mfs
```

```php
Schema::create('supplier_payments', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('supplier_id')->constrained();
    $table->foreignId('payment_method_id')->constrained();
    $table->decimal('amount', 12, 2);
    $table->date('paid_at');
    $table->string('reference', 60)->nullable();
    $table->foreignId('created_by')->constrained('users');
    $table->string('notes')->nullable();
    $table->timestamps();
});
```

### D13. supplier_payment_allocations

```bash
php artisan make:model SupplierPaymentAllocation -mfs
```

```php
Schema::create('supplier_payment_allocations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('supplier_payment_id')->constrained()->cascadeOnDelete();
    $table->foreignId('supplier_invoice_id')->constrained();
    $table->decimal('amount', 12, 2);
    $table->timestamps();

    $table->unique(['supplier_payment_id', 'supplier_invoice_id']);
});
```

### D14. cost_adjustments (late invoices and cost corrections, separate dated entries)

```bash
php artisan make:model CostAdjustment -mfs
```

```php
Schema::create('cost_adjustments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_variant_id')->constrained();
    $table->foreignId('supplier_invoice_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('goods_receipt_id')->nullable()->constrained()->nullOnDelete();
    $table->decimal('old_average_cost', 12, 4);
    $table->decimal('new_average_cost', 12, 4);
    $table->integer('quantity_affected')->default(0);
    $table->decimal('adjustment_amount', 12, 2); // value difference posted as its own entry
    $table->string('reason');
    $table->foreignId('created_by')->constrained('users');
    $table->timestamp('applied_at');
    $table->timestamps();
});
```

---

# E. Customers and Sales

### E0. customers (create before sales)

```bash
php artisan make:model Customer -mfs
```

```php
Schema::create('customers', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete(); // storefront login (Fortify)
    $table->string('name');
    $table->string('phone', 30)->nullable()->unique();
    $table->string('email')->nullable();
    $table->string('gender', 10)->nullable();
    $table->date('birth_date')->nullable();
    $table->decimal('store_credit', 12, 2)->default(0);
    $table->unsignedInteger('loyalty_points')->default(0); // paid add-on
    $table->text('notes')->nullable();
    $table->timestamps();
    $table->softDeletes();
});
```

### E0b. customer_addresses

```bash
php artisan make:model CustomerAddress -mfs
```

```php
Schema::create('customer_addresses', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
    $table->string('label', 30)->nullable();       // Home, Work
    $table->string('recipient_name');
    $table->string('phone', 30);
    $table->string('governorate');
    $table->string('city');
    $table->string('address_line');
    $table->boolean('is_default')->default(false);
    $table->timestamps();
});
```

### E0c. coupons

```bash
php artisan make:model Coupon -mfs
```

```php
Schema::create('coupons', function (Blueprint $table) {
    $table->id();
    $table->string('code', 40)->unique();
    $table->string('type', 10);                        // percent, fixed
    $table->decimal('value', 12, 2);
    $table->decimal('min_order_total', 12, 2)->nullable();
    $table->decimal('max_discount', 12, 2)->nullable();
    $table->unsignedInteger('max_uses')->nullable();
    $table->unsignedInteger('used_count')->default(0);
    $table->boolean('applies_to_pos')->default(true);
    $table->boolean('applies_online')->default(true);
    $table->timestamp('starts_at')->nullable();
    $table->timestamp('ends_at')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

### E0d. cashier_shifts

```bash
php artisan make:model CashierShift -mfs
```

```php
Schema::create('cashier_shifts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('register_id')->constrained();
    $table->foreignId('user_id')->constrained();
    $table->string('status', 10)->default('open');    // open, closed
    $table->decimal('opening_cash', 12, 2)->default(0);
    $table->decimal('expected_cash', 12, 2)->nullable();
    $table->decimal('counted_cash', 12, 2)->nullable();
    $table->decimal('difference', 12, 2)->nullable(); // + over, - short
    $table->timestamp('opened_at');
    $table->timestamp('closed_at')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();

    $table->index(['register_id', 'status']);
});
```

### E1. sales (POS sales and online orders)

```bash
php artisan make:model Sale -mfs
```

```php
Schema::create('sales', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->string('channel', 10);                   // pos, online
    $table->string('status', 20)->default('draft');  // draft, held, pending, confirmed, shipped,
                                                     // completed, cancelled
    $table->string('payment_status', 20)->default('unpaid'); // unpaid, partial, paid, refunded
    $table->foreignId('branch_id')->nullable()->constrained();
    $table->foreignId('warehouse_id')->constrained();       // stock source
    $table->foreignId('register_id')->nullable()->constrained();
    $table->foreignId('cashier_shift_id')->nullable()->constrained();
    $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('user_id')->nullable()->constrained(); // cashier / staff
    $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
    $table->decimal('subtotal', 12, 2)->default(0);
    $table->decimal('discount_total', 12, 2)->default(0);
    $table->decimal('tax_total', 12, 2)->default(0);
    $table->decimal('shipping_fee', 12, 2)->default(0);
    $table->decimal('total', 12, 2)->default(0);
    $table->decimal('paid_total', 12, 2)->default(0);
    $table->timestamp('confirmed_at')->nullable();
    $table->timestamp('completed_at')->nullable();
    $table->timestamp('cancelled_at')->nullable();
    $table->foreignId('cancelled_by')->nullable()->constrained('users');
    $table->string('cancel_reason')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();

    $table->index(['channel', 'status']);
    $table->index(['branch_id', 'created_at']);
});
```

### E2. sale_items

```bash
php artisan make:model SaleItem -mfs
```

```php
Schema::create('sale_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_variant_id')->constrained();
    $table->unsignedInteger('quantity');
    $table->unsignedInteger('returned_quantity')->default(0);
    $table->decimal('unit_price', 12, 2);
    $table->decimal('unit_cost', 12, 4);            // average cost snapshot at time of sale
    $table->decimal('discount_amount', 12, 2)->default(0);
    $table->foreignId('discount_approved_by')->nullable()->constrained('users');
    $table->decimal('tax_rate', 5, 2)->default(0);
    $table->decimal('tax_amount', 12, 2)->default(0);
    $table->decimal('line_total', 12, 2);
    $table->timestamps();
});
```

> E2 is referenced by `stock_reservations` (C7). Create C7 after this.

### E3. sale_payments

```bash
php artisan make:model SalePayment -mfs
```

```php
Schema::create('sale_payments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
    $table->foreignId('payment_method_id')->constrained();
    $table->foreignId('cashier_shift_id')->nullable()->constrained();
    $table->decimal('amount', 12, 2);
    $table->string('status', 15)->default('completed'); // pending (COD / online), completed, failed, refunded
    $table->string('reference', 80)->nullable();        // card slip, gateway transaction id
    $table->timestamp('paid_at')->nullable();
    $table->timestamps();
});
```

### E4. shipping_zones

```bash
php artisan make:model ShippingZone -mfs
```

```php
Schema::create('shipping_zones', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->json('governorates')->nullable();
    $table->decimal('fee', 12, 2);
    $table->decimal('free_shipping_over', 12, 2)->nullable();
    $table->unsignedSmallInteger('estimated_days')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

### E5. sale_shipments

```bash
php artisan make:model SaleShipment -mfs
```

```php
Schema::create('sale_shipments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
    $table->foreignId('shipping_zone_id')->nullable()->constrained()->nullOnDelete();
    $table->string('recipient_name');                // address snapshot, not a live link
    $table->string('phone', 30);
    $table->string('governorate');
    $table->string('city');
    $table->string('address_line');
    $table->string('courier')->nullable();
    $table->string('tracking_number', 80)->nullable();
    $table->decimal('fee', 12, 2)->default(0);
    $table->decimal('cod_amount', 12, 2)->default(0);
    $table->string('status', 15)->default('pending'); // pending, packed, shipped, delivered, failed, returned
    $table->timestamp('shipped_at')->nullable();
    $table->timestamp('delivered_at')->nullable();
    $table->timestamps();
});
```

### E6. sale_returns (returns and exchanges)

```bash
php artisan make:model SaleReturn -mfs
```

```php
Schema::create('sale_returns', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('sale_id')->constrained();
    $table->foreignId('branch_id')->nullable()->constrained();
    $table->foreignId('warehouse_id')->constrained();           // where returned goods land
    $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('cashier_shift_id')->nullable()->constrained();
    $table->string('type', 10);                                 // return, exchange
    $table->string('status', 15)->default('completed');         // pending, approved, completed, rejected
    $table->string('refund_method', 15)->nullable();            // cash, card, store_credit, none
    $table->decimal('return_total', 12, 2)->default(0);
    $table->decimal('refund_total', 12, 2)->default(0);
    $table->decimal('exchange_difference', 12, 2)->default(0);  // + customer pays, - refunded
    $table->foreignId('exchange_sale_id')->nullable()->constrained('sales')->nullOnDelete();
    $table->string('reason_code', 30)->nullable();              // wrong_size, defect, changed_mind ...
    $table->foreignId('created_by')->constrained('users');
    $table->foreignId('approved_by')->nullable()->constrained('users');
    $table->text('notes')->nullable();
    $table->timestamps();
});
```

### E7. sale_return_items

```bash
php artisan make:model SaleReturnItem -mfs
```

```php
Schema::create('sale_return_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('sale_return_id')->constrained()->cascadeOnDelete();
    $table->foreignId('sale_item_id')->constrained();
    $table->foreignId('product_variant_id')->constrained();
    $table->unsignedInteger('quantity');
    $table->decimal('unit_price', 12, 2);
    $table->decimal('unit_cost', 12, 4);               // cost of the original sale
    $table->string('condition', 15)->default('resellable'); // resellable, damaged
    $table->boolean('restock')->default(true);
    $table->string('reason_code', 30)->nullable();
    $table->timestamps();
});
```

### E8. daily_closings

```bash
php artisan make:model DailyClosing -mfs
```

```php
Schema::create('daily_closings', function (Blueprint $table) {
    $table->id();
    $table->foreignId('branch_id')->constrained();
    $table->date('business_date');
    $table->string('status', 10)->default('open');     // open, closed
    $table->decimal('total_sales', 12, 2)->default(0);
    $table->decimal('total_returns', 12, 2)->default(0);
    $table->decimal('cash_expected', 12, 2)->default(0);
    $table->decimal('cash_counted', 12, 2)->nullable();
    $table->decimal('difference', 12, 2)->nullable();
    $table->foreignId('closed_by')->nullable()->constrained('users');
    $table->timestamp('closed_at')->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();

    $table->unique(['branch_id', 'business_date']);
});
```

---

# F. Additions (phase 2 and phase 3)

> These tables extend the schema after E. F2 to F7 are `Schema::table` migrations on tables that
> already exist (or are created earlier in the run order), so the original create blocks stay intact.
>
> **Egyptian e-invoicing fields are intentionally absent.** They will be added only after the
> requirements design is approved (open decision 6 in `features.md`).

### F1. tax_rates

```bash
php artisan make:model TaxRate -mfs
```

```php
Schema::create('tax_rates', function (Blueprint $table) {
    $table->id();
    $table->string('name', 60);                       // VAT 14%, Zero rated ...
    $table->string('code', 20)->unique();             // VAT14, ZERO
    $table->decimal('rate', 5, 2);                    // percentage: 14.00
    $table->boolean('is_inclusive')->default(false);  // price already includes this tax
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});
```

### F2. add tax_rate_id and compare_at_price to products (alter)

```bash
php artisan make:migration add_tax_rate_id_and_compare_at_price_to_products_table
```

```php
Schema::table('products', function (Blueprint $table) {
    $table->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
    $table->decimal('compare_at_price', 12, 2)->nullable(); // strike-through / was price
});
```

> `products.tax_rate` stays as a denormalised snapshot; `tax_rate_id` is the source when present.

### F3. add compare_at_price to product_variants (alter)

```bash
php artisan make:migration add_compare_at_price_to_product_variants_table
```

```php
Schema::table('product_variants', function (Blueprint $table) {
    $table->decimal('compare_at_price', 12, 2)->nullable(); // null = no strike-through price
});
```

### F4. add tax_rate_id to sale_items (alter)

```bash
php artisan make:migration add_tax_rate_id_to_sale_items_table
```

```php
Schema::table('sale_items', function (Blueprint $table) {
    $table->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
    // tax_rate and tax_amount stay as snapshots of the rate used at sale time.
});
```

### F5. add tax_rate_id to purchase_order_items (alter)

```bash
php artisan make:migration add_tax_rate_id_to_purchase_order_items_table
```

```php
Schema::table('purchase_order_items', function (Blueprint $table) {
    $table->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
    // tax_rate stays as a snapshot for the ordered line.
});
```

### F6. add tax_rate_id to supplier_invoice_items (alter)

```bash
php artisan make:migration add_tax_rate_id_to_supplier_invoice_items_table
```

```php
Schema::table('supplier_invoice_items', function (Blueprint $table) {
    $table->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
    // tax_rate stays as a snapshot for the invoiced line.
});
```

### F7. add credit_limit and balance to customers (alter)

```bash
php artisan make:migration add_credit_fields_to_customers_table
```

```php
Schema::table('customers', function (Blueprint $table) {
    $table->decimal('credit_limit', 12, 2)->default(0);
    $table->decimal('balance', 12, 2)->default(0); // outstanding receivables, written only by CustomerCreditService
});
```

### F8. customer_receivables

```bash
php artisan make:model CustomerReceivable -mfs
```

```php
Schema::create('customer_receivables', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('customer_id')->constrained();
    $table->foreignId('sale_id')->nullable()->unique()->constrained()->nullOnDelete(); // one per credit sale
    $table->string('status', 20)->default('open'); // open, partial, paid, written_off
    $table->decimal('amount', 12, 2);
    $table->decimal('paid_amount', 12, 2)->default(0);
    $table->decimal('written_off_amount', 12, 2)->default(0);
    $table->date('due_date')->nullable();
    $table->timestamp('settled_at')->nullable();
    $table->foreignId('created_by')->constrained('users');
    $table->string('notes')->nullable();
    $table->timestamps();

    $table->index(['customer_id', 'status']);
    $table->index(['status', 'due_date']);
});
```

### F9. customer_payments

```bash
php artisan make:model CustomerPayment -mfs
```

```php
Schema::create('customer_payments', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('customer_id')->constrained();
    $table->foreignId('payment_method_id')->constrained();
    $table->foreignId('cashier_shift_id')->nullable()->constrained(); // cash receipts taken at POS
    $table->decimal('amount', 12, 2);
    $table->timestamp('paid_at');
    $table->string('reference', 60)->nullable();
    $table->foreignId('created_by')->constrained('users');
    $table->string('notes')->nullable();
    $table->timestamps();
});
```

### F10. customer_payment_allocations

```bash
php artisan make:model CustomerPaymentAllocation -mfs
```

```php
Schema::create('customer_payment_allocations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_payment_id')->constrained()->cascadeOnDelete();
    $table->foreignId('customer_receivable_id')->constrained();
    $table->decimal('amount', 12, 2);
    $table->timestamps();

    $table->unique(['customer_payment_id', 'customer_receivable_id']);
});
```

### F11. expense_categories

```bash
php artisan make:model ExpenseCategory -mfs
```

```php
Schema::create('expense_categories', function (Blueprint $table) {
    $table->id();
    $table->string('name', 60);
    $table->string('code', 20)->unique();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
});
```

### F12. expenses

```bash
php artisan make:model Expense -mfs
```

```php
Schema::create('expenses', function (Blueprint $table) {
    $table->id();
    $table->string('number', 30)->unique();
    $table->foreignId('branch_id')->constrained();
    $table->foreignId('expense_category_id')->constrained();
    $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
    $table->foreignId('cashier_shift_id')->nullable()->constrained(); // set when paid from a till
    $table->decimal('amount', 12, 2);
    $table->date('expense_date');
    $table->string('reference', 60)->nullable();
    $table->foreignId('created_by')->constrained('users');
    $table->string('notes')->nullable();
    $table->timestamps();

    $table->index(['branch_id', 'expense_date']);
    $table->index('expense_category_id');
    // The receipt image is a Media Library file on the model, not a column.
});
```

### F13. cash_movements

```bash
php artisan make:model CashMovement -mfs
```

```php
Schema::create('cash_movements', function (Blueprint $table) {
    $table->id();
    $table->foreignId('cashier_shift_id')->constrained()->cascadeOnDelete();
    $table->string('type', 10);              // in, out
    $table->decimal('amount', 12, 2);
    $table->string('reason');
    $table->foreignId('user_id')->constrained();
    $table->timestamp('occurred_at');
    $table->timestamps();

    $table->index(['cashier_shift_id', 'occurred_at']);
});
```

### F14. content_pages

```bash
php artisan make:model ContentPage -mfs
```

```php
Schema::create('content_pages', function (Blueprint $table) {
    $table->id();
    $table->string('slug', 120)->unique();            // about, shipping-returns, size-guide ...
    $table->string('title');
    $table->longText('body');
    $table->string('meta_title')->nullable();
    $table->string('meta_description')->nullable();
    $table->boolean('is_published')->default(false);
    $table->timestamp('published_at')->nullable();
    $table->timestamps();
    $table->softDeletes();
});
```

### F15. banners

```bash
php artisan make:model Banner -mfs
```

```php
Schema::create('banners', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->string('placement', 30)->default('home_hero'); // home_hero, home_campaign, category_banner
    $table->string('url', 500)->nullable();
    $table->unsignedInteger('sort_order')->default(0);
    $table->boolean('is_active')->default(true);
    $table->timestamp('starts_at')->nullable();
    $table->timestamp('ends_at')->nullable();
    $table->timestamps();
    $table->softDeletes();

    $table->index(['placement', 'is_active', 'sort_order']);
    // The image is a Media Library file on the model, not a column.
});
```

### F16. newsletter_subscribers

```bash
php artisan make:model NewsletterSubscriber -mfs
```

```php
Schema::create('newsletter_subscribers', function (Blueprint $table) {
    $table->id();
    $table->string('email')->unique();
    $table->string('locale', 5)->default('ar');
    $table->boolean('is_active')->default(true);
    $table->timestamp('subscribed_at');
    $table->timestamp('unsubscribed_at')->nullable();
    $table->timestamps();
});
```

### F17. wishlist_items

```bash
php artisan make:model WishlistItem -mfs
```

```php
Schema::create('wishlist_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
    $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
    $table->timestamps();

    $table->unique(['customer_id', 'product_variant_id']);
});
```

> Guests keep their wishlist in the browser. Rows exist only for logged-in customers and are merged on login.

### F18. back_in_stock_requests

```bash
php artisan make:model BackInStockRequest -mfs
```

```php
Schema::create('back_in_stock_requests', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
    $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
    $table->string('email')->nullable();
    $table->string('phone', 30)->nullable();
    $table->timestamp('notified_at')->nullable();
    $table->timestamps();

    $table->index(['product_variant_id', 'notified_at']);
    // App rule: at least one of email or phone is present.
});
```

---

# Recommended run order

1. Foundation: A1, A2, A3, A4, A5, A6, A7, A8
2. Catalog: B1 to B9
3. Inventory: C1 to C6 (**skip C7 for now**)
4. Purchasing: D1 to D14
5. Sales: E0, E0b, E0c, E0d, E1, E2, E3, E4, E5, E6, E7, E8
6. Then **C7 `stock_reservations`** (needs `sale_items`)
7. Additions: F1 to F18 (tax, customer credit, expenses, storefront, compare-at-price)

# Key relationships (summary)

- `Product` hasMany `ProductVariant`. A variant belongsTo `Color` and `Size`, and hasMany `ProductBarcode` and `StockLevel`.
- `StockLevel` is the current balance. `StockMovement` is the immutable history and the source of truth for audits.
- `PurchaseOrder` hasMany items. `GoodsReceipt` (optionally linked to a PO) posts stock and updates `average_cost`. `SupplierInvoice` items link back to receipt items for three-way matching.
- `Sale` hasMany `SaleItem`, `SalePayment`, optional `SaleShipment`. `StockReservation` attaches to `SaleItem` for online orders.
- `SaleReturn` links to `Sale` and `SaleItem`. An exchange links to the new `Sale` via `exchange_sale_id`.
