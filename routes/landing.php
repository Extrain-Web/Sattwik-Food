<?php

use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

/*
 * Admin-built landing pages at /{slug} (e.g. /gawa-ghee). Loaded last (see
 * bootstrap/app.php) so every real page and the admin panel always win.
 */
Route::get('/{landingPage:slug}', [LandingController::class, 'show'])
    ->where('landingPage', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('landing.show');

Route::post('/{landingPage:slug}/order', [LandingController::class, 'order'])
    ->where('landingPage', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware('throttle:10,1,landing-order')
    ->name('landing.order');
