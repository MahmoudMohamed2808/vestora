# Implementation Prompts for the AI Coding Agent

Use these prompts one at a time, in order, with an agentic coding tool (Claude Code or similar) opened inside the project folder.

## How to use this file

1. Put the design files in the project, for example in `docs/`: `features.md`, `schema.md`, `models.md`, `services.md`, `filament-resources.md`, `public-pages.md`.
2. Paste **Prompt 0** into `CLAUDE.md` at the project root (so every session reads it).
3. Run the prompts in order. **One prompt per session or per step.** Do not merge them.
4. After each prompt: run the tests, review the diff, `git commit`, then move on.
5. If the agent reports a conflict between files or a missing decision, answer it. Do not tell it to "just decide".
6. Replace the `{{PLACEHOLDERS}}` before sending (stack choice, and so on).

Every prompt ends with a **Done when** list. If the agent cannot meet it, it must stop and say why.

---

## Prompt 0: Project rules (paste into CLAUDE.md)

```
You are building a multi-branch clothing retail ERP in Laravel 13.

Stack: PHP Laravel 13, official Livewire starter kit (Livewire 4 + Flux + Fortify),
Filament v5 for the admin panel, spatie/laravel-medialibrary, spatie/laravel-tags
(with their Filament plugins), spatie/laravel-permission (+ Filament Shield),
spatie/laravel-activitylog, Pest for tests.

Source of truth (read before coding, never contradict): docs/features.md, docs/schema.md,
docs/models.md, docs/services.md, docs/filament-resources.md, docs/public-pages.md.

Rules:
1. Do not guess library APIs. Laravel 13 and Filament v5 differ from older versions: check the
   installed version and its documentation before using any API. If unsure, say so.
2. Follow the files exactly: table and column names, enum values, service method names and
   responsibilities. If something is wrong or missing, STOP and ask, do not silently change it.
3. Business logic lives only in services (app/Services). Controllers, Filament actions, jobs and
   commands call services. Models hold relations, casts, scopes, accessors, nothing else.
4. Only StockService writes stock_levels and stock_movements. Only CostingService writes
   product_variants.average_cost and cost_adjustments.
5. Every public mutating service method runs in DB::transaction(), re-checks state inside it,
   and uses lockForUpdate() on stock rows in a consistent order.
6. Status changes go through enum::canTransitionTo(); invalid ones throw
   InvalidStatusTransitionException.
7. Posted documents are immutable. Corrections are new documents or cost adjustments.
8. Money is decimal (never float math on stored values: use bcmath or integer cents inside
   calculations), quantities are integers.
9. Write Pest tests for every service method that changes data. Tests must pass before you finish.
10. Run Pint and the test suite before reporting done. Report what you ran and the results.
11. Keep changes small and scoped to the current prompt. No unrelated refactors.
12. When finished, summarize: files created, decisions you had to make, anything skipped.
```

---

## Phase A: Foundation

### Prompt 1: Scaffolding and packages

```
Goal: create the project skeleton.

Tasks:
- Use the installed Laravel 13 app with the official Livewire starter kit (Livewire 4 + Flux, Fortify).
- Install and configure: Filament v5 (admin panel at /admin), spatie/laravel-medialibrary,
  spatie/laravel-tags, their Filament plugins, spatie/laravel-permission, Filament Shield,
  spatie/laravel-activitylog, Pest, Larastan, Pint.
- Set up .env.example, MySQL (or PostgreSQL: {{DB}}) config, queue = database, cache = database,
  timezone Africa/Cairo, locales ar and en.
- Put the six design files into docs/.
- Make `composer test`, `composer lint` and `composer analyse` scripts.

Done when: the app boots, /login and /admin load, tests run green, packages are listed in
composer.json, and a short README explains local setup.
```

### Prompt 2: Enums

```
Read docs/models.md section 0 (Enums).

Tasks:
- Create every enum listed, as string-backed enums in app/Enums, with the exact case values.
- For every status enum (the ones with workflow), implement allowedTransitions() and
  canTransitionTo() using the rules in docs/features.md and docs/services.md. Propose
  transitions for any enum where the file does not state them, and list them in your summary.
- Implement getLabel() (translation keys) and getColor() for Filament on all status enums.
- Add lang files (ar, en) with the labels.
- Add unit tests for every transition matrix.

Done when: all enums exist, tests cover each allowed and each forbidden transition.
```

### Prompt 3: Migrations, foundation and catalog

```
Read docs/schema.md sections A and B.

Tasks:
- Create migrations in the exact order of the file, using the given columns, types, defaults,
  indexes and foreign keys. Use the artisan commands shown in the file.
- Alter the users table as described in A3.
- Do not add columns the file does not have.

Done when: `php artisan migrate:fresh` succeeds, and a schema test confirms the tables and
key unique indexes (product_variants unique product/color/size, product_barcodes.barcode unique,
branches.code unique).
```

### Prompt 4: Migrations, inventory and purchasing

```
Read docs/schema.md sections C and D, and the "Recommended run order" at the end.

Tasks:
- Create migrations for inventory (C1 to C6) and purchasing (D1 to D14) in the file's order.
- Do NOT create stock_reservations (C7) yet.

Done when: migrate:fresh succeeds and a test confirms the unique index on
stock_levels (variant, warehouse) and the foreign keys exist.
```

### Prompt 5: Migrations, sales, then stock_reservations

```
Read docs/schema.md section E and the run order.

Tasks:
- Create migrations for E0 through E8, then C7 stock_reservations (it references sale_items).

Done when: migrate:fresh succeeds with ALL tables from docs/schema.md present. List any
difference between the migrated database and the file.
```

### Prompt 6: Models, factories, seeders

```
Read docs/models.md and docs/schema.md.

Tasks:
- Fill every model with exactly what is in docs/models.md (traits, casts, relationships,
  scopes, accessors). Add the model additions listed in docs/filament-resources.md section 12.
- Implement realistic factories for every model. Factories must produce valid, consistent data
  (a variant belongs to a product whose size group contains its size).
- Seeders: PaymentMethodSeeder, AddonSeeder (keys: ecommerce, loyalty, advanced_reports, api),
  SizeGroupSeeder (letter sizes, kids numeric, shoes), ColorSeeder, CategorySeeder
  (Men/Women/Kids with sub-categories), RolesAndPermissionsSeeder (stub for now), and a
  DemoSeeder that builds 2 branches, 4 warehouses, 20 products with variants and barcodes,
  suppliers, and opening stock.
- Do not create any business logic in models.

Done when: `php artisan migrate:fresh --seed` works, each relationship has a test proving it
returns the right model, and StockMovement update/delete throws.
```

### Prompt 7: Provider, facades, config

```
Read docs/services.md sections 4, 5 and 6.

Tasks:
- Create ErpServiceProvider as shown (singletons, facade aliases, morph map, Model::unguard,
  shouldBeStrict outside production) and register it in bootstrap/providers.php.
- Create config/erp.php as shown.
- Create the 17 Facade classes with @method docblocks.
- Create empty service classes with the exact constructor dependencies and method signatures
  from the file (bodies throw a clear "not implemented" exception for now).
- Create the exception classes.

Done when: the app boots, `Stock::available(...)` resolves to StockService through the
facade, and a test asserts every facade resolves its service.
```

---

## Phase B: Services (one prompt per area, always with tests)

### Prompt 8: DocumentNumberService and AddonService

```
Implement DocumentNumberService and AddonService exactly as specified in docs/services.md.

Requirements:
- DocNumber::next() is unique and gap-free per (type, branch, year) under concurrency.
  Add a test that runs it in parallel (or simulated with transactions) and asserts no duplicates.
- Addons cached, cache cleared on enable/disable, expires_at respected.

Done when: tests pass, including the concurrency and expiry cases.
```

### Prompt 9: CatalogService

```
Implement CatalogService from docs/services.md.

Requirements:
- createProductWithVariants builds the color x size grid, validates sizes belong to the
  product's size group, generates SKUs (CODE-COLORCODE-SIZE) and an internal EAN-13 barcode
  with a valid check digit.
- syncVariants never hard-deletes a variant that has stock movements or sales; deactivates it.
- findByBarcode is a single indexed query.
- importFromSpreadsheet: validate rows, return created/updated/errors, run in a transaction per
  product, never partially import one product.

Done when: tests cover grid creation, SKU uniqueness, barcode check digit, safe deactivation,
and import with bad rows.
```

### Prompt 10: StockService (critical)

```
Implement StockService from docs/services.md. This is the most critical class.

Requirements:
- available, availableAtBranch, availableOnline, increase, decrease, markDamaged, adjustTo,
  assertAvailable, reserve, release, fulfillReservation, releaseExpired.
- Every change writes a StockMovement with signed quantity and balance_after.
- decrease() locks the row (lockForUpdate), throws InsufficientStockException when
  available < qty, and never lets on_hand go negative unless allowNegative is true.
- Reservations affect `reserved` only; fulfillReservation reduces both reserved and on_hand in one step.
- Lock order is by variant id then warehouse id when several rows are touched.

Tests (must include):
- Normal flows, insufficient stock, reservation and release, expiry job.
- Two concurrent decreases of the last unit: exactly one succeeds.
- Ledger sum of movements equals on_hand for every row after a random sequence of operations.

Done when: all tests pass including the concurrency and ledger-consistency tests.
```

### Prompt 11: CostingService

```
Implement CostingService from docs/services.md.

Requirements:
- applyReceipt uses the company-wide moving weighted average, called BEFORE stock increases.
- currentCost, adjust (creates CostAdjustment, never touches old sales), stockValue.
- Transfers never change the average.

Tests must include the worked example from docs/features.md (10 @ 200 then 10 @ 240 = 220),
zero existing stock, fractional costs with 4-decimal rounding, and adjust().

Done when: tests pass and rounding behavior is documented in the class docblock.
```

### Prompt 12: PurchasingService and ReceivingService

```
Implement PurchasingService and ReceivingService from docs/services.md.

Requirements:
- Purchase request and order flows with status guards and approval thresholds from config/erp.php.
- quickPurchase simplified path (permission required).
- Receiving: received = accepted + damaged, shortage derived, post() performs, in this order:
  CostingService::applyReceipt, StockService::increase, damaged balance, update PO item
  quantities, update PO status. Posted receipts are immutable.
- close() on a PO forces every remaining quantity to have a recorded outcome.

Tests: full receive, partial receive in two receipts, damaged items, shortage, over-receipt
rejected, cancel after posting rejected, weighted average after two receipts.

Done when: tests pass.
```

### Prompt 13: SupplierBillingService and SupplierReturnService

```
Implement SupplierBillingService and SupplierReturnService from docs/services.md.

Requirements:
- Invoice creation, three-way match with tolerance from config, approve / approve with
  variance (reason and permission), late cost adjustment as a separate dated entry.
- Expenses kept separate from item cost.
- Payments and allocations (phase 2): cannot exceed outstanding or unallocated amounts.
- refreshSupplierBalance = invoices - payments - settled returns. Aging buckets.
- Supplier returns valued at the CURRENT average cost, stock decreased on ship,
  settlement reduces the supplier balance.

Tests: matched, variance within and beyond tolerance, late invoice with different cost,
partial payment allocations, return valuation after the average changed.

Done when: tests pass.
```

### Prompt 14: TransferService and StocktakeService

```
Implement TransferService and StocktakeService from docs/services.md.

Requirements:
- Transfer: draft, approve, send (decrease source), receive (increase destination, damaged
  separately), discrepancy recorded, never double-added or lost. Average cost unchanged.
- Stocktake: full and partial scope, snapshot, counting, review, approval needs a reason for
  every non-zero variance, adjustments through StockService::adjustTo.
  Handle movements that happened after the snapshot.

Tests: transfer with shortage and damage, stocktake with variances, approval blocked without reasons.

Done when: tests pass.
```

### Prompt 15: PricingService, SalesService, ShiftService

```
Implement PricingService, SalesService and ShiftService from docs/services.md.

Requirements:
- Price resolution, line discounts with role limits and approver, coupons (validated on apply,
  counted on confirm), totals calculation.
- Checkout: single transaction, re-check availability, snapshot unit_cost, create payments tied
  to the open shift, decrease stock, mark completed. Blocked sale when stock is insufficient.
- Hold/resume, cancel with reason and same-day rule.
- Shifts: one open shift per register, expectedCash, close with difference, daily closing
  requires all shifts closed.

Tests: split payments, coupon edge cases, discount above limit, checkout failing halfway rolls
back everything, shift cash difference.

Done when: tests pass.
```

### Prompt 16: OrderService and SaleReturnService

```
Implement OrderService and SaleReturnService from docs/services.md.

Requirements:
- Online order: place (no stock effect), confirm (reserve with expiry, chosen warehouse),
  ship (fulfill reservations, cost snapshot, shipment), deliver, fail, cancel (release), extend.
- Returns: returnable quantity validation, restock vs damaged, refund via cash/card/store
  credit, exchange creates the new sale in one transaction, uses the ORIGINAL unit_cost.
- Add requestFromCustomer() for customer-initiated pending returns.

Tests: reservation expiry then cancel, concurrent last-unit order, partial return then second
return exceeding quantity, exchange with price difference both directions.

Done when: tests pass.
```

### Prompt 17: ReportService

```
Implement ReportService from docs/services.md.

Requirements: read-only, uses aggregate queries (no N+1), respects date range and branch,
net of returns, gross profit from sale_items snapshot cost.
Add composite indexes via a new migration only if explain plans show they are needed
(and say which).

Tests: seeded dataset with known expected figures.

Done when: tests pass and each method has a documented definition of its numbers.
```

### Prompt 18: Policies, permissions, roles

```
Read docs/filament-resources.md section 11 (custom permissions).

Tasks:
- Generate policies for every model. Use Filament Shield for CRUD permissions.
- Add the custom permissions listed. Services must re-check them (Gate::authorize) on
  approvals and sensitive actions.
- RolesAndPermissionsSeeder: super-admin, owner, branch-manager, cashier, purchaser,
  purchasing-manager, warehouse-keeper, online-orders-clerk, with sensible permission sets.
- Branch scoping helper: a reusable scope/trait so non-company-wide roles only see their branch.

Tests: cashier cannot approve a PO, branch manager cannot see another branch's sales,
discount approval flow.

Done when: tests pass and a permission matrix (role x permission) is written to docs/permissions.md.
```

---

## Phase C: Filament admin

### Prompt 19: Panel setup and Catalog group

```
Read docs/filament-resources.md sections 2, 11 and 12.

Tasks:
- Configure the admin panel: navigation groups, Arabic RTL support, branding, global search,
  database notifications, Shield.
- Build the Catalog group: ProductResource (with Variants, Suppliers, Stock Levels relation
  managers, Variant Matrix page, import page, media and tags), ProductVariantResource,
  CategoryResource (+ tree), Brand, Color, SizeGroup (+ Sizes manager), TagResource.
- All actions call services, never write models directly.
- Use the Filament version's generated structure and APIs; check the docs.

Done when: each resource has a feature test (list, create, validation, one custom action),
and you list every custom action you implemented next to the ones in the file.
```

### Prompt 20: Inventory group

```
Read docs/filament-resources.md section 3.

Build StockLevelResource, StockMovementResource, StockTransferResource (Receive Transfer page),
StocktakeResource (Count Sheet and Variance Review pages), StockReservationResource,
WarehouseResource, with all actions, tabs and filters listed.

Rules: ledger and balances are read-only, every action uses the matching service, reasons are
mandatory where the file says so, branch scoping applied.

Done when: feature tests cover the full transfer flow and the stocktake flow through Filament.
```

### Prompt 21: Purchasing group

```
Read docs/filament-resources.md section 4.

Build Supplier (Statement page), PurchaseRequest (+ Reorder Suggestions page), PurchaseOrder
(+ Quick Purchase), GoodsReceipt (Inspect & Post page), SupplierInvoice (Three-Way Match page),
SupplierReturn, SupplierPayment, PurchaseExpense, CostAdjustment, with relation managers,
actions, tabs and PDF prints (choose and install a PDF package, say which).

Done when: a feature test runs request -> PO -> receipt -> invoice -> payment end to end.
```

### Prompt 22: Sales group

```
Read docs/filament-resources.md section 5.

Build SaleResource (read-mostly), OnlineOrderResource (+ Fulfillment Queue, packing slip,
shipping label; gated by the ecommerce add-on), SaleReturnResource (+ Return & Exchange
Wizard), CustomerResource, CouponResource, CashierShiftResource, DailyClosingResource (+ Close Day).

Done when: feature tests cover confirm -> ship -> deliver for an online order, a return and an
exchange, closing a shift and closing a day.
```

### Prompt 23: Reports, tools, organization, settings, dashboard

```
Read docs/filament-resources.md sections 6 to 10.

Build all report pages, Barcode Label Printing, Import Center, Opening Balance Import,
Bulk Price Update, Branch/Register/User/Role resources, Payment Method / Shipping Zone /
Document Sequence / Addon resources, Company Settings (use spatie/laravel-settings and say so),
Activity Log, and the role-aware Dashboard with the listed widgets.

Done when: each page loads for its allowed roles, is forbidden for others (tests), and
exports work.
```

---

## Phase D: Public-facing pages

### Prompt 24: POS app

```
Read docs/public-pages.md section 6.

Build the staff-only POS under /pos with Livewire 4 + Flux: shift open/close, sell
screen, held sales, sales lookup/receipt reprint, returns, stock lookup.
Include the listed tweaks (focused barcode input, shortcuts, split payment, manager approval
for large discounts, connection banner that disables checkout offline, thermal-width receipt).

Rules: controllers call services only. No business rules in the frontend beyond display.
Role and branch protection on every route.

Done when: feature tests for the sell flow, hold/resume, and return flow pass, and a browser
test (Pest browser or Playwright) completes a full sale by scanning a barcode.
```

### Prompt 25: Storefront

```
Read docs/public-pages.md sections 1 to 3 and 8. Payments = {{COD only | COD + provider X}}.

Build the storefront (all routes gated by Addons::enabled('ecommerce')): layout with mega menu
and drawer cart, home, listing and collections with filters, product detail with all listed
tweaks, search, cart, checkout (guest, COD, live shipping fee, stock re-check, idempotency key),
confirmation (signed URL), order tracking, stores, content pages.

Rules: never expose cost or margin in props, batch availability queries (no N+1), throttle
public endpoints, Arabic RTL and English, SEO metadata and product JSON-LD.

Done when: feature tests cover checkout with insufficient stock, double submit, and tracking
by number + phone, and a browser test completes a COD order.
```

### Prompt 26: Authentication and customer account

```
Read docs/public-pages.md sections 4 and 5.

Tasks: customize the Fortify pages as listed (email or phone login, role-based redirect, guest
order linking on register), build the account pages (orders, order detail, reorder, return
request, addresses, profile, security, rewards behind the loyalty add-on).

Done when: feature tests cover login by phone, redirect by role, reorder with a missing
item, and a customer return request creating a pending SaleReturn.
```

---

## Phase E: Hardening

### Prompt 27: Review and hardening

```
Review the whole codebase against docs/ and docs/permissions.md. Do not add features.

Check and fix:
- Any place that writes stock or average_cost outside StockService/CostingService.
- Any mutating method not in a transaction, or missing authorization.
- N+1 queries on every Filament table and storefront page (use strict mode output).
- Missing indexes for slow queries.
- Mass-assignment risks (anything passing request()->all()).
- Public props that leak cost, margin or other customers' data.
- Posted documents that can still be edited or deleted.

Output a findings table (severity, file, issue, fix) and fix everything high and medium.
Run the full suite, Pint and Larastan.

Done when: suite and static analysis are green and the findings table is committed in docs/review.md.
```

---

## Optional prompts for the missing items

Send these after you decide and update the schema docs first (add the new tables to `schema.md`).

### Prompt X1: Operating expenses and cash movements

```
Add: expense_categories, expenses (branch, category, amount, date, payment method, attachment via
Media Library), cash_movements (shift, type in/out, amount, reason). Add ExpenseService and wire
cash movements into ShiftService::expectedCash. Add Filament resources and a Profit & Loss
report (gross profit minus expenses). Update docs and tests.
```

### Prompt X2: Customer credit sales

```
Add customer credit: credit_limit and balance on customers, customer_invoices/receipts or
sale payment type "credit", CustomerLedgerService, aging report, Filament actions to collect
payments. Block checkout when the limit is exceeded unless a permissioned override is used.
Update docs and tests.
```

### Prompt X3: Egyptian tax and e-invoicing

```
Design first, no code: read the current Egyptian Tax Authority e-invoice requirements, list
the data fields, signing and submission flow, then propose the schema, service and Filament
changes in docs/e-invoicing.md for my approval. Implement only after I approve.
```

### Prompt X4: Deployment per client

```
Create a deployment kit: Docker or provisioning scripts, per-client .env template, backup
schedule with restore test, update procedure (maintenance mode, migrate, cache), license check
against the addons table, and a client onboarding checklist in docs/deployment.md.
```

---

## Tips for getting good results

- Keep prompts as written. They tell the agent what to read, what to build, and how to prove it works.
- If a prompt is too big for one session, tell the agent to split it and do the first part only.
- After the services phase, ask for a second, independent review session on `StockService`, `CostingService` and `ReceivingService` before building any UI on top.
- Commit after every prompt so you can roll back.
- Never skip the **Done when** checks.
