# Clothing Retail ERP: Public-Facing Pages (Livewire)

Laravel 13 · Livewire 4 + Flux starter kit (Fortify) · structure and UX tweaks, no code

> **Project decision (31 Oct 2026):** the POS and storefront are built on the installed Livewire 4 + Flux starter kit, not Inertia. The stack references in this file have been updated accordingly; all route, page and behaviour requirements are unchanged.

**Short answer to "if any":** yes. The e-commerce add-on needs a public storefront plus a customer account area, both built as Livewire pages. The POS is also a Livewire app, but it is **staff-only**, so it sits in its own section at the end. The admin back office stays in Filament and is not covered here.

The page list is the same regardless of the frontend stack.

## Conventions

- **Add-on gating:** the whole storefront (sections 1 to 3) is registered only when `Addons::enabled('ecommerce')`. With the add-on off, `/` redirects to the staff login.
- **Controllers stay thin:** they call services (`Catalog::`, `Pricing::`, `Orders::`, `SaleReturns::`, `Stock::`) and return Livewire views.
- **Language:** Arabic (RTL) and English, with a language switcher in the header. All copy goes through translation keys.
- **Mobile first:** most traffic is expected on phones, so every page is designed at phone width first.
- **Money:** EGP, formatted per locale.
- **Customers vs staff:** both live in `users`. Customers have a linked `customers` row. After login, staff go to POS or Filament, and customers go to their account.
- **Marking:** *(new)* = needs something not in the current schema or services (collected in section 7).

---

## 1. Route tree

```
Storefront (public)
├── /                                  Home
├── /shop                              All products
├── /shop/{category}                   Category listing (Men, Women, Kids, nested)
├── /collections/{tag}                 Campaign / season pages (powered by tags)
├── /products/{slug}                   Product detail
├── /search                            Search results (+ live suggestions)
├── /cart                              Cart page (also a slide-over drawer)
├── /checkout                          Checkout (guest or logged in)
├── /checkout/success/{number}         Order confirmation
├── /track-order                       Guest order tracking (number + phone)
├── /stores                            Store locator and in-store availability
├── /wishlist                          Wishlist (new)
└── /pages/{slug}                      About, Contact, Shipping & Returns, Size Guide, FAQ, Terms, Privacy

Authentication (starter kit + Fortify)
├── /login
├── /register
├── /forgot-password
├── /reset-password/{token}
├── /verify-email
├── /two-factor-challenge
└── /confirm-password

Customer account (auth required)
└── /account
    ├── /                              Overview
    ├── /orders                        Order history
    ├── /orders/{number}               Order detail, tracking, invoice
    ├── /orders/{number}/return        Return or exchange request
    ├── /addresses                     Address book
    ├── /profile                       Name, phone, email
    ├── /security                      Password, two-factor
    ├── /wishlist                      Saved items (new)
    └── /rewards                       Store credit and loyalty points (loyalty add-on)

System pages
├── 404, 500, 419 (expired session), 503 (maintenance)
```

---

## 2. Shared layout and components

### Header
- **Announcement bar:** rotating messages such as "Free shipping over X EGP" (value comes from `shipping_zones.free_shipping_over`) and active campaign.
- **Mega menu:** built from `categories` (Men / Women / Kids → sub-categories), with featured collections from tags.
- **Search box:** expands on mobile, live suggestions after 2 characters (products, categories).
- **Account, wishlist, cart icons:** cart shows item count and opens the drawer.
- **Language switcher:** AR ⇄ EN, flips direction without losing the current page.

### Footer
Store links, policy pages, branch list with phones, payment-method icons, social links, newsletter sign-up (new).

### Shared tweaks
- **Mini-cart drawer** with free-shipping progress bar ("Add 120 EGP for free shipping").
- **Toasts** for add to cart, coupon applied, errors.
- **Skeleton loaders** on listing and detail pages.
- **Sticky mobile bottom bar** on product pages (price + Add to cart).
- **WhatsApp chat button** (opens a prefilled message with the current product link).
- **Cookie and consent banner** only if analytics or pixels are used.
- **Currency and number formatting** with Arabic-Indic digits optional in AR.

---

## 3. Storefront pages

### 3.1 Home `/`
- **Purpose:** discovery and entry to categories and campaigns.
- **Data:** featured categories, new arrivals, best sellers (`Reports::bestSellers`), active collections, banners.
- **Sections:** hero banner(s), category tiles (Men / Women / Kids), new arrivals carousel, best sellers, campaign strip, trust badges (delivery, returns, payment), store locator teaser, newsletter.
- **Nice tweaks**
  - Hero content managed from Filament (banner image, link, schedule), so no deploy for campaigns.
  - "Recently viewed" row for returning visitors.
  - Lazy-load every section below the fold.
  - Best sellers use **online availability**, so out-of-stock items never lead the page.

### 3.2 Listing `/shop`, `/shop/{category}`, `/collections/{tag}`
- **Purpose:** browse and filter.
- **Data:** products with cover image, price range, available colors; filters from variants.
- **Sections:** breadcrumb, title and count, filter panel, sort, product grid, pagination, SEO text block.
- **Filters:** size, color (swatches), price range, brand, tags (season, style), "In stock only".
- **Sort:** newest, best selling, price low/high.
- **Nice tweaks**
  - **Color swatches on each card:** hovering or tapping a swatch swaps the card image.
  - **Sizes shown on hover** (desktop), greyed when unavailable online.
  - **"Few left" and "Sold out" badges** from online availability.
  - Filters apply **without full page reload** (Livewire component updates, URL keeps state so links are shareable).
  - Mobile filters open as a bottom sheet with an "Apply (N results)" button.
  - Infinite scroll with a "Load more" fallback, and scroll position restored on back navigation.
  - Quick view modal (optional).
  - Price badges: "New", "Sale" (needs compare-at price, *new*).

### 3.3 Product detail `/products/{slug}`
- **Purpose:** convince and convert.
- **Data:** product, gallery (Media Library conversions), variants grouped by color then size, online availability per variant, shipping estimate, related products.
- **Sections:** gallery, title and price, color selector, size selector, quantity, Add to cart, details tabs (description, fabric and care, size guide, delivery and returns), related products, recently viewed.
- **Nice tweaks**
  - **Choosing a color switches the gallery** to that color's images.
  - **Unavailable sizes are greyed but selectable for "Notify me"** (back-in-stock request, *new*).
  - **Low-stock hint** ("Only 2 left in size M") using a configurable threshold.
  - **Size guide modal** with a chart per size group and a "which size am I?" helper.
  - **Delivery estimate by governorate:** pick a governorate and see fee and days from `shipping_zones`.
  - **"Check availability in store"** lists branches that have this variant (`Stock::availableAtBranch`), with a link to the store page.
  - **Sticky Add to cart** on mobile, with a size picker bottom sheet when no size is chosen.
  - **Image zoom** and swipe gallery on mobile.
  - **Share and "Ask on WhatsApp"** buttons.
  - Product JSON-LD (name, image, price, availability) and Open Graph tags for rich link previews.
  - Add to cart validates against live availability and shows a clear message if the last unit just went.

### 3.4 Search `/search`
- **Data:** matching products by name, code, tags, category; fuzzy on Arabic and English.
- **Nice tweaks**
  - Live suggestions dropdown with thumbnails.
  - "Did you mean ..." and popular searches on empty results.
  - Barcode or SKU search works too (handy for customers with a tag in hand).
  - Same filters and cards as the listing page.

### 3.5 Cart `/cart` and drawer
- **Data:** cart lines with live price and availability.
- **Sections:** line items (image, color, size, price, quantity), coupon field, shipping estimate, totals, Checkout button, recommendations.
- **Nice tweaks**
  - **Line-level warnings:** "Price changed" and "Only 1 left now", with one-click fix.
  - Quantity stepper capped at availability.
  - **Cart persists:** browser storage for guests, merged into the account cart after login.
  - Coupon errors are specific ("Minimum order 500 EGP", "Expired").
  - "Save for later" moves a line to the wishlist (*new*).
  - Free-shipping progress bar.

### 3.6 Checkout `/checkout`
- **Purpose:** collect delivery and payment details, then call `Orders::place`.
- **Sections:** contact, delivery address, shipping method and fee, payment method (COD, online payment), order summary, place order.
- **Nice tweaks**
  - **Guest checkout by default.** Account creation is a single optional checkbox after the details.
  - **Phone-first form:** phone, name, governorate, city, address. Returning customers are recognized by phone and offered their saved address.
  - **Shipping fee updates live** when the governorate changes.
  - **COD as default** with clear "pay on delivery" wording, plus a short confirmation call or WhatsApp notice if the business wants it.
  - **Sticky order summary** on desktop, collapsible on mobile.
  - **Inline validation**, Egyptian phone format check, address length hints.
  - **Stock re-check on submit:** if a line is no longer available, the page explains which one and offers to remove it and continue.
  - **Double-submit protection** (idempotency key) so a slow connection never creates two orders.
  - **Online payment hold timer** that mirrors the reservation time limit ("Your items are reserved for 30 minutes").
  - Order notes field and delivery-time preference (optional).

### 3.7 Order confirmation `/checkout/success/{number}`
- **Data:** order summary, expected delivery, payment status.
- **Nice tweaks:** order number with copy button, "track this order" link, "create an account to follow your orders" prompt for guests (one tap, prefilled), WhatsApp share, continue-shopping recommendations. Page is accessible only through a signed URL.

### 3.8 Track order `/track-order`
- **Input:** order number plus phone (guests), or none when logged in.
- **Data:** `Sale` status, shipment status, courier and tracking number.
- **Nice tweaks:** **timeline view** (Placed → Confirmed → Shipped → Delivered), courier tracking link, estimated delivery, rate-limited to stop guessing, same page reused in the account order detail.

### 3.9 Stores `/stores`
- **Data:** active branches (name, address, city, phone, hours) with an in-store pickup flag.
- **Nice tweaks:** **branch cards with "Call" and "Open in Maps" buttons**, city filter, "Open now" indicator, and a **"Check product in store"** search that shows variant availability per branch.

### 3.10 Wishlist `/wishlist` *(new)*
- Guests: stored in the browser. Logged in: stored on the account and merged on login.
- **Nice tweaks:** move-to-cart in one tap, "Back in stock" and "Price dropped" badges, share list link.

### 3.11 Content pages `/pages/{slug}`
- About, Contact, Shipping & Returns policy, Size Guide, FAQ, Terms, Privacy.
- **Nice tweaks:** content editable by staff in Filament (*new*, see section 7), FAQ accordion with schema markup, contact form with spam protection and WhatsApp shortcut, size guide printable.

---

## 4. Authentication pages (starter kit + Fortify)

| Page | Purpose | Nice tweaks |
|---|---|---|
| Login | Customer and staff entry | **Email or phone** as identifier (custom Fortify username handling), show/hide password, "keep me signed in", role-based redirect (staff to POS or Filament, customers to account), throttling message in plain words |
| Register | Customer sign-up | Short form (name, phone, email, password), password strength meter, optional marketing consent, links existing guest orders to the new account by phone or email |
| Forgot / Reset password | Recovery | Generic confirmation message (does not reveal whether the email exists), expiry shown |
| Verify email | Fortify email verification | Resend with cooldown, "change email" link |
| Two-factor challenge | Fortify 2FA | Code input with paste support, recovery-code option, auto-submit at 6 digits |
| Confirm password | Sensitive actions | Short explanation of why it is asked |

Option to evaluate later: **phone OTP login** via WhatsApp or SMS (needs a provider).

---

## 5. Customer account pages

### 5.1 Overview `/account`
Greeting, latest order status card, quick links (orders, addresses, wishlist), store credit and points (add-on), security reminder if 2FA is off.

### 5.2 Orders `/account/orders` and `/account/orders/{number}`
- **List:** number, date, total, status badge, reorder button.
- **Detail:** items with images, payments, shipment timeline, delivery address, invoice download (PDF).
- **Nice tweaks:** **Reorder** (adds the same variants if available, reports what is missing), cancel button while the order is still cancellable, "Need help?" link prefilled with the order number, return button shown only inside the return window (`erp.return_window_days`).

### 5.3 Return or exchange request `/account/orders/{number}/return`
- **Flow:** choose items and quantities, reason, preferred outcome (refund, store credit, exchange to another size), optional photos, confirm.
- **Nice tweaks:** **size-exchange shortcut** ("Wrong size? Pick the new size") showing only available alternatives, clear refund timeline, status tracking after submission (Pending → Approved → Completed).
- **Backend:** creates a pending `SaleReturn` that staff review in Filament (*new* service method for customer-initiated requests).

### 5.4 Addresses `/account/addresses`
List, add, edit, delete, default flag. **Governorate and city dropdowns** with Egyptian governorates, phone per address, and a map pin optional later.

### 5.5 Profile `/account/profile` and Security `/account/security`
- **Profile:** name, phone, email (re-verifies if changed), marketing preferences.
- **Security:** change password, enable two-factor (QR and recovery codes), active sessions list with "log out other devices" (starter kit feature).

### 5.6 Rewards `/account/rewards` (loyalty add-on)
Store credit balance, points balance, history, how points work.

---

## 6. POS (staff-only Livewire app, not public)

Same codebase, separate layout, `/pos` prefix, protected by role and branch.

```
/pos
├── /login                    Uses the shared login, redirects here for cashiers
├── /shift/open               Opening cash
├── /sell                     Main sell screen
├── /held                     Held sales
├── /sales                    Today's sales and receipt lookup
├── /returns                  Return and exchange wizard
├── /stock                    Stock lookup by scan or search
└── /shift/close              Count cash, close shift
```

### Sell screen tweaks
- **Barcode input always focused**, with a clear beep or flash on success or error.
- **Product search by model, color, size** with a color × size grid picker for items without a barcode.
- **Keyboard shortcuts:** F2 search, F4 customer, F8 pay, F9 hold, Esc cancel line.
- **Quantity and line discount edit inline**, discounts above the cashier's limit ask for a manager PIN or approval.
- **Split payment** across cash, card and wallet in one screen, with change due shown large.
- **Customer quick-add** by phone number.
- **Stock hint** on each line ("2 left in this branch, 5 in Nasr City").
- **Hold and resume** with a visible held-count badge.
- **Receipt print/reprint** (thermal-width layout) and a "send by WhatsApp" option.
- **Connection indicator.** POS is online-only, so a lost connection disables checkout with a clear banner instead of failing silently.
- Large touch-friendly buttons, works on tablets and standard PCs.

### Returns and shift screens
- **Returns:** scan the receipt barcode, tick items, choose condition, refund method, optional exchange items with live price difference.
- **Close shift:** expected cash vs counted, difference shown before confirming, Z-report print.

---

## 7. Additions needed beyond the current schema and services

| Addition | Used by | Type |
|---|---|---|
| `wishlist_items` (customer or user, product variant or product) | Wishlist | Table, optional |
| `back_in_stock_requests` (variant, contact, notified_at) | "Notify me" | Table, optional |
| `compare_at_price` on `products` and `product_variants` | Sale badges and strike-through prices | Column |
| `content_pages` (slug, title, body, locale, is_published) | Static pages | Table, plus Filament resource |
| `banners` / homepage sections | Home hero and campaign strips | Table, plus Filament resource |
| `newsletter_subscribers` | Footer sign-up | Table, optional |
| Server-side cart for logged-in users | Cart merging and abandoned cart | Table, optional |
| `SaleReturnService::requestFromCustomer(...)` | Account return request | Service method |
| Customer-cancellable window on `OrderService::cancel` | Account order cancel | Service rule |
| Branch opening hours and pickup flag on `branches` | Store locator | Columns |
| `StockService::availableOnline` per variant list method | Listing and cart performance | Service method (batch version) |

---

## 8. Technical notes

| Topic | Recommendation |
|---|---|
| SEO | Livewire renders the HTML on the server, which is what the storefront needs (listing, product, content pages). Always add titles, meta descriptions, canonical URLs, sitemap and product JSON-LD. |
| Images | Use Media Library conversions (`thumb`, `card`, plus a large one), responsive `srcset`, lazy loading and modern formats. |
| Performance | Cache category tree, banners and listings, invalidated on price or stock change. Batch availability lookups (one query for a page of variants, never one per card). |
| Livewire features | Partial component updates for filters, lazy-loaded related products and recommendations, navigation with `wire:navigate`, shared view data for cart count, locale and user. |
| Security | Throttle tracking, coupon, login and checkout endpoints. Signed URLs for confirmation pages. Idempotency key on order placement. Never expose cost or margin in storefront views. |
| Payments | Decide the online payment provider before building checkout. COD works without one and is the safest first release. |
| Analytics | Page and purchase events behind the consent banner, if ad pixels are used. |
| Accessibility | Keyboard-friendly filters and cart, visible focus, alt text from product names, correct RTL handling. |

## 9. Suggested build order

| Step | Pages |
|---|---|
| 1 | Layout, auth pages, POS (sell, shift open and close, held, stock lookup) |
| 2 | POS returns, sales lookup |
| 3 | Storefront: home, listing, product detail, search, stores |
| 4 | Cart, checkout (COD), confirmation, guest tracking |
| 5 | Account: orders, addresses, profile, security, return request |
| 6 | Wishlist, back-in-stock, content pages, banners, rewards |

## 10. Open decisions

1. ~~Which starter kit stack: React, Vue or Svelte.~~ Resolved: the installed Livewire 4 + Flux starter kit.
2. ~~Inertia SSR for the storefront, yes or no.~~ Resolved: not applicable, Livewire renders on the server.
3. Online payment provider, or COD only for the first release.
4. Phone-based login and OTP now or later.
5. Click-and-collect (pick up online orders at a branch) in scope or not.
6. Whether product reviews are wanted (not planned in any phase yet).
