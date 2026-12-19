<?php

use App\Enums\ListingType;
use App\Http\Controllers\Admin\ListingController as AdminListingController;
use App\Http\Controllers\Admin\SuspensionController;
use App\Http\Controllers\Admin\TakedownController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DailyTaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\ListingClosureController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ListingImageController;
use App\Http\Controllers\ListingPublicationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SavedSearchController;
use App\Models\Listing;
use Illuminate\Http\Request;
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

// /listing used to be the listings page, so old bookmarks and links point
// here. Only GET is redirected: POST /listing still creates a listing.
// A 301 (permanent) redirect also tells search engines the page moved.
// The old ?type=rent filter picks the page; the other filters carry over.
Route::get('/listing', function (Request $request) {
    $route = $request->query('type') === ListingType::Rent->value ? 'listing.rent' : 'listing.sale';

    return redirect()->route($route, $request->except('type'), 301);
});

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

// Enquiries. Sending is limited per user (see AppServiceProvider).
Route::middleware('auth')->group(function () {
    Route::post('/listing/{listing}/enquiry', [EnquiryController::class, 'store'])
        ->name('listing.enquiry.store')
        // "verified" sends people who haven't confirmed their email to a page
        // that explains it, and back here afterwards.
        ->middleware(['verified', 'throttle:enquiries']);

    // The "Log in to contact the owner" button points here. The auth
    // middleware sends guests to log in first, then back to this URL, which
    // returns them to the listing's contact form.
    Route::get('/listing/{listing}/contact', fn (Listing $listing) => redirect(route('listing.show', $listing).'#contact'))
        ->name('listing.contact');

    // Same idea for a guest's heart button: log in, then back to the listing
    // to save it. (Not saved automatically: a GET request shouldn't change
    // data, and they may have changed their mind.)
    Route::get('/listing/{listing}/sign-in', fn (Listing $listing) => redirect()->route('listing.show', $listing))
        ->name('listing.sign-in');

    Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');

    // Drafts: publish (POST) or turn back into a draft (DELETE).
    Route::post('/listing/{listing}/publish', [ListingPublicationController::class, 'store'])
        ->middleware('verified')
        ->name('listing.publish');
    Route::delete('/listing/{listing}/publish', [ListingPublicationController::class, 'destroy'])->name('listing.unpublish');

    // Mark as sold or rented (POST), or put back on the market (DELETE).
    Route::post('/listing/{listing}/close', [ListingClosureController::class, 'store'])->name('listing.close');
    Route::delete('/listing/{listing}/close', [ListingClosureController::class, 'destroy'])->name('listing.reopen');

    // Favourites: the heart button saves (POST) or unsaves (DELETE).
    Route::get('/saved', [FavouriteController::class, 'index'])->name('favourites.index');
    Route::post('/listing/{listing}/favourite', [FavouriteController::class, 'store'])->name('listing.favourite.store');
    Route::delete('/listing/{listing}/favourite', [FavouriteController::class, 'destroy'])->name('listing.favourite.destroy');

    // Saved searches: Buy/Rent filters with email alerts.
    Route::get('/saved/searches', [SavedSearchController::class, 'index'])->name('searches.index');
    Route::post('/saved/searches', [SavedSearchController::class, 'store'])->name('searches.store');
    Route::patch('/saved/searches/{savedSearch}', [SavedSearchController::class, 'update'])->name('searches.update');
    Route::delete('/saved/searches/{savedSearch}', [SavedSearchController::class, 'destroy'])->name('searches.destroy');

    // A guest's "Save this search": log in, then back to the same results.
    Route::get('/saved/searches/sign-in/{listingType}', fn (Request $request, string $listingType) => redirect()->route('listing.'.$listingType, $request->query()))
        ->whereIn('listingType', ['sale', 'rent'])
        ->name('searches.sign-in');

    Route::patch('/enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');
});

// Save a new photo order (the first photo is the cover). Declared before the
// resource so "order" isn't read as an {image} id.
Route::put('/listing/{listing}/image/order', [ListingImageController::class, 'reorder'])
    ->name('listing.image.reorder')
    ->middleware('auth');

// Nested resource: /listing/{listing}/image/... scoped() makes Laravel check
// that the {image} in the URL really belongs to that {listing} (404 if not).
Route::resource('listing.image', ListingImageController::class)
    ->only(['create', 'store', 'destroy'])
    ->scoped()
    ->middleware('auth');

// Not "verified": drafts can be prepared before confirming the email.
Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Called by a program, not a browser: no session, and a secret token instead
// of CSRF protection.
Route::post('/tasks/daily', DailyTaskController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:10,1')
    ->name('tasks.daily');

Route::inertia('/privacy', 'Privacy')->name('privacy');
Route::inertia('/terms', 'Terms')->name('terms');

Route::get('/contact', [ContactController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');

// Admin. can:admin checks the "admin" gate (AppServiceProvider): 403 for
// everyone else. The controllers also check a policy for each action.
Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/listings')->name('index');
    Route::get('/listings', [AdminListingController::class, 'index'])->name('listings.index');
    Route::post('/listings/{listing}/takedown', [TakedownController::class, 'store'])->name('listings.takedown.store');
    Route::delete('/listings/{listing}/takedown', [TakedownController::class, 'destroy'])->name('listings.takedown.destroy');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/suspension', [SuspensionController::class, 'store'])->name('users.suspension.store');
    Route::delete('/users/{user}/suspension', [SuspensionController::class, 'destroy'])->name('users.suspension.destroy');
});

require __DIR__.'/auth.php';
