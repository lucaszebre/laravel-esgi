<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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

        // Rate limiters used by routes/api.php (throttle:api, throttle:tokens). Over the limit: 429.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('tokens', function (Request $request) {
            $email = $request->input('email'); // not validated yet: may be missing or an array

            return Limit::perMinute(5)->by($request->ip().'|'.(is_string($email) ? Str::lower($email) : ''));
        });

        // Review comments go into emails: render user text as text, not as Markdown links/images.
        Markdown::withSecuredEncoding();
    }
}
