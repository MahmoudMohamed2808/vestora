<?php

namespace App\Filament\Resources\Branches\Widgets;

use App\Enums\OpenClosed;
use App\Enums\SaleStatus;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\Sale;
use App\Models\StockLevel;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BranchStatsWidget extends StatsOverviewWidget
{
    public ?Branch $record = null;

    protected function getStats(): array
    {
        if (! $this->record instanceof Branch) {
            return [];
        }

        $salesToday = Sale::query()
            ->where('branch_id', $this->record->getKey())
            ->whereDate('created_at', today())
            ->whereIn('status', [SaleStatus::Confirmed, SaleStatus::Shipped, SaleStatus::Completed])
            ->sum('total');

        $openShifts = CashierShift::query()
            ->whereHas('register', fn ($query) => $query->where('branch_id', $this->record->getKey()))
            ->where('status', OpenClosed::Open)
            ->count();

        $lowStock = StockLevel::query()
            ->whereHas('warehouse', fn ($query) => $query->where('branch_id', $this->record->getKey()))
            ->lowStock()
            ->count();

        return [
            Stat::make(__('branch.widgets.today_sales'), number_format((float) $salesToday, 2))
                ->description(__('branch.widgets.sales_description'))
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success'),
            Stat::make(__('branch.widgets.open_shifts'), $openShifts)
                ->description(__('branch.widgets.shifts_description'))
                ->icon(Heroicon::OutlinedComputerDesktop)
                ->color($openShifts > 0 ? 'info' : 'gray'),
            Stat::make(__('branch.widgets.low_stock'), $lowStock)
                ->description(__('branch.widgets.low_stock_description'))
                ->icon(Heroicon::OutlinedArchiveBox)
                ->color($lowStock > 0 ? 'warning' : 'success'),
        ];
    }
}
