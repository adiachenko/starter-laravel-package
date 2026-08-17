<?php

declare(strict_types=1);

// ============================================================================
// Helper Functions
// ============================================================================

/** @return resource|null */
function terminalInput()
{
    if (! function_exists('posix_isatty')) {
        return null;
    }

    if (posix_isatty(STDIN)) {
        return STDIN;
    }

    $terminal = @fopen('/dev/tty', 'r');

    if ($terminal === false) {
        return null;
    }

    if (posix_isatty($terminal)) {
        return $terminal;
    }

    fclose($terminal);

    return null;
}

function isInteractive(): bool
{
    $input = terminalInput();

    if ($input === null) {
        return false;
    }

    if ($input !== STDIN) {
        fclose($input);
    }

    return true;
}

function shellExec(string $command): ?string
{
    $output = @shell_exec("$command 2>/dev/null");

    if ($output === null || $output === false) {
        return null;
    }

    $output = trim($output);

    return $output !== '' ? $output : null;
}

function executeCommand(string $command): int
{
    passthru($command, $exitCode);

    return $exitCode;
}

function gitConfig(string $key, callable $runCommand): ?string
{
    return $runCommand("git config $key");
}

function githubUsername(callable $runCommand): ?string
{
    return $runCommand('gh api user --jq .login');
}

function studly(string $value): string
{
    return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $value)));
}

function loadComposer(string $path): array
{
    $contents = file_get_contents($path);

    if ($contents === false) {
        fwrite(STDERR, "Unable to read composer.json at $path.\n");
        exit(1);
    }

    try {
        return json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        fwrite(STDERR, 'Invalid composer.json: '.$exception->getMessage()."\n");
        exit(1);
    }
}

function saveComposer(string $path, array $composer): void
{
    file_put_contents(
        $path,
        json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL
    );
}

function replaceInFile(string $path, array $replacements): void
{
    if (! file_exists($path)) {
        return;
    }

    $contents = file_get_contents($path);

    if ($contents === false) {
        return;
    }

    $updated = str_replace(array_keys($replacements), array_values($replacements), $contents);

    if ($updated !== $contents) {
        file_put_contents($path, $updated);
    }
}

function readInput(string $question): string
{
    $input = terminalInput();

    if ($input === null) {
        return '';
    }

    fwrite(STDOUT, $question);

    $value = fgets($input);

    if ($input !== STDIN) {
        fclose($input);
    }

    return $value === false ? '' : $value;
}

function prompt(string $label, string $default, callable $readInput): string
{
    $hint = $default !== '' ? " [$default]" : '';
    $value = trim($readInput("$label$hint: "));

    return $value !== '' ? $value : $default;
}

function promptRequired(string $label, string $default, callable $readInput): string
{
    while (true) {
        $value = prompt($label, $default, $readInput);

        if ($value !== '') {
            return $value;
        }

        fwrite(STDERR, "$label is required.\n");
    }
}

function promptLicense(string $currentLicense, callable $readInput): string
{
    $defaultChoice = strtolower(trim($currentLicense)) === 'proprietary' ? '2' : '1';

    while (true) {
        $choice = trim($readInput("License (1=MIT, 2=proprietary) [$defaultChoice]: "));

        if ($choice === '') {
            $choice = $defaultChoice;
        }

        $license = match ($choice) {
            '1' => 'MIT',
            '2' => 'proprietary',
            default => null,
        };

        if ($license !== null) {
            return $license;
        }

        fwrite(STDERR, "Please enter 1 or 2.\n");
    }
}

// ============================================================================
// Workflow Functions
// ============================================================================

function gatherInputs(array $composer, string $rootPath, callable $readInput, callable $runCommand): array
{
    $currentPackage = $composer['name'] ?? 'vendor-slug/package-slug';
    $currentDescription = $composer['description'] ?? '';
    $currentLicense = is_string($composer['license'] ?? null) ? $composer['license'] : 'MIT';

    $defaultAuthorName = gitConfig('user.name', $runCommand) ?? '';

    $vendor = strtolower(promptRequired('Vendor', githubUsername($runCommand) ?? '', $readInput));
    $package = strtolower(promptRequired('Package', basename($rootPath), $readInput));

    $derivedNamespace = studly($vendor).'\\'.studly($package);
    $namespace = trim(prompt('Namespace', $derivedNamespace, $readInput), '\\');

    $description = prompt('Description', $currentDescription, $readInput);
    $authorName = prompt('Author Name', $defaultAuthorName, $readInput);
    $authorEmail = prompt('Author Email', gitConfig('user.email', $runCommand) ?? '', $readInput);
    $copyright = prompt('Copyright Holder', $defaultAuthorName, $readInput);
    $license = promptLicense($currentLicense, $readInput);

    return [
        'currentPackage' => $currentPackage,
        'vendor' => $vendor,
        'package' => $package,
        'newPackage' => "$vendor/$package",
        'namespace' => $namespace,
        'description' => $description,
        'authorName' => $authorName,
        'authorEmail' => $authorEmail,
        'copyright' => $copyright,
        'license' => $license,
    ];
}

function buildReplacements(array $inputs, array $composer, string $rootPath): array
{
    $currentNamespace = array_key_first($composer['autoload']['psr-4'] ?? ['VendorName\\PackageName\\' => 'src/']);
    $currentTestNamespace = array_key_first($composer['autoload-dev']['psr-4'] ?? ['VendorName\\PackageName\\Tests\\' => 'tests/']);
    $currentProviderClass = $composer['extra']['laravel']['providers'][0] ?? $currentNamespace.'StarterLaravelPackageServiceProvider';
    $currentProviderBase = substr($currentProviderClass, strrpos($currentProviderClass, '\\') + 1);

    $configFiles = glob($rootPath.'/config/*.php');
    $currentConfigFile = $configFiles[0] ?? $rootPath.'/config/starter-laravel-package.php';
    $currentConfigKey = pathinfo($currentConfigFile, PATHINFO_FILENAME);

    $newBaseName = studly($inputs['package']);
    $newProviderBase = $newBaseName.'ServiceProvider';
    $newProviderClass = $inputs['namespace'].'\\'.$newProviderBase;
    $newConfigKey = $inputs['package'];
    $newConfigFile = $rootPath.'/config/'.$newConfigKey.'.php';

    $currentSlug = substr($inputs['currentPackage'], strpos($inputs['currentPackage'], '/') + 1);

    $currentNamespaceBase = rtrim($currentNamespace, '\\');
    $currentTestNamespaceBase = rtrim($currentTestNamespace, '\\');
    $newNamespaceBase = rtrim($inputs['namespace'], '\\');

    $replacements = [
        $inputs['currentPackage'] => $inputs['newPackage'],
        $currentSlug => $inputs['package'],
        $currentNamespaceBase.'\\' => $newNamespaceBase.'\\',
        $currentNamespaceBase => $newNamespaceBase,
        $currentTestNamespaceBase.'\\' => $newNamespaceBase.'\\Tests\\',
        $currentTestNamespaceBase => $newNamespaceBase.'\\Tests',
        $currentProviderClass => $newProviderClass,
        $currentProviderBase => $newProviderBase,
        $currentConfigKey.'-config' => $newConfigKey.'-config',
        "'$currentConfigKey'" => "'$newConfigKey'",
        $currentConfigKey.'.php' => $newConfigKey.'.php',
    ];

    return [
        'replacements' => $replacements,
        'currentProviderBase' => $currentProviderBase,
        'newProviderBase' => $newProviderBase,
        'newProviderClass' => $newProviderClass,
        'currentConfigFile' => $currentConfigFile,
        'newConfigFile' => $newConfigFile,
        'currentNamespace' => $currentNamespace,
        'currentTestNamespace' => $currentTestNamespace,
        'newNamespaceBase' => $newNamespaceBase,
    ];
}

function updateFiles(array $replacements, string $currentProviderBase, string $currentConfigFile, string $rootPath = __DIR__): void
{
    $files = [
        $rootPath.'/src/'.$currentProviderBase.'.php',
        $rootPath.'/tests/TestCase.php',
        $rootPath.'/tests/Unit/'.$currentProviderBase.'Test.php',
        $rootPath.'/tests/Pest.php',
        $currentConfigFile,
        $rootPath.'/README.md',
        $rootPath.'/testbench.yaml',
    ];

    foreach ($files as $file) {
        replaceInFile($file, $replacements);
    }
}

function updateComposerJson(string $path, array $inputs, array $composer, array $replacementData): void
{
    $composer['name'] = $inputs['newPackage'];

    if ($inputs['description'] !== '') {
        $composer['description'] = $inputs['description'];
    }

    $composer['license'] = $inputs['license'];

    $author = array_filter([
        'name' => $inputs['authorName'],
        'email' => $inputs['authorEmail'],
    ], fn (string $value): bool => $value !== '');

    if ($author !== []) {
        $composer['authors'] = [$author];
    }

    unset($composer['autoload']['psr-4'][$replacementData['currentNamespace']]);
    $composer['autoload']['psr-4'][$replacementData['newNamespaceBase'].'\\'] = 'src/';

    unset($composer['autoload-dev']['psr-4'][$replacementData['currentTestNamespace']]);
    $composer['autoload-dev']['psr-4'][$replacementData['newNamespaceBase'].'\\Tests\\'] = 'tests/';

    $composer['extra']['laravel']['providers'] = [$replacementData['newProviderClass']];

    saveComposer($path, $composer);
}

function removeConfigureComposerScript(string $path): void
{
    $composer = loadComposer($path);

    unset($composer['scripts']['configure']);

    saveComposer($path, $composer);
}

function renameFiles(array $replacementData, string $rootPath): void
{
    $renames = [
        $rootPath.'/src/'.$replacementData['currentProviderBase'].'.php' => $rootPath.'/src/'.$replacementData['newProviderBase'].'.php',
        $replacementData['currentConfigFile'] => $replacementData['newConfigFile'],
        $rootPath.'/tests/Unit/'.$replacementData['currentProviderBase'].'Test.php' => $rootPath.'/tests/Unit/'.$replacementData['newProviderBase'].'Test.php',
    ];

    foreach ($renames as $from => $to) {
        if ($from !== $to && file_exists($from)) {
            rename($from, $to);
        }
    }
}

function removeConfigurationFiles(string $rootPath): void
{
    foreach ([
        $rootPath.'/tests/Unit/ConfigureTest.php',
        $rootPath.'/configure.php',
    ] as $path) {
        if (file_exists($path) && ! @unlink($path)) {
            throw new RuntimeException("Unable to delete $path.");
        }
    }
}

const MIT_LICENSE_TEMPLATE = <<<'TEXT'
The MIT License (MIT)

Copyright (c) <Year> <Copyright Holder>

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in
all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN
THE SOFTWARE.
TEXT;

const PROPRIETARY_LICENSE_TEMPLATE = <<<'TEXT'
Copyright (c) <Year> <Copyright Holder>
All rights reserved.

This software and associated documentation files (the "Software") are proprietary
and confidential.

You are granted a limited, non-exclusive, non-transferable license to use the
Software for your own internal purposes only.

You may not copy, modify, distribute, sublicense, sell, or make the Software
available to any third party.

Any unauthorized use terminates this license.
TEXT;
const SKELETON_MAINTENANCE_TAG = 'skeleton-maintenance';

function licenseTemplate(string $license): string
{
    return $license === 'MIT' ? MIT_LICENSE_TEMPLATE : PROPRIETARY_LICENSE_TEMPLATE;
}

function updateLicense(string $copyright, string $license, string $rootPath): void
{
    $licensePath = $rootPath.'/LICENSE.md';

    if (! file_exists($licensePath)) {
        return;
    }

    $year = date('Y');
    $holder = $copyright ?: 'Copyright Holder';
    $template = licenseTemplate($license);
    $contents = str_replace(['<Year>', '<Copyright Holder>'], [$year, $holder], $template);

    file_put_contents($licensePath, $contents.PHP_EOL);
}

function stripAgentsSkeletonMaintenanceSection(string $contents): string
{
    return stripTaggedSection($contents, SKELETON_MAINTENANCE_TAG);
}

function stripTaggedSection(string $contents, string $tag): string
{
    $pattern = sprintf('/\n*<%s>\R.*?\R<\/%s>\n*/s', preg_quote($tag, '/'), preg_quote($tag, '/'));
    $updated = preg_replace($pattern, "\n\n", $contents, 1);

    if ($updated === null || $updated === $contents) {
        return $contents;
    }

    $updated = preg_replace("/\n{3,}/", "\n\n", $updated);

    return rtrim($updated).PHP_EOL;
}

function updateReadme(string $title, string $description, string $rootPath): void
{
    $readmePath = $rootPath.'/README.md';

    if (! file_exists($readmePath)) {
        return;
    }

    $contents = file_get_contents($readmePath);

    if ($contents === false) {
        return;
    }

    $contents = stripTaggedSection($contents, SKELETON_MAINTENANCE_TAG);

    $heading = "# $title\n\n".($description !== '' ? $description."\n" : '');

    $contents = preg_replace('/\A\s*/', $heading."\n", $contents);

    file_put_contents($readmePath, $contents);
}

function updateAgentsGuide(string $rootPath): void
{
    $agentsPath = $rootPath.'/AGENTS.md';

    if (! file_exists($agentsPath)) {
        return;
    }

    $contents = file_get_contents($agentsPath);

    if ($contents === false) {
        return;
    }

    file_put_contents($agentsPath, stripAgentsSkeletonMaintenanceSection($contents));
}

function refreshComposerAutoload(string $rootPath, callable $executeCommand): bool
{
    $composerBinary = getenv('COMPOSER_BINARY');
    $composerCommand = is_string($composerBinary) && $composerBinary !== ''
        ? escapeshellarg($composerBinary)
        : 'composer';

    return $executeCommand($composerCommand.' dump-autoload --working-dir='.escapeshellarg($rootPath)) === 0;
}

function configurePackage(string $rootPath, array $inputs, array $composer, callable $executeCommand): bool
{
    $replacementData = buildReplacements($inputs, $composer, $rootPath);

    updateFiles($replacementData['replacements'], $replacementData['currentProviderBase'], $replacementData['currentConfigFile'], $rootPath);
    updateComposerJson($rootPath.'/composer.json', $inputs, $composer, $replacementData);
    renameFiles($replacementData, $rootPath);
    updateLicense($inputs['copyright'], $inputs['license'], $rootPath);
    updateReadme(studly($inputs['package']), $inputs['description'], $rootPath);
    updateAgentsGuide($rootPath);

    if (! refreshComposerAutoload($rootPath, $executeCommand)) {
        return false;
    }

    removeConfigurationFiles($rootPath);
    removeConfigureComposerScript($rootPath.'/composer.json');

    return true;
}

function main(string $rootPath = __DIR__): int
{
    if (! isInteractive()) {
        fwrite(STDERR, "This script must be run interactively.\n");

        return 1;
    }

    $composerPath = $rootPath.'/composer.json';
    $composer = loadComposer($composerPath);

    $inputs = gatherInputs($composer, $rootPath, 'readInput', 'shellExec');

    if (! configurePackage($rootPath, $inputs, $composer, 'executeCommand')) {
        fwrite(STDERR, "Unable to refresh Composer autoload files. Configuration files were kept.\n");

        return 1;
    }

    fwrite(STDOUT, 'Configured package '.$inputs['newPackage'].".\n");

    return 0;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(main());
}
