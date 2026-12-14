<?php

use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\RecipeController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

/*
| Every route here is prefixed with /api and uses the "api" middleware group.
| Rate limiters "api" and "tokens" are defined in AppServiceProvider.
*/

Route::name('api.')->middleware('throttle:api')->group(function () {
    // Log in: returns a Sanctum token (stricter limit against password guessing)
    Route::post('/tokens', [TokenController::class, 'store'])->middleware('throttle:tokens')->name('tokens.store');

    // Public, read-only
    Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
    Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->whereNumber('recipe')->name('recipes.show');

    // Need "Authorization: Bearer <token>"
    Route::middleware('auth:sanctum')->group(function () {
        Route::delete('/tokens', [TokenController::class, 'destroy'])->name('tokens.destroy');
        Route::get('/me', [MeController::class, 'show'])->name('me');
        Route::get('/me/meal-plans', [MeController::class, 'mealPlans'])->name('me.meal-plans');
    });
});
