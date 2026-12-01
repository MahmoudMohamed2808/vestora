<?php

namespace App\Facades;

use App\Services\Reporting\ReportService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Support\Collection bestSellers(\App\Services\Reporting\DateRange $range, ?\App\Models\Branch $branch = null, int $limit = 20)
 * @method static \Illuminate\Support\Collection sizeColorDemand(\App\Services\Reporting\DateRange $range, ?\App\Models\Category $category = null)
 * @method static \Illuminate\Support\Collection slowMoving(int $days = 90, ?\App\Models\Branch $branch = null)
 * @method static \Illuminate\Support\Collection salesByBranch(\App\Services\Reporting\DateRange $range)
 * @method static \Illuminate\Support\Collection salesByChannel(\App\Services\Reporting\DateRange $range)
 * @method static array grossProfit(\App\Services\Reporting\DateRange $range, ?\App\Models\Branch $branch = null)
 * @method static array stockValuation(?\App\Models\Warehouse $warehouse = null)
 * @method static \Illuminate\Support\Collection stockMovements(\App\Models\ProductVariant $variant, \App\Services\Reporting\DateRange $range)
 * @method static \Illuminate\Support\Collection lowStock(?\App\Models\Branch $branch = null)
 * @method static \Illuminate\Support\Collection supplierBalances()
 * @method static \Illuminate\Support\Collection stocktakeVariances(\App\Services\Reporting\DateRange $range)
 * @method static \Illuminate\Support\Collection cashierPerformance(\App\Services\Reporting\DateRange $range)
 * @method static \Illuminate\Support\Collection customerAging(?\App\Models\Branch $branch = null)
 * @method static array profitAndLoss(\App\Services\Reporting\DateRange $range, ?\App\Models\Branch $branch = null)
 *
 * @see ReportService
 */
class Reports extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ReportService::class;
    }
}
