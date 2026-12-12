<?php

use App\Http\Controllers\Admin\ItemClaimReviewController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ItemClaimController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('items.index');
});

Route::get('/items', [ItemController::class, 'index'])->name('items.index');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::resources(['items' => ItemController::class], ['except' => ['index']]);
    Route::get('/items/{item}/claim', [ItemClaimController::class, 'create'])->name('items.claim.create');
    Route::post('/items/{item}/claim', [ItemClaimController::class, 'store'])->name('items.claim.store');
    Route::get('/claims', [ItemClaimController::class, 'index'])->name('claims.index');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/admin/claims', [ItemClaimReviewController::class, 'index'])->name('admin.claims.index');
    Route::post('/admin/claims/{itemClaim}/approve', [ItemClaimReviewController::class, 'approve'])->name('admin.claims.approve');
    Route::post('/admin/claims/{itemClaim}/decline', [ItemClaimReviewController::class, 'decline'])->name('admin.claims.decline');
    Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/admin/reports/export', [ReportController::class, 'export'])->name('admin.reports.export');
});
