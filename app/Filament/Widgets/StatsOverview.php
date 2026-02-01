<?php

namespace App\Filament\Widgets;

use Carbon\Carbon;
use App\Models\Listing;
use App\Models\Transaction;
use Illuminate\Support\Number;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $newListing = Listing::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        $transactions = Transaction::where('status', 'approved')
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year);

        $prevTransactions = Transaction::where('status', 'approved')
            ->whereMonth('created_at', Carbon::now()->copy()->subMonth()->month)
            ->whereYear('created_at', Carbon::now()->copy()->subMonth()->year);

        $transactionCount = $transactions->count();
        $prevTransactionCount = $prevTransactions->count();
        $transactionPercentage = $this->getPercentage($prevTransactionCount, $transactionCount);

        $revenue = $transactions->sum('total_price');
        $prevRevenue = $prevTransactions->sum('total_price');
        $revenuePercentage = $this->getPercentage($prevRevenue, $revenue);

        return [
            Stat::make('New listing of the month', $newListing),

            Stat::make('Transaction of the month', $transactionCount)
                ->description($transactionPercentage > 0
                    ? "{$transactionPercentage}% increased"
                    : abs($transactionPercentage) . "% decreased")
                ->descriptionIcon($transactionPercentage > 0
                    ? 'heroicon-m-arrow-trending-up'
                    : 'heroicon-m-arrow-trending-down')
                ->color($transactionPercentage > 0 ? 'success' : 'danger'),

            Stat::make('Revenue of the month', Number::currency($revenue, 'USD'))
                ->description($revenuePercentage > 0
                    ? "{$revenuePercentage}% increased"
                    : abs($revenuePercentage) . "% decreased")
                ->descriptionIcon($revenuePercentage > 0
                    ? 'heroicon-m-arrow-trending-up'
                    : 'heroicon-m-arrow-trending-down')
                ->color($revenuePercentage > 0 ? 'success' : 'danger'),
        ];
    }

    private function getPercentage(float $from, float $to): float
    {
        if ($from == 0) {
            return $to > 0 ? 100 : 0;
        }

        return round((($to - $from) / $from) * 100, 2);
    }
}
