<?php

use App\Http\Controllers\ListingController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/listing');

Route::resource('listing', ListingController::class);
