<?php

/*
 * Finance routes. Loaded inside the auth group in routes/web.php.
 * can:module,'<key>' = may use the module; can:manage,'<key>' = may delete, cancel or approve in it.
 * Keys are quoted: the can middleware reads a bare word as a route parameter name.
 * Both always pass while "Enforce role permissions" is off (Showroom Settings).
 */

use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index')->middleware("can:module,'accounts'");
Route::post('/finance/vouchers', [FinanceController::class, 'storeVoucher'])->name('finance.vouchers.store')->middleware("can:module,'accounts'");
Route::delete('/finance/vouchers/{voucher}', [FinanceController::class, 'destroyVoucher'])->name('finance.vouchers.destroy')->middleware("can:manage,'accounts'");
Route::post('/finance/expenses', [FinanceController::class, 'storeExpense'])->name('finance.expenses.store')->middleware("can:module,'accounts'");
Route::delete('/finance/expenses/{expense}', [FinanceController::class, 'destroyExpense'])->name('finance.expenses.destroy')->middleware("can:manage,'accounts'");
