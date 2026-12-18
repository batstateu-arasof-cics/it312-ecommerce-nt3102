<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index()
    {
        $products = Product::with('category')->orderBy('stock')->orderBy('name')->get();
        $threshold = config('inventory.low_stock_threshold');

        return view('inventory::index', compact('products', 'threshold'));
    }

    public function adjust(Request $request, Product $product)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($product, $validated, $request) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            $locked->increment('stock', $validated['quantity']);

            StockMovement::create([
                'product_id' => $locked->id,
                'user_id' => $request->user()->id,
                'change' => $validated['quantity'],
                'reason' => 'restock',
            ]);
        });

        return redirect()
            ->route('admin.inventory.index')
            ->with('success', "Restocked {$product->name} by {$validated['quantity']}.");
    }
    public function history(Product $product)
    {
        $movements = StockMovement::with('user')
            ->where('product_id', $product->id)
            ->latest()
            ->get();

        return view('inventory::history', compact('product', 'movements'));
    }
}