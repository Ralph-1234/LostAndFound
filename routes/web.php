<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;

// Route::get('/', function () {
//     return view('welcome');
// });

// Public Pages
Route::get('/', [ItemController::class, 'home'])->name('home');
Route::get('/lost-items', [ItemController::class, 'lost'])->name('items.lost');
Route::get('/found-items', [ItemController::class, 'found'])->name('items.found');
Route::view('/about','about')->name('about');

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated User Pages
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', fn() => redirect()->route('home'))->name('dashboard');

    // Items (except index which uses lost/found)
    Route::resource('items', ItemController::class)->except(['index', 'show']);
    Route::patch('/items/{item}/status', [ItemController::class, 'updateStatus'])->name('items.status');
    Route::patch('/items/{item}/tags/{tag}', [ItemController::class, 'updateTag'])->name('items.tags.update');

    Route::post('/items/{item}/claim', [ClaimController::class, 'store'])->name('claims.store');
    Route::get('/my-claims', [ClaimController::class, 'myClaims'])->name('claims.my');
    Route::get('/my-items', [ItemController::class, 'myItems'])->name('items.my');
});

// Admin Pages

Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');

// Admin Routes (Categories management + Admin Panel)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::resource('categories', CategoryController::class)->except(['index', 'show']);

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/claims', [AdminController::class, 'claims'])->name('claims');
        Route::patch('/claims/{claim}', [AdminController::class, 'updateClaim'])->name('claims.update');
        Route::delete('/items/{item}', [AdminController::class, 'destroyItem'])->name('items.destroy');
    });
});
