<?php

/*
 * Inventory routes. Loaded inside the auth group in routes/web.php.
 * can:module,'<key>' = may use the module; can:manage,'<key>' = may delete, cancel or approve in it.
 * Keys are quoted: the can middleware reads a bare word as a route parameter name.
 * Both always pass while "Enforce role permissions" is off (Showroom Settings).
 */

use App\Http\Controllers\ProductInventoryController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductInventoryController::class, 'products'])->name('products.index')->middleware("can:module,'inventory'");
Route::post('/products', [ProductInventoryController::class, 'storeProduct'])->name('products.store')->middleware("can:module,'inventory'");
Route::delete('/products/{product}', [ProductInventoryController::class, 'destroyProduct'])->name('products.destroy')->middleware("can:manage,'inventory'");
Route::get('/inventory', [ProductInventoryController::class, 'inventory'])->name('inventory.index')->middleware("can:module,'inventory'");
Route::post('/inventory', [ProductInventoryController::class, 'storeItem'])->name('inventory.store')->middleware("can:module,'inventory'");
Route::delete('/inventory/{inventoryItem}', [ProductInventoryController::class, 'destroyItem'])->name('inventory.destroy')->middleware("can:manage,'inventory'");
Route::post('/inventory/transfer', [ProductInventoryController::class, 'transferStock'])->name('inventory.transfer')->middleware("can:module,'inventory'");
Route::post('/inventory/adjust', [ProductInventoryController::class, 'adjustStock'])->name('inventory.adjust')->middleware("can:module,'inventory'");
Route::get('/inventory/labels', [ProductInventoryController::class, 'labels'])->name('inventory.labels')->middleware("can:module,'inventory'");
Route::get('/stones-hallmark', [ProductInventoryController::class, 'stonesAndHallmarking'])->name('stones.hallmark')->middleware("can:module,'inventory'");
Route::post('/stones', [ProductInventoryController::class, 'storeStone'])->name('stones.store')->middleware("can:module,'inventory'");
Route::delete('/stones/{stone}', [ProductInventoryController::class, 'destroyStone'])->name('stones.destroy')->middleware("can:manage,'inventory'");
Route::post('/hallmark', [ProductInventoryController::class, 'storeHallmark'])->name('hallmark.store')->middleware("can:module,'inventory'");
Route::delete('/hallmark/{hallmark}', [ProductInventoryController::class, 'destroyHallmark'])->name('hallmark.destroy')->middleware("can:manage,'inventory'");
