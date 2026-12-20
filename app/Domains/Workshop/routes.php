<?php

/*
 * Workshop routes. Loaded inside the auth group in routes/web.php.
 * can:module,'<key>' = may use the module; can:manage,'<key>' = may delete, cancel or approve in it.
 * Keys are quoted: the can middleware reads a bare word as a route parameter name.
 * Both always pass while "Enforce role permissions" is off (Showroom Settings).
 */

use App\Http\Controllers\WorkshopController;
use Illuminate\Support\Facades\Route;

Route::get('/workshop', [WorkshopController::class, 'index'])->name('workshop.index')->middleware("can:module,'manufacturing','custom_orders','repairs'");
Route::post('/manufacturing', [WorkshopController::class, 'storeManufacturing'])->name('workshop.mfg.store')->middleware("can:module,'manufacturing'");
Route::post('/manufacturing/{order}/stage', [WorkshopController::class, 'updateManufacturingStage'])->name('workshop.mfg.stage')->middleware("can:module,'manufacturing'");
Route::delete('/manufacturing/{order}', [WorkshopController::class, 'destroyManufacturing'])->name('workshop.mfg.destroy')->middleware("can:manage,'manufacturing'");
Route::post('/custom-orders', [WorkshopController::class, 'storeCustomOrder'])->name('workshop.custom.store')->middleware("can:module,'custom_orders'");
Route::post('/custom-orders/{order}/status', [WorkshopController::class, 'updateCustomOrderStatus'])->name('workshop.custom.status')->middleware("can:module,'custom_orders'");
Route::delete('/custom-orders/{order}', [WorkshopController::class, 'destroyCustomOrder'])->name('workshop.custom.destroy')->middleware("can:manage,'custom_orders'");
Route::post('/repairs', [WorkshopController::class, 'storeRepair'])->name('workshop.repair.store')->middleware("can:module,'repairs'");
Route::post('/repairs/{repairJob}/status', [WorkshopController::class, 'updateRepairStatus'])->name('workshop.repair.status')->middleware("can:module,'repairs'");
Route::delete('/repairs/{repairJob}', [WorkshopController::class, 'destroyRepair'])->name('workshop.repair.destroy')->middleware("can:manage,'repairs'");
