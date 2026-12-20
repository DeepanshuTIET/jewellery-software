<?php

/*
 * Purchases routes. Loaded inside the auth group in routes/web.php.
 * can:module,'<key>' = may use the module; can:manage,'<key>' = may delete, cancel or approve in it.
 * Keys are quoted: the can middleware reads a bare word as a route parameter name.
 * Both always pass while "Enforce role permissions" is off (Showroom Settings).
 */

use App\Http\Controllers\PurchaseSupplierController;
use Illuminate\Support\Facades\Route;

Route::get('/purchases', [PurchaseSupplierController::class, 'index'])->name('purchases.index')->middleware("can:module,'purchases'");
Route::post('/suppliers', [PurchaseSupplierController::class, 'storeSupplier'])->name('suppliers.store')->middleware("can:module,'purchases'");
Route::delete('/suppliers/{supplier}', [PurchaseSupplierController::class, 'destroySupplier'])->name('suppliers.destroy')->middleware("can:manage,'purchases'");
Route::post('/purchase-invoices', [PurchaseSupplierController::class, 'storePurchaseInvoice'])->name('purchases.store')->middleware("can:module,'purchases'");
Route::delete('/purchase-invoices/{purchaseInvoice}', [PurchaseSupplierController::class, 'destroyPurchaseInvoice'])->name('purchases.destroy')->middleware("can:manage,'purchases'");
Route::post('/supplier-payments', [PurchaseSupplierController::class, 'paySupplier'])->name('suppliers.pay')->middleware("can:module,'purchases'");
