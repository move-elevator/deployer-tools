# AGENTS.md

Guidance for coding agents working in this repository.

## Project overview

Deployer Tools (`move-elevator/deployer-tools`) is a PHP library of [Deployer](https://deployer.org/) recipes, maintained for move:elevator projects and not intended for general external use. It bundles reusable deployment recipes for TYPO3 and Symfony applications plus standalone tasks (notifications, database backup, security checks, requirement checks, feature-branch deployment).

The repository is the library itself: task definitions are loaded via `require_once` into a consuming project's `deploy.php`. There is no application runtime here.

- PHP `^8.1`, `deployer/deployer` `^8.0`, `sourcebroker/deployer-extended` `^24.2`, `sourcebroker/deployer-loader` `^5.0`
- Optional dependency: `mittwald/api-client`

## Structure

Two kinds of code with different conventions:

- `src/` holds PSR-4 autoloaded classes (`MoveElevator\DeployerTools\{Database,Utility}`), typed, with `declare(strict_types=1)`.
- `deployer/` holds procedural Deployer recipe files (`namespace Deployer;`, `task()`, `set()`, `get()`, `run()`), chained via `require_once`. Only the `Loader` classes in `deployer/symfony/` and `deployer/typo3/` are autoloaded.
- `tests/` holds the PHPUnit suite.
- `docs/` holds one Markdown file per recipe (`FEATURE.md`, `DATABASE.md`, `TYPO3.md`, and others).
- `autoload.php` in the root is the entrypoint for the app-agnostic recipes.

Recipes under `deployer/`: `backup`, `build`, `debug`, `dev`, `feature`, `notification`, `requirements`, `rsync`, `security`, `symfony`, `sync`, `typo3`. Recipe directories are structured consistently where applicable:

- `config/set.php`: Deployer `set()` defaults
- `config/options.php`: CLI options and arguments
- `task/*.php`: one file per `task('name', ...)`
- `functions.php`: recipe-local helpers
- `autoload.php`: entrypoint that chains config and tasks in dependency order
- `example/`: reference `deploy.php.dist`, `hosts.yaml` and templates
- `dist/`: scaffolding shipped to the target server

`symfony` and `typo3` are application-specific recipes. Their `Loader.php` bootstraps `recipe/common.php` and `sourcebroker/deployer-extended`. Their `autoload.php` resolves the vendor root explicitly because it is required from inside `vendor/`.

Key classes in `src/`:

- `Database/`: `ManagerInterface` with three interchangeable managers (`Root`, `Simple`, `MittwaldApi`), selected via `set('database_manager_type', ...)`. Configuration is documented in `docs/DATABASE.md`.
- `Utility/`: `EnvUtility` (parses a remote `.env` over SSH), `VarUtility` (resolves database credentials by convention), `FeatureUtility`, `DevPackageUtility` (reads `dev-package-names` from `vendor/composer/installed.json`, used by `deployer/rsync/task/check_dev_packages.php`).

Feature-branch deployment (`deployer/feature/`, documented in `docs/FEATURE.md`) runs isolated instances of one application on a host, keyed by `--feature=`.

## Development commands

```bash
composer install
composer lint          # composer normalize --dry-run, editorconfig-cli (ec), php-cs-fixer --dry-run
composer fix           # same tools, applying fixes
composer sca:php       # phpstan analyse --memory-limit=2G
composer migration     # rector process -c rector.php
composer test          # phpunit
```

## Testing

A small PHPUnit suite in `tests/Unit` covers the pure functions: `FeatureUtility::normalize()`, `AbstractManager::getDatabaseName()` and the parsing helpers of `deployer/requirements/functions.php`. Run it with `composer test`. `tests/bootstrap.php` loads only `deployer/functions.php` and `deployer/requirements/functions.php` (they define functions and constants without side effects) and creates an empty Deployer instance so `get()`/`set()` work. Tasks and anything that needs a host or SSH are not tested. The suite runs in its own workflow (`.github/workflows/tests.yml`) because the shared CGL workflow has no test step.

## Code style and static analysis

- PHP CS Fixer (`.php-cs-fixer.php`): `konradmichalik/php-cs-fixer-preset` with the file header generated from `composer.json`, applied to `src/`, `deployer/` and `tests/`. `deployer/*/dist/` is excluded because it is copied to the target server. `declare_strict_types`, `fully_qualified_strict_types` and `final_public_method_for_abstract_class` are off (the last one keeps manager hooks such as `resolveDatabaseName()` overridable), see the comments in the config.
- PHPStan level 5 on `src/` and `deployer/`. `src/Database/Manager/MittwaldApi.php` is excluded because it needs the optional `mittwald/api-client`.
- Rector via `eliashaeussler/rector-config`, PHP 8.1 target.
- Rector is scoped to `src/`.
- EditorConfig is enforced through `ec` (`.editorconfig`).

CI (`.github/workflows/cgl.yml`) calls a shared reusable workflow on pushes to `main` and `renovate/**` and on pull requests with PHP 8.3 for lint and static analysis. `release.yml` runs a shared release workflow on tag push.

## Git workflow

- Commit format: `<type>: <description>`
- Types: `feat`, `fix`, `refactor`, `docs`, `test`, `chore`, `perf`, `ci`
- No co-author trailers
- One commit per logical change
