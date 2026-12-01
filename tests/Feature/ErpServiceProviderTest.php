<?php

use App\Facades\Addons;
use App\Facades\BackInStock;
use App\Facades\Catalog;
use App\Facades\Content;
use App\Facades\Costing;
use App\Facades\CustomerCredit;
use App\Facades\DocNumber;
use App\Facades\Expenses;
use App\Facades\Newsletter;
use App\Facades\Orders;
use App\Facades\Pricing;
use App\Facades\Purchasing;
use App\Facades\Receiving;
use App\Facades\Reports;
use App\Facades\SaleReturns;
use App\Facades\Sales;
use App\Facades\Shifts;
use App\Facades\Stock;
use App\Facades\Stocktakes;
use App\Facades\SupplierBilling;
use App\Facades\SupplierReturns;
use App\Facades\Transfers;
use App\Facades\Wishlist;
use App\Models\CostAdjustment;
use App\Models\GoodsReceipt;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Stocktake;
use App\Models\StockTransfer;
use App\Models\SupplierReturn;
use App\Models\User;
use App\Providers\ErpServiceProvider;
use App\Services\Catalog\CatalogService;
use App\Services\Core\AddonService;
use App\Services\Core\DocumentNumberService;
use App\Services\Finance\CustomerCreditService;
use App\Services\Finance\ExpenseService;
use App\Services\Inventory\CostingService;
use App\Services\Inventory\StockService;
use App\Services\Inventory\StocktakeService;
use App\Services\Inventory\TransferService;
use App\Services\Purchasing\PurchasingService;
use App\Services\Purchasing\ReceivingService;
use App\Services\Purchasing\SupplierBillingService;
use App\Services\Purchasing\SupplierReturnService;
use App\Services\Reporting\ReportService;
use App\Services\Sales\OrderService;
use App\Services\Sales\PricingService;
use App\Services\Sales\SaleReturnService;
use App\Services\Sales\SalesService;
use App\Services\Sales\ShiftService;
use App\Services\Storefront\BackInStockService;
use App\Services\Storefront\ContentService;
use App\Services\Storefront\NewsletterService;
use App\Services\Storefront\WishlistService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\AliasLoader;

/**
 * @return array<class-string, class-string>
 */
function erpFacadeMap(): array
{
    return [
        DocNumber::class => DocumentNumberService::class,
        Addons::class => AddonService::class,
        Catalog::class => CatalogService::class,
        Stock::class => StockService::class,
        Costing::class => CostingService::class,
        Transfers::class => TransferService::class,
        Stocktakes::class => StocktakeService::class,
        Purchasing::class => PurchasingService::class,
        Receiving::class => ReceivingService::class,
        SupplierBilling::class => SupplierBillingService::class,
        SupplierReturns::class => SupplierReturnService::class,
        Pricing::class => PricingService::class,
        Sales::class => SalesService::class,
        Orders::class => OrderService::class,
        SaleReturns::class => SaleReturnService::class,
        Shifts::class => ShiftService::class,
        CustomerCredit::class => CustomerCreditService::class,
        Expenses::class => ExpenseService::class,
        Reports::class => ReportService::class,
        Wishlist::class => WishlistService::class,
        BackInStock::class => BackInStockService::class,
        Content::class => ContentService::class,
        Newsletter::class => NewsletterService::class,
    ];
}

it('resolves every service from the container', function () {
    foreach (array_unique(array_values(erpFacadeMap())) as $service) {
        expect(app($service))->toBeInstanceOf($service);
    }
});

it('resolves every facade to its service', function () {
    foreach (erpFacadeMap() as $facade => $service) {
        expect($facade::getFacadeRoot())->toBeInstanceOf($service);
    }
});

it('registers every facade as a global alias', function () {
    $aliases = AliasLoader::getInstance()->getAliases();

    $expected = [
        'DocNumber' => DocNumber::class,
        'Addons' => Addons::class,
        'Catalog' => Catalog::class,
        'Stock' => Stock::class,
        'Costing' => Costing::class,
        'Transfers' => Transfers::class,
        'Stocktakes' => Stocktakes::class,
        'Purchasing' => Purchasing::class,
        'Receiving' => Receiving::class,
        'SupplierBilling' => SupplierBilling::class,
        'SupplierReturns' => SupplierReturns::class,
        'Pricing' => Pricing::class,
        'Sales' => Sales::class,
        'Orders' => Orders::class,
        'SaleReturns' => SaleReturns::class,
        'Shifts' => Shifts::class,
        'CustomerCredit' => CustomerCredit::class,
        'Expenses' => Expenses::class,
        'Reports' => Reports::class,
        'Wishlist' => Wishlist::class,
        'BackInStock' => BackInStock::class,
        'Content' => Content::class,
        'Newsletter' => Newsletter::class,
    ];

    foreach ($expected as $alias => $facade) {
        expect($aliases)->toHaveKey($alias)
            ->and($aliases[$alias])->toBe($facade);
    }
});

it('resolves services as singletons', function () {
    expect(app(StockService::class))->toBe(app(StockService::class))
        ->and(app(ReportService::class))->toBe(app(ReportService::class));
});

it('proxies calls through the facade to the service', function () {
    $service = mock(ReportService::class);
    $service->shouldReceive('slowMoving')->once()->andReturn(collect());

    app()->instance(ReportService::class, $service);

    expect(Reports::slowMoving())->toBeEmpty();
});

it('maps every model used as a stock movement reference', function () {
    $morphMap = Relation::morphMap();

    $references = [
        'goods_receipt' => GoodsReceipt::class,
        'sale' => Sale::class,
        'sale_return' => SaleReturn::class,
        'stock_transfer' => StockTransfer::class,
        'stocktake' => Stocktake::class,
        'supplier_return' => SupplierReturn::class,
        'cost_adjustment' => CostAdjustment::class,
        'user' => User::class,
    ];

    foreach ($references as $alias => $model) {
        expect($morphMap)->toHaveKey($alias)
            ->and($morphMap[$alias])->toBe($model);
    }
});

it('loads the erp service provider', function () {
    $providers = app()->getLoadedProviders();

    expect($providers)->toHaveKey(ErpServiceProvider::class)
        ->and($providers[ErpServiceProvider::class])->toBeTrue();
});
