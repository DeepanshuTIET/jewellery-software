<?php

/*
 * Admin routes. Loaded inside the auth group in routes/web.php.
 * can:module,'<key>' = may use the module; can:manage,'<key>' = may delete, cancel or approve in it.
 * Keys are quoted: the can middleware reads a bare word as a route parameter name.
 * Both always pass while "Enforce role permissions" is off (Showroom Settings).
 */

use App\Http\Controllers\AdminBranchController;
use Illuminate\Support\Facades\Route;

Route::get('/staff', [AdminBranchController::class, 'staff'])->name('admin.staff')->middleware("can:module,'staff'");
Route::post('/staff', [AdminBranchController::class, 'storeStaff'])->name('admin.staff.store')->middleware("can:module,'staff'");
Route::delete('/staff/{user}', [AdminBranchController::class, 'destroyStaff'])->name('admin.staff.destroy')->middleware("can:manage,'staff'");
Route::post('/staff/attendance', [AdminBranchController::class, 'markAttendance'])->name('admin.attendance')->middleware("can:module,'staff'");
Route::get('/branches', [AdminBranchController::class, 'branches'])->name('admin.branches')->middleware("can:module,'admin'");
Route::post('/branches', [AdminBranchController::class, 'storeBranch'])->name('admin.branches.store')->middleware("can:module,'admin'");
Route::delete('/branches/{branch}', [AdminBranchController::class, 'destroyBranch'])->name('admin.branches.destroy')->middleware("can:module,'admin'");
Route::get('/security', [AdminBranchController::class, 'securityAndApprovals'])->name('admin.security')->middleware("can:module,'approvals'");
Route::post('/approvals/{approval}/decide', [AdminBranchController::class, 'decideApproval'])->name('admin.approvals.decide')->middleware("can:manage,'approvals'");
Route::get('/reports', [AdminBranchController::class, 'reports'])->name('admin.reports')->middleware("can:module,'reports'");
