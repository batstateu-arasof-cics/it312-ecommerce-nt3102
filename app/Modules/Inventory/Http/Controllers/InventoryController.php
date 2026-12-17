<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Events\StockLow;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function index()
    {
        $products = Product::with('category')
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        $threshold = config('inventory.low_stock_threshold');

        return view('inventory::index', compact('products', 'threshold'));
    }

    public function history(Product $product)
    {
        $movements = StockMovement::with(['user', 'order'])
            ->where('product_id', $product->id)
            ->latest()
            ->latest('id')
            ->get();

        return view('inventory::history', compact('product', 'movements'));
    }

    public function adjust(Request $request, Product $product)
    {
        $validated = $request->validate([
            'reason' => ['required', Rule::in(['restock', 'adjustment'])],
            'change' => ['required', 'integer', 'not_in:0'],
            'note' => ['nullable', 'string', 'max:255', 'required_if:reason,adjustment'],
        ]);

        if ($validated['reason'] === 'restock' && $validated['change'] < 1) {
            return back()->withErrors(['change' => 'Restock quantity must be at least 1.'])->withInput();
        }

        $change = (int) $validated['change'];
        $updatedProduct = null;
        $belowZero = false;

        DB::transaction(function () use ($product, $validated, $change, $request, &$updatedProduct, &$belowZero) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);

            if ($locked->stock + $change < 0) {
                $belowZero = true;

                return;
            }

            if ($change > 0) {
                $locked->increment('stock', $change);
            } else {
                $locked->decrement('stock', abs($change));
            }

            StockMovement::create([
                'product_id' => $locked->id,
                'user_id' => $request->user()->id,
                'change' => $change,
                'reason' => $validated['reason'],
                'note' => $validated['note'] ?? null,
            ]);

            $updatedProduct = $locked->fresh();
        });

        if ($belowZero) {
            return back()->withErrors(['change' => 'Stock cannot drop below 0.'])->withInput();
        }

        if ($change < 0 && $updatedProduct && $updatedProduct->stock <= config('inventory.low_stock_threshold')) {
            StockLow::dispatch($updatedProduct);
        }

        $label = $validated['reason'] === 'restock' ? 'Restocked' : 'Adjusted';

        return redirect()
            ->route('admin.inventory.index')
            ->with('success', "{$label} {$product->name} (".($change > 0 ? "+{$change}" : $change).').');
    }
}
