<?php

namespace MuaUnionOauth\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use MuaUnionOauth\Controllers\OauthController;

class OauthServiceProvider extends ServiceProvider
{
    public function boot()
    {
        Route::middleware('web')->group(function () {
            Route::get('auth/union', [OauthController::class, 'redirect']);
            Route::get('auth/union/callback', [OauthController::class, 'callback']);
        });
    }
}
