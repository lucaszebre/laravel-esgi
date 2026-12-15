<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MealPlanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ShoppingListController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Language switch (guests too)
Route::post('/locale', LocaleController::class)->name('locale.update');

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

    Route::get('/planner', [MealPlanController::class, 'index'])
        ->name('planner.index');

    Route::post('/planner', [MealPlanController::class, 'store'])
        ->name('planner.store');

    Route::delete('/planner/{mealPlan}', [MealPlanController::class, 'destroy'])
        ->name('planner.destroy');
    Route::get('/shopping-list', [ShoppingListController::class, 'index'])
        ->name('shopping-list.index');
    // create, store, edit, update, destroy (index + show are public, above)
    Route::resource('recipes', RecipeController::class)->except(['index', 'show']);

    // Shallow nested resource: POST /recipes/{recipe}/reviews, DELETE /reviews/{review}
    Route::resource('recipes.reviews', ReviewController::class)->only(['store', 'destroy'])->shallow();

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markAllAsRead'])->name('notifications.read');

    Route::post('/recipes/{recipe}/favorite', [FavoriteController::class, 'toggle'])
        ->whereNumber('recipe')
        ->name('recipes.favorite');

    Route::get('/favorites', [FavoriteController::class, 'index'])
        ->name('favorites.index');
});

// Admin area: /admin/..., route names admin.*, custom "admin" middleware (bootstrap/app.php)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/categories')->name('home');

    Route::resource('categories', Admin\CategoryController::class)->except('show');

    Route::get('/trash', [Admin\TrashController::class, 'index'])->name('trash.index');
    Route::patch('/trash/{recipe}/restore', [Admin\TrashController::class, 'restore'])->withTrashed()->name('trash.restore');
    Route::delete('/trash/{recipe}', [Admin\TrashController::class, 'destroy'])->withTrashed()->name('trash.destroy');
});

Route::get('/users/{user}', [UserProfileController::class, 'show'])
    ->whereNumber('user')
    ->name('users.show');
