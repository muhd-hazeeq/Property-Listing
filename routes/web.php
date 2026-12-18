<?php

use App\Enums\ListingType;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingImageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/buy');

// Buying and renting are separate pages: sale prices and monthly rents
// can't be listed, filtered or sorted together in any meaningful way.
// Both use the same index method; defaults() passes the listing type to it
// as the $listingType argument.
Route::get('/buy', [ListingController::class, 'index'])
    ->defaults('listingType', ListingType::Sale->value)
    ->name('listing.sale');
Route::get('/rent', [ListingController::class, 'index'])
    ->defaults('listingType', ListingType::Rent->value)
    ->name('listing.rent');

// Writing listings requires login. These are registered before the public
// show route so that /listing/create isn't captured by /listing/{listing}.
Route::resource('listing', ListingController::class)
    ->except(['index', 'show'])
    ->middleware('auth');

// Soft-deleted listings are normally invisible to route model binding;
// withTrashed() lets these two routes find them.
Route::middleware('auth')->group(function () {
    Route::put('listing/{listing}/restore', [ListingController::class, 'restore'])
        ->withTrashed()
        ->name('listing.restore');
    Route::delete('listing/{listing}/force', [ListingController::class, 'forceDestroy'])
        ->withTrashed()
        ->name('listing.force-destroy');
});

Route::resource('listing', ListingController::class)
    ->only(['show']);

// Nested resource: /listing/{listing}/image/... scoped() makes Laravel check
// that the {image} in the URL really belongs to that {listing} (404 if not).
Route::resource('listing.image', ListingImageController::class)
    ->only(['create', 'store', 'destroy'])
    ->scoped()
    ->middleware('auth');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
