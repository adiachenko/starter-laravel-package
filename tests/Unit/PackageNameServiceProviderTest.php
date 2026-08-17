<?php

declare(strict_types=1);

use VendorName\PackageName\PackageNameServiceProvider;

test('registers the service provider', function (): void {
    expect(app()->getProviders(PackageNameServiceProvider::class))
        ->not->toBeEmpty();
});
