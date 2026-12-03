<?php

namespace App\Providers;

use App\Services\SchemaCache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(SchemaCache::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        URL::forceScheme('https');

        Gate::before(function ($user, string $ability) {
            if ($user && $user->role === 'admin') {
                return true;
            }
        });
    }
}
