# AI Guide

Read every guide whose scope matches the task:

- `.ai/docs/overview.md` — planning, changing, reviewing, or documenting package behavior, public APIs, architecture, or component responsibilities
- `.ai/docs/testing.md` — changing or reviewing behavior or tests, choosing test placement or names, or verifying code changes

<skeleton-maintenance>
<!-- Removed automatically by configure.php during package initialization. -->
## Skeleton Repository Purpose

This repository is a Laravel package skeleton intended to be copied and configured by end users. The skeleton must be easy to rebrand (Composer name, namespaces, service provider, and config file key) and should work out of the box with the example test.

## Skeleton Conventions

- Default placeholder package name: `vendor-slug/package-slug`.
- Default placeholder namespace: `VendorName\PackageName`.
- The service provider class should follow the package name (e.g., `PackageNameServiceProvider`).
- The example test should always be discoverable after running configuration and autoload refresh.
- By default, the skeleton should target the two latest PHP versions and the two latest Laravel versions.

## Configuration Script

- `configure.php` is the primary entry point for renaming (interactive-only, no CLI flags).
- Prompts for vendor, package, namespace, description, author name, author email, copyright holder, and license.
- Defaults are derived from: GitHub username (`gh` CLI), folder name, `git config`, and current `composer.json` values.
- `--namespace` is derived from vendor/package if not overridden.
- Updates `composer.json` including `authors` array (if author name/email provided), `LICENSE.md`, and provider/config file names. It removes `<skeleton-maintenance>` sections from `AGENTS.md` and `README.md`, replacing the README header with the configured package name and description.

</skeleton-maintenance>
