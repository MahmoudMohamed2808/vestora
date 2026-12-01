# Clothing Retail ERP: Final Feature List (v1 Draft)

Target: large clothing retailers with multiple branches and warehouses.
Delivery: hosted web app, one independent installation per client.
Channels: in-store POS and e-commerce.
Scope: professional, full-featured system delivered in phases.

Legend: **[Decided]** = agreed in discussion, **[Proposed]** = suggested, still open for your approval.

---

## 0. Technical Stack

| Concern | Choice |
|---|---|
| Framework | Laravel 13 (PHP) |
| Auth and frontend starter | Official Livewire starter kit (Livewire 4 + Flux) with Fortify (login, registration, 2FA, password reset, email verification, profile) |
| Admin / back office | Filament v5 |
| Files and images | spatie/laravel-medialibrary (+ Filament plugin) |
| Tags | spatie/laravel-tags (+ Filament plugin) |

**Proposed surface split**
- **Filament:** back office (products, purchasing, inventory, suppliers, reports, settings, users and roles).
- **Livewire app:** POS screen (fast, keyboard and barcode-scanner friendly) and the online storefront with customer accounts.

---

## 1. Product Catalog **[Decided]**

- Categories and departments: Men, Women, Kids, extensible with new departments and categories.
- Product model with shared data (name, description, brand, category, season, supplier(s)).
- Variants per color and size, each with independent stock.
- Default price per model, with optional price override per variant.
- Unique barcode per variant (color + size combination).
- Support for supplier barcodes and internally generated barcodes **[Proposed: multiple barcodes per variant]**.
- Size systems: letter sizes (S/M/L/XL), numeric sizes (kids, shoes), extensible.
- Quantity-based tracking per variant (no per-piece serial numbers).
- Images via Media Library (product-level and per-color images).
- Tags (spatie/laravel-tags) for season, style, material, campaign, and so on.
- Barcode label printing.
- Bulk import and export (Excel/CSV).

## 2. Inventory **[Decided]**

- Multiple branches, each with one or more warehouses, plus a main warehouse.
- Stock per variant per warehouse, aggregated per branch and company.
- Three quantities: **On hand**, **Reserved**, **Available to sell** (on hand minus reserved, minus damaged or unsellable).
- Every stock movement is auditable: item, source, destination, quantity, time, responsible user, reference document.
- **Transfers:** Draft, then Approved, then Sent, then Received. Stock in transit is tracked separately. Receiving records actual quantity, shortage, and damage.
- **Stocktake:** full and partial (by variant or category). Variances need review and approval with a recorded reason, and are never auto-applied.
- **Selling at zero stock is blocked.** The check happens at sale time, not only when the POS opens.
- Low-stock alerts and reorder levels **[Proposed]**.
- Damaged and unsellable stock handling.

## 3. Purchasing and Suppliers **[Decided]**

**Document flow:** Purchase request, then request approval, then Purchase Order, then Goods Receipt and inspection, then Supplier Invoice, then stock and payable update.

- Simplified path for small purchases, controlled by permissions.
- Three distinct numbers per line: **Ordered**, **Received**, **Accepted for sale**. Shortages and damaged items are recorded separately. A PO is not closed until every remaining quantity has an outcome.
- Partial receiving.
- **Costing: moving weighted average**, recalculated on each approved receipt **[Proposed: calculated company-wide, so transfers carry cost without changing it]**.
- Freight and direct purchase expenses recorded **separately** from item cost. The data model leaves room to allocate them onto item cost later.
- **Three-way matching** (PO, receipt, invoice) before invoice approval, with tolerance-based approval for small differences within permission limits.
- Past invoices and costs are never silently edited. Late adjustments are posted as separate dated adjustment entries.
- **Supplier returns:** request, then approval, then shipping, then credit note or settlement. **[Proposed: returns are valued at the current average cost at return time.]**
- Supplier profile: contact data, supplied items, payment terms, balance, invoices, payments, returns.
- **Payments:** cash, credit, and partial payment with tracking of amounts due. **[Proposed: phase this, starting with simple due/paid tracking]**.

## 4. Sales and POS **[Proposed, not yet discussed in detail]**

- Fast POS with barcode scanning, model/color/size lookup, and hold/resume of invoices.
- Invoice discounts: per item, per invoice, coupon. Discount permissions by role with limits.
- Multiple payment methods in one invoice (cash, card, wallet).
- Customer records and optional loyalty or points.
- Receipt printing and re-printing.
- **Customer returns and exchanges** (size changes are very common): reason codes, return to stock or to damaged, refund method, and exchange price difference.
- Cashier shifts: opening cash, closing, and cash over/short recording.
- End-of-day closing per branch.
- Invoice cancellation only with permission and reason.

## 5. E-commerce **[Proposed]**

- Storefront built on the same product catalog and stock, so it never sells unavailable items.
- Order statuses: Pending, Accepted/Paid, Shipped, Delivered, Cancelled, Returned.
- **Stock reservation after payment confirmation or order acceptance**, with a hold period and automatic release when it expires, or manual release.
- Choice of fulfilling warehouse or branch per order.
- Payment methods: online payment and cash on delivery (COD).
- Shipping zones, fees, and courier status tracking.
- Customer accounts via the starter kit (Fortify), order history, addresses.
- Online returns and exchanges.

## 6. Reports and Analytics **[Decided in scope]**

- Best-selling products, sizes, and colors.
- Slow-moving and dead stock.
- Sales by branch, cashier, period, and channel.
- Gross profit using weighted average cost.
- Stock valuation and stock movement report.
- Purchasing, supplier balances, and supplier returns reports.
- Stocktake variance report.
- Dashboard widgets in Filament.

## 7. Users, Roles, Security

- Roles and permissions by job function and branch (Fortify authentication, with 2FA available).
- **Separate permission for each approval:** purchase request, PO, receiving with variances, supplier return, transfer, stocktake variance, discounts, invoice cancellation. Each has a financial approval threshold above which a manager is needed.
- Full audit log of sensitive actions.
- Branch-scoped data visibility.

## 8. Productization and Licensing **[Proposed]**

- One installation per client, with isolated data.
- Paid add-ons toggled by license or feature flags (for example: e-commerce, advanced reports, loyalty, loyalty-points, multi-currency, API access).
- Backups, update procedure for client installations, and license checks.
- Arabic and English, RTL support, EGP currency, Egyptian tax and e-invoicing readiness **[Proposed, worth verifying]**.

---

## 9. Suggested Phases

| Phase | Content |
|---|---|
| 1 | Catalog, variants, barcodes, warehouses, stock movements, simple purchasing and receiving, POS, basic returns, shifts, users and roles, core reports |
| 2 | Transfers with approvals, stocktake, three-way match, supplier returns, credit/partial supplier payments, discounts and coupons, customers |
| 3 | E-commerce storefront, reservations, online orders, shipping |
| 4 | Paid add-ons: loyalty, advanced analytics, integrations, API |

## 10. Open Decisions

1. Is costing calculated company-wide or per warehouse? (Recommended: company-wide.)
2. Are credit and partial supplier payments in phase 1 or phase 2? (Recommended: phase 2.)
3. Online reservation hold duration, particularly for cash on delivery.
4. Discount structure and who may approve each type.
5. Customer exchange rules: time limit, condition, store credit versus refund.
6. Taxes and Egyptian e-invoicing requirements.
7. Whether offline POS operation is needed (currently decided: online only).
