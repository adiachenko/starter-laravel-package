<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2).'/configure.php';

test('configures the skeleton and removes the configurator after refreshing autoload files', function (): void {
    // --- Arrange ---
    $directory = copySkeletonFixture();
    $autoloadSucceeds = fn (): int => 0;

    try {
        $composer = loadComposer($directory.'/composer.json');

        // --- Act ---
        $configured = configurePackage(
            $directory,
            examplePackageInputs(),
            $composer,
            $autoloadSucceeds,
        );

        // --- Assert ---
        expect($configured)->toBeTrue();

        $composer = loadComposer($directory.'/composer.json');

        expect($composer['name'])->toBe('acme/example-package');
        expect($composer['autoload']['psr-4'])->toBe(['Acme\\ExamplePackage\\' => 'src/']);
        expect($composer['extra']['laravel']['providers'])
            ->toBe(['Acme\\ExamplePackage\\ExamplePackageServiceProvider']);
        expect($composer['scripts'])->not->toHaveKey('configure');

        expect(file_get_contents($directory.'/src/ExamplePackageServiceProvider.php'))
            ->toContain('namespace Acme\\ExamplePackage;')
            ->toContain("config/example-package.php', 'example-package'");
        expect(file_exists($directory.'/config/example-package.php'))->toBeTrue();
        expect(file_get_contents($directory.'/README.md'))
            ->toStartWith("# ExamplePackage\n\nExample package\n")
            ->not->toContain('<skeleton-maintenance>');

        expect(file_exists($directory.'/configure.php'))->toBeFalse();
        expect(file_exists($directory.'/tests/Unit/ConfigureTest.php'))->toBeFalse();
    } finally {
        deleteSkeletonFixture($directory);
    }
});

test('keeps the configurator when Composer cannot refresh autoload files', function (): void {
    // --- Arrange ---
    $directory = copySkeletonFixture();
    $autoloadFails = fn (): int => 1;

    try {
        $composer = loadComposer($directory.'/composer.json');

        // --- Act ---
        $configured = configurePackage(
            $directory,
            examplePackageInputs(),
            $composer,
            $autoloadFails,
        );

        // --- Assert ---
        expect($configured)->toBeFalse();
        expect(loadComposer($directory.'/composer.json')['scripts'])->toHaveKey('configure');
        expect(file_exists($directory.'/src/ExamplePackageServiceProvider.php'))->toBeTrue();
        expect(file_exists($directory.'/configure.php'))->toBeTrue();
        expect(file_exists($directory.'/tests/Unit/ConfigureTest.php'))->toBeTrue();
    } finally {
        deleteSkeletonFixture($directory);
    }
});

/**
 * @return array<string, string>
 */
function examplePackageInputs(): array
{
    return [
        'currentPackage' => 'vendor-slug/package-slug',
        'vendor' => 'acme',
        'package' => 'example-package',
        'newPackage' => 'acme/example-package',
        'namespace' => 'Acme\\ExamplePackage',
        'description' => 'Example package',
        'authorName' => 'Ada Lovelace',
        'authorEmail' => 'ada@example.com',
        'copyright' => 'Acme Incorporated',
        'license' => 'MIT',
    ];
}

function copySkeletonFixture(): string
{
    $source = dirname(__DIR__, 2);
    $directory = sys_get_temp_dir().'/starter-laravel-package-'.bin2hex(random_bytes(8));
    $excluded = ['.git', '.phpunit.cache', 'node_modules', 'vendor'];

    mkdir($directory);

    $files = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            fn (SplFileInfo $file): bool => $file->getPath() !== $source
                || ! in_array($file->getFilename(), $excluded, strict: true),
        ),
        RecursiveIteratorIterator::SELF_FIRST,
    );

    foreach ($files as $file) {
        $target = $directory.'/'.substr((string) $file->getPathname(), strlen($source) + 1);

        if ($file->isDir()) {
            mkdir($target, recursive: true);

            continue;
        }

        copy($file->getPathname(), $target);
    }

    return $directory;
}

function deleteSkeletonFixture(string $directory): void
{
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($files as $file) {
        if ($file->isDir()) {
            rmdir($file->getPathname());

            continue;
        }

        unlink($file->getPathname());
    }

    rmdir($directory);
}
