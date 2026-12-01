<?php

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
        Services\Storefront\CartService::class,
        Services\Storefront\StorefrontCatalogService::class,
    ];

    /**
     * Global alias => facade class. Lets you write Stock::available() without a `use`
     * statement in Blade, tinker and Filament closures.
     *
     * @var array<string, class-string>
     */
    protected array $facades = [
        'DocNumber' => Facades\DocNumber::class,
        'Addons' => Facades\Addons::class,
        'Catalog' => Facades\Catalog::class,
        'Stock' => Facades\Stock::class,
        'Costing' => Facades\Costing::class,
        'Transfers' => Facades\Transfers::class,
        'Stocktakes' => Facades\Stocktakes::class,
        'Purchasing' => Facades\Purchasing::class,
        'Receiving' => Facades\Receiving::class,
        'SupplierBilling' => Facades\SupplierBilling::class,
        'SupplierReturns' => Facades\SupplierReturns::class,
        'Pricing' => Facades\Pricing::class,
        'Sales' => Facades\Sales::class,
        'Orders' => Facades\Orders::class,
        'SaleReturns' => Facades\SaleReturns::class,
        'Shifts' => Facades\Shifts::class,
        'CustomerCredit' => Facades\CustomerCredit::class,
        'Expenses' => Facades\Expenses::class,
        'Reports' => Facades\Reports::class,
        'Wishlist' => Facades\Wishlist::class,
        'BackInStock' => Facades\BackInStock::class,
        'Content' => Facades\Content::class,
        'Newsletter' => Facades\Newsletter::class,
    ];

    public function register(): void
    {
        foreach ($this->services as $service) {
            $this->app->singleton($service);
        }
    }

    public function boot(): void
    {
        $loader = AliasLoader::getInstance();

        foreach ($this->facades as $alias => $facade) {
            $loader->alias($alias, $facade);
        }

        Relation::enforceMorphMap([
            'goods_receipt' => Models\GoodsReceipt::class,
            'sale' => Models\Sale::class,
            'sale_return' => Models\SaleReturn::class,
            'stock_transfer' => Models\StockTransfer::class,
            'stocktake' => Models\Stocktake::class,
            'supplier_return' => Models\SupplierReturn::class,
            'cost_adjustment' => Models\CostAdjustment::class,
            'user' => Models\User::class,
            'product' => Models\Product::class,
            'product_variant' => Models\ProductVariant::class,
            'supplier_invoice' => Models\SupplierInvoice::class,
            'expense' => Models\Expense::class,
            'banner' => Models\Banner::class,
            'branch' => Models\Branch::class,
            'document_sequence' => Models\DocumentSequence::class,
            'warehouse' => Models\Warehouse::class,
            'register' => Models\Register::class,
            'payment_method' => Models\PaymentMethod::class,
        ]);

        Model::unguard();

        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
