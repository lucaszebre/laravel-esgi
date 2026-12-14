<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
// whereNumber: so /recipes/create (issue #2) doesn't get caught by this route
Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->whereNumber('recipe')->name('recipes.show');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::post('/recipes/{recipe}/favorite', [FavoriteController::class, 'toggle'])
        ->whereNumber('recipe')
        ->name('recipes.favorite');

    Route::get('/favorites', [FavoriteController::class, 'index'])
        ->name('favorites.index');
});

Route::get('/users/{user}', [UserProfileController::class, 'show'])
    ->whereNumber('user')
    ->name('users.show');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    // TODO (see README "Work split"): recipes, reviews, favorites, meal plan, shopping list
});
