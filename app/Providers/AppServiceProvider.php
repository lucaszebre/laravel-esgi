<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gate (not tied to a model, unlike policies): @can('admin') in Blade, Gate::allows('admin').
        Gate::define('admin', fn (User $user) => $user->is_admin);

        // Review comments go into emails: render user text as text, not as Markdown links/images.
        Markdown::withSecuredEncoding();
    }
}
