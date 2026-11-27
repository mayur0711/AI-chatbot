<?php

namespace App\Providers;

use App\Models\Admin;
use App\Policies\AdminPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Admin::class, AdminPolicy::class);

        Gate::define('manage-admins', fn (Admin $admin): bool => $admin->isSuperAdmin());
        Gate::define('manage-security', fn (Admin $admin): bool => $admin->isSuperAdmin());
        Gate::define('manage-integrations', fn (Admin $admin): bool => $admin->isSuperAdmin());
        Gate::define('view-activity-logs', fn (Admin $admin): bool => $admin->isSuperAdmin());
    }
}
