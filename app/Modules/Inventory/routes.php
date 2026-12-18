<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Inventory\Http\Controllers\InventoryController;

// Inventory team - Inventory & Stock

// TODO (Inventory team): admin stock pages
Route::middleware(['auth', 'admin'])->prefix('admin/inventory')->name('admin.inventory.')->group(function () {
//     Route::get('/', [InventoryController::class, 'index'])->name('index');          // stock levels
    Route::get('/{product}/history', [InventoryController::class, 'history'])->name('history');
//     Route::post('/{product}/adjust', [InventoryController::class, 'adjust'])->name('adjust'); // restock
});