<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ItemController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\RentalReturnController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active', 'can:use-cashier-tools'])->group(function (): void {
    Route::get('/', DashboardController::class)->name('home');
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/customers/search', [RentalController::class, 'searchCustomers'])->name('customers.search');
    Route::post('/customers/quick', [RentalController::class, 'quickStoreCustomer'])->name('customers.quick-store');
    Route::get('/rentals/create', [RentalController::class, 'create'])->name('rentals.create');
    Route::post('/rentals', [RentalController::class, 'store'])->name('rentals.store');
    Route::get('/rentals', [RentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/export', [RentalController::class, 'export'])->name('rentals.export');
    Route::get('/returns', [RentalReturnController::class, 'index'])->name('returns.index');
    Route::post('/rentals/{rental}/return', [RentalReturnController::class, 'store'])->name('rentals.return');
    Route::post('/rentals/{rental}/extend', [RentalReturnController::class, 'extend'])->name('rentals.extend');
    Route::get('/rentals/{rental}', [RentalController::class, 'show'])->name('rentals.show');
    Route::post('/rentals/{rental}/photos', [RentalController::class, 'storePhotos'])->name('rentals.photos.store');
    Route::get('/rentals/{rental}/photos/{photo}', [RentalController::class, 'photo'])->name('rentals.photos.show');
    Route::get('/rental-items/search', [RentalController::class, 'searchItems'])->name('rental-items.search');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('can:manage-users')
        ->group(function (): void {
            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

            Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
            Route::post('/items', [ItemController::class, 'store'])->name('items.store');
            Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
            Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
            Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

            Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        });
});

Route::get('/_design', function () {
    abort_unless(app()->environment('local'), 404);

    return view('design');
})->name('design');
