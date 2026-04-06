<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\FacebookBusinessManagerOAuthController;
use Illuminate\Support\Facades\Route;

// Route::get('/', fn () => view('welcome'));

Route::middleware(['auth'])->prefix('facebook/oauth')->as('facebook.oauth.')->group(function (): void {
    Route::get('/callback', [FacebookBusinessManagerOAuthController::class, 'callback'])->name('callback');
    Route::get('/error', [FacebookBusinessManagerOAuthController::class, 'error'])->name('error');
});
