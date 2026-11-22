<?php

namespace App\Providers;

use App\Enums\IssuanceCategory;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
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
        // Adding, editing and deleting records is for administrators; users only read.
        Gate::define('edit-records', fn (User $user) => $user->role === UserRole::Admin);
        Gate::define('use-module', fn (User $user, string $module) => Modules::allows($user->role, $module));

        // A category is addressed by its slug in the URL.
        Route::bind('category', fn (string $slug) => IssuanceCategory::fromSlug($slug) ?? abort(404));
    }
}
