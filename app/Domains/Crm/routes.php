<?php

/*
 * Crm routes. Loaded inside the auth group in routes/web.php.
 * can:module,'<key>' = may use the module; can:manage,'<key>' = may delete, cancel or approve in it.
 * Keys are quoted: the can middleware reads a bare word as a route parameter name.
 * Both always pass while "Enforce role permissions" is off (Showroom Settings).
 */

use App\Http\Controllers\CustomerCrmController;
use Illuminate\Support\Facades\Route;

Route::get('/customers', [CustomerCrmController::class, 'index'])->name('crm.index')->middleware("can:module,'customers'");
Route::post('/customers', [CustomerCrmController::class, 'store'])->name('crm.store')->middleware("can:module,'customers'");
Route::get('/customers/{customer}', [CustomerCrmController::class, 'show'])->name('crm.show')->middleware("can:module,'customers'");
Route::delete('/customers/{customer}', [CustomerCrmController::class, 'destroyCustomer'])->name('crm.customers.destroy')->middleware("can:manage,'customers'");
Route::post('/customers/{customer}/loyalty', [CustomerCrmController::class, 'adjustLoyalty'])->name('crm.loyalty')->middleware("can:module,'customers'");
Route::post('/campaigns', [CustomerCrmController::class, 'storeCampaign'])->name('crm.campaigns.store')->middleware("can:module,'customers'");
Route::post('/campaigns/direct-greeting', [CustomerCrmController::class, 'sendDirectGreeting'])->name('crm.campaigns.direct')->middleware("can:module,'customers'");
Route::delete('/campaigns/{campaign}', [CustomerCrmController::class, 'destroyCampaign'])->name('crm.campaigns.destroy')->middleware("can:manage,'customers'");
