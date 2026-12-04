<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CategoryClaimController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;

// Public Pages
Route::get('/', [ItemController::class, 'home'])->name('home');
Route::get('/lost-items', [ItemController::class, 'lost'])->name('items.lost');
Route::get('/found-items', [ItemController::class, 'found'])->name('items.found');
Route::view('/about', 'about')->name('about');

// Constrained to a number so /items/create is not read as an item id.
Route::get('/items/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
// Constrained to a number so /categories/create is not read as a category id.
Route::get('/categories/{category}', [CategoryController::class, 'show'])->whereNumber('category')->name('categories.show');
Route::get('/categories/{category}/claims', [CategoryClaimController::class, 'show'])->whereNumber('category')->name('categories.claims');

// Authenticated User Pages
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('home'))->name('dashboard');

    // Items: resource routes, with /report-item kept as the entry point for
    // the create form so existing links keep working.
    Route::get('/report-item', [ItemController::class, 'create'])->name('items.report');
    Route::resource('items', ItemController::class)->except(['index', 'show']);
    Route::patch('/items/{item}/status', [ItemController::class, 'updateStatus'])->name('items.status');
    Route::patch('/items/{item}/tags/{tag}', [ItemController::class, 'updateTag'])->name('items.tags.update');

    Route::post('/items/{item}/claim', [ClaimController::class, 'store'])->name('claims.store');
    Route::get('/my-claims', [ClaimController::class, 'myClaims'])->name('claims.my');
    Route::get('/my-items', [ItemController::class, 'myItems'])->name('items.my');
});

// Admin Pages
Route::middleware(['auth', 'active', 'admin'])->group(function () {
    Route::resource('categories', CategoryController::class)->except(['index', 'show']);

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/claims', [AdminController::class, 'claims'])->name('claims');
        Route::patch('/claims/{claim}', [AdminController::class, 'updateClaim'])->name('claims.update');
        Route::patch('/claims/{claim}/cancel-approval', [AdminController::class, 'cancelApprovedClaim'])->name('claims.cancel');
        Route::patch('/items/{item}/reopen', [AdminController::class, 'reopenItem'])->name('items.reopen');
        Route::get('/items/{item}/history', [AdminController::class, 'itemHistory'])->withTrashed()->name('items.history');
        Route::patch('/items/{item}/restore', [AdminController::class, 'restoreItem'])->withTrashed()->name('items.restore');
        Route::delete('/items/{item}', [AdminController::class, 'destroyItem'])->name('items.destroy');
    });
});

require __DIR__.'/auth.php';
