<skeleton-maintenance>

<!-- Removed automatically by configure.php during package initialization. -->

# Starter Laravel Package

[![Tests](https://github.com/adiachenko/starter-laravel-package/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/adiachenko/starter-laravel-package/actions/workflows/tests.yml)

A starting point for building Laravel packages with modern defaults:

- PHP `8.4` and `8.5`
- Laravel `12` and `13`
- Pest + Orchestra Testbench for package testing
- Pint, PHPStan, and Rector for quality checks

> Version policy: this skeleton tracks the two latest stable PHP and Laravel versions.

## Quick Start

Use this repository as a template for your package, then run the interactive configurator.

```bash
# Replace <package-slug> with your package folder name
git clone https://github.com/adiachenko/starter-laravel-package.git <package-slug>
cd <package-slug>

# Rebrand the skeleton
composer configure
```

After configuration is complete, start your own clean history:

```bash
rm -rf .git
git init
git add -A
git commit -m "Initial commit"
```

## Configure Script: What It Changes

The script (`composer configure`) is interactive-only. Each prompt shows a default value in square brackets, and pressing Enter accepts that default.
It asks for:

- Vendor
- Package
- Namespace
- Description
- Author name
- Author email
- Copyright holder
- License (MIT or proprietary)

It then applies the package identity across the skeleton:

- `composer.json` (name, namespace, provider, description, authors)
- Service provider class/file naming
- Config file naming and key wiring
- `LICENSE.md`
- `AGENTS.md` and `README.md` skeleton cleanup by removing tagged sections
- Removes the configuration-only `configure.php` and `tests/Unit/ConfigureTest.php` files

</skeleton-maintenance>

## Installation

```bash
composer require vendor-slug/package-slug
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag=starter-laravel-package-config
```

Resulting file: `config/starter-laravel-package.php`

## Contributing

### Setup

```bash
git clone https://github.com/vendor-slug/package-slug.git
cd package-slug
composer install
npm install
```

### Git Hooks

Install project hooks:

```bash
sh install-git-hooks.sh
```

Installed hooks:

- `pre-commit` runs `composer format:check`
- `pre-push` runs `composer analyse`

If you use [Fork](https://git-fork.com/), set `Fork → Preferences → Git → Env mode` to `System Shell` ([details](https://github.com/fork-dev/Tracker/issues/996#issuecomment-2675018977)) for Git hooks to work correctly.

## Development Commands

Run the main development checks with:

- `composer test` — run the default test suites.
- `composer format` — format files.
- `composer analyse` — run static analysis.

Additional scripts for external test suite, refactoring, mutation testing, coverage, and Laravel Herd are available in [`composer.json`](composer.json). Mutation testing and coverage require Xdebug in coverage mode or enabled PCOV.

### Testing Lower Dependency Versions

To validate compatibility with Laravel 12 without editing `composer.json`:

```bash
composer update illuminate/contracts:^12.0 orchestra/testbench:^10.0 pestphp/pest:^4.0 pestphp/pest-plugin-laravel:^4.0 -W
```

The Pest 5 upgrade is deferred until after Laravel 12 support is dropped due to [pestphp/pest#1772](https://github.com/pestphp/pest/pull/1772).

## Claude Setup (Optional)

Claude-specific files are ignored so the repository can keep `AGENTS.md` and `.agents/skills` as its canonical agent guidance. Expose them to Claude Code with local symlinks:

```bash
ln -s AGENTS.md CLAUDE.md

mkdir -p .claude
ln -s ../.agents/skills .claude/skills
```

## Editor Setup (Optional)

### VSCode/Cursor

VSCode and Cursor automatically load the shared configuration from `.vscode/` and suggest the recommended extensions for installation. The config does not prescribe a PHP language server, so install whichever extension you prefer.

### Zed

Zed automatically loads the shared settings from `.zed/settings.json`.

Suggested extensions have to be installed manually: [EditorConfig](https://zed.dev/extensions/editorconfig), [PHP](https://zed.dev/extensions/php), [Laravel](https://zed.dev/extensions/laravel-official).

The config does not prescribe a PHP LSP, so [configure whichever you prefer](https://zed.dev/docs/languages/php) in Zed user settings.

### PhpStorm

Recommended setup for consistent formatting:

- `Settings | Editor | Code Style`: ensure "Enable EditorConfig support" is checked.
- `Settings | PHP | Quality Tools | Laravel Pint`: set "Path to pint.json" to `pint.json` and select "defined in pint.json" as the ruleset
- `Settings | PHP | Quality Tools`: set Laravel Pint as external formatter
- `Settings | Tools | Actions on Save`: enable reformat on save
- `Settings | Languages & Frameworks | JavaScript | Prettier`: use automatic config, enable "Run on save", and prefer Prettier config. Include `md` in Prettier file extensions.
