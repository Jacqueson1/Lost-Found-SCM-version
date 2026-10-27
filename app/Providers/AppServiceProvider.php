<?php

namespace App\Providers;

use App\Models\Item;
use App\Models\ItemClaim;
use App\Models\User;
use App\Policies\ItemClaimPolicy;
use App\Policies\ItemPolicy;
use App\Policies\UserPolicy;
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
        Gate::policy(Item::class, ItemPolicy::class);
        Gate::policy(ItemClaim::class, ItemClaimPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
    }
}
