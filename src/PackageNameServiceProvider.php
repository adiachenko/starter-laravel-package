<?php

declare(strict_types=1);

namespace VendorName\PackageName;

use Illuminate\Support\ServiceProvider;
use Override;

class PackageNameServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/starter-laravel-package.php', 'starter-laravel-package');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/starter-laravel-package.php' => config_path('starter-laravel-package.php'),
        ], 'starter-laravel-package-config');
    }
}
