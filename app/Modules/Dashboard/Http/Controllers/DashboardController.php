<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Contracts\InventoryServiceInterface;
use App\Contracts\ReportServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Orders\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(ReportServiceInterface $reports, InventoryServiceInterface $inventory)
    {
        $summary = $reports->salesSummary();
        $lowStock = $inventory->lowStock(); // empty until Inventory team implements it

        return view('dashboard::index', compact('summary', 'lowStock'));
    }

    public function report(Request $request, ReportServiceInterface $reports)
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;

        $summary = $reports->salesSummary($from, $to);

        $orders = Order::with('user')
            ->where('status', '!=', Order::CANCELLED)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest()
            ->get();

        return view('dashboard::reports.sales', compact('summary', 'orders', 'from', 'to'));
    }

    // TODO (Dashboard team): export(Request $request) - same report as a CSV download
}
