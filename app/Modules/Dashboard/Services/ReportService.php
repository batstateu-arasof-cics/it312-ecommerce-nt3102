<?php

namespace App\Modules\Dashboard\Services;

use App\Contracts\ReportServiceInterface;
use App\Modules\Orders\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService implements ReportServiceInterface
{
    public function salesSummary(?string $from = null, ?string $to = null): array
    {
        $orders = Order::where('status', '!=', Order::CANCELLED)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $totalSales = (float) (clone $orders)->sum('total');
        $orderCount = (clone $orders)->count();
        $averageOrderValue = $orderCount > 0 ? round($totalSales / $orderCount, 2) : 0.0;

        $dailySales = (clone $orders)
            ->select(DB::raw('DATE(created_at) as sale_date'), DB::raw('SUM(total) as total'))
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->get()
            ->map(fn ($row) => [
                'date' => (string) $row->sale_date,
                'total' => round((float) $row->total, 2),
            ])
            ->values()
            ->all();

        $comparison = $this->periodComparison($from, $to, $totalSales);

        return [
            'total_sales' => $totalSales,
            'order_count' => $orderCount,
            'average_order_value' => $averageOrderValue,
            'daily_sales' => $dailySales,
            'previous_total_sales' => $comparison['previous_total_sales'],
            'sales_change_percent' => $comparison['sales_change_percent'],
        ];
    }

    private function periodComparison(?string $from, ?string $to, float $currentTotal): array
    {
        if ($from && $to) {
            $start = Carbon::parse($from)->startOfDay();
            $end = Carbon::parse($to)->endOfDay();
            $days = $start->diffInDays($end) + 1;

            $prevStart = $start->copy()->subDays($days)->toDateString();
            $prevEnd = $start->copy()->subDay()->toDateString();
            $periodSales = $currentTotal;
        } else {
            $currentStart = now()->subDays(29)->toDateString();
            $currentEnd = now()->toDateString();
            $prevStart = now()->subDays(59)->toDateString();
            $prevEnd = now()->subDays(30)->toDateString();

            $periodSales = (float) Order::where('status', '!=', Order::CANCELLED)
                ->whereDate('created_at', '>=', $currentStart)
                ->whereDate('created_at', '<=', $currentEnd)
                ->sum('total');
        }

        $previousTotal = (float) Order::where('status', '!=', Order::CANCELLED)
            ->whereDate('created_at', '>=', $prevStart)
            ->whereDate('created_at', '<=', $prevEnd)
            ->sum('total');

        if ($previousTotal <= 0) {
            $changePercent = $periodSales > 0 ? null : 0.0;
        } else {
            $changePercent = round((($periodSales - $previousTotal) / $previousTotal) * 100, 1);
        }

        return [
            'previous_total_sales' => round($previousTotal, 2),
            'sales_change_percent' => $changePercent,
        ];
    }
}
