<?php

use App\Http\Controllers\AuthController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    // Each business area keeps its routes next to its code in app/Domains/<Area>/routes.php.
    foreach (glob(app_path('Domains/*/routes.php')) as $domainRoutes) {
        require $domainRoutes;
    }
});
