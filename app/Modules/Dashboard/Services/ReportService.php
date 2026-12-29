<?php

namespace App\Modules\Dashboard\Services;

use App\Contracts\ReportServiceInterface;
use App\Modules\Orders\Models\Order;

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

        $dailyQuery = (clone $orders);
        if (! $from && ! $to) {
            $dailyQuery->whereDate('created_at', '>=', now()->subDays(13)->toDateString());
        }

        $dailySales = $dailyQuery
            ->selectRaw('DATE(created_at) as date, SUM(total) as total')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date')
            ->get()
            ->map(fn ($row) => ['date' => $row->date, 'total' => (float) $row->total])
            ->all();

        return [
            'total_sales' => $totalSales,
            'order_count' => $orderCount,
            'average_order_value' => $averageOrderValue,
            'daily_sales' => $dailySales,
        ];
    }
}