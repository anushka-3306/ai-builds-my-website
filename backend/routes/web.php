<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
use App\Http\Controllers\PublicWebsiteController;

Route::get('/sites/{slug}', [PublicWebsiteController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->name('published-websites.show');