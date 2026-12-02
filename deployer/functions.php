<?php

/*
 * This file is part of the "deployer-tools" Composer package.
 *
 * (c) Konrad Michalik <km@move-elevator.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Deployer;

use Deployer\Exception\RunException;
use InvalidArgumentException;
use MoveElevator\DeployerTools\Utility\FeatureUtility;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;

use function in_array;
use function sprintf;
use function strlen;

function debug($message): void
{
    if (isVerbose() && !empty($message)) {
        writeln('<fg=yellow;options=bold>debug</> '.parse($message));
    }
}

function isVerbose(): bool
{
    return in_array(output()->getVerbosity(), [OutputInterface::VERBOSITY_VERBOSE, OutputInterface::VERBOSITY_VERY_VERBOSE, OutputInterface::VERBOSITY_DEBUG], true);
}

function checkVerbosity(): void
{
    if (!empty(getenv('DEPLOYER_CONFIG_VERBOSE'))) {
        output()->setVerbosity(OutputInterface::VERBOSITY_VERBOSE);
    }
}

/**
 * Whether a feature instance was addressed via --feature.
 *
 * A blank --feature= counts as absent: it would otherwise resolve to the base
 * instance path and let the feature scaffolding write into the reference stage.
 * Only null and blank strings qualify — empty() would also swallow the perfectly
 * valid feature name "0". The option itself only exists once the feature recipe
 * is loaded, hence hasOption().
 */
function featureRequested(): bool
{
    if (!input()->hasOption('feature')) {
        return false;
    }
    $feature = input()->getOption('feature');

    return null !== $feature && '' !== trim((string) $feature);
}

/**
 * Normalize a feature identifier into the flat instance name used for the deploy
 * directory, the public url segment, the url shortener symlink and the database name.
 *
 * Branch names may carry path separators ("feature/ABC-12"), which would otherwise
 * nest the instance directory and break listing, cleanup and deletion. Identifiers
 * that already consist of allowed characters only are returned unchanged.
 */
function getFeatureName(?string $feature = null): string
{
    if (null === $feature || '' === trim($feature)) {
        $feature = featureRequested() ? (string) input()->getOption('feature') : '';
    }

    return FeatureUtility::normalize($feature, isFeatureSubdomainMode());
}

/**
 * Whether feature instances get their own subdomain instead of a subpath, as configured via
 * feature_url_pattern (e.g. "https://<feature>.stage.example.com/"). A blank/unset value
 * keeps the existing subpath behaviour untouched.
 */
function isFeatureSubdomainMode(): bool
{
    return has('feature_url_pattern') && '' !== trim((string) get('feature_url_pattern'));
}

/**
 * Resolve a feature instance's public url from feature_url_pattern, substituting the
 * "<feature>" placeholder with the (already hostname-normalized) instance name.
 *
 * "{{feature}}" is rejected explicitly: Deployer's get() resolves "{{...}}" placeholders
 * eagerly, so by the time feature_url_pattern is read here it would already have been
 * substituted with whichever instance is *currently* initialized - wrong for every other
 * instance's url, e.g. in feature:list or the feature index page.
 *
 * @throws InvalidArgumentException if the pattern has no "<feature>" placeholder in its
 *                                  hostname, still contains "{{feature}}", or does not
 *                                  resolve to a valid url with a hostname short enough for
 *                                  every label
 */
function getFeatureSubdomainUrl(string $feature): string
{
    $pattern = trim((string) get('feature_url_pattern'));

    if (str_contains($pattern, '{{feature}}')) {
        throw new InvalidArgumentException('feature_url_pattern must not contain "{{feature}}", Deployer resolves "{{...}}" placeholders before the pattern is read here. Use "<feature>" instead.');
    }

    // the placeholder must sit in the hostname, not merely anywhere in the pattern - a pattern
    // like "https://stage.example.com/<feature>/" would otherwise pass, but every instance
    // would share the same host and only differ by path, which is not subdomain mode at all
    $patternHost = parse_url($pattern, \PHP_URL_HOST);
    if (empty($patternHost) || !str_contains($patternHost, '<feature>')) {
        throw new InvalidArgumentException('feature_url_pattern must contain a "<feature>" placeholder in the hostname, e.g. "https://<feature>.stage.example.com/".');
    }

    $url = str_replace('<feature>', $feature, $pattern);
    $host = parse_url($url, \PHP_URL_HOST);

    if (empty($host)) {
        throw new InvalidArgumentException("feature_url_pattern \"$pattern\" does not resolve to a valid url (missing host): \"$url\".");
    }
    foreach (explode('.', $host) as $label) {
        if (strlen($label) > 63) {
            throw new InvalidArgumentException("feature_url_pattern \"$pattern\" resolves to a hostname label longer than 63 characters: \"$label\".");
        }
    }

    return rtrim($url, '/').'/';
}

/**
 * Extend the deployer configuration with available environment variables (starting with "DEPLOYER_CONFIG_"):
 *
 * ENVIRONMENT_VARIABLE => deployer_configuration
 * e.g.
 * DEPLOYER_CONFIG_DATABASE_PASSWORD => database_password
 *
 * @throws \Deployer\Exception\Exception
 */
function prepareDeployerConfiguration(): void
{
    $environmentVariables = getenv();

    debug('Extending deployer configuration with environment variables');
    foreach ($environmentVariables as $key => $value) {
        if (str_starts_with($key, 'DEPLOYER_CONFIG_')) {
            $configName = strtolower(str_replace('DEPLOYER_CONFIG_', '', $key));

            if (has($configName)) {
                debug("Attention: overwriting existing deployer configuration '$configName' with environment variable '$key' ");
            }
            set($configName, $value);
        }
    }
}

/**
 * Check if a subcommand is available, e.g. "php bin/console", "ckeditor:install".
 *
 * @throws \Deployer\Exception\Exception
 * @throws \Deployer\Exception\RunException
 * @throws \Deployer\Exception\TimeoutException
 */
function commandSupportSubcommand(string $command, string $subcommand): bool
{
    $check = run("( $command list 2>&1 || $command --list) | grep -- $subcommand || true");
    if (empty($check)) {
        return false;
    }

    return str_contains($check, $subcommand);
}

/**
 * Check if command exists locally.
 *
 * @throws RunException
 */
function commandExistLocally(string $command): bool
{
    return testLocally("hash $command 2>/dev/null");
}

/**
 * Checks whether a local path is executable. Unlike commandExistLocally()/hash (built
 * for PATH lookups), this reliably resolves a relative path containing a slash, e.g.
 * vendor/bin/sync-tool.
 */
function isExecutableLocally(string $path): bool
{
    return testLocally('[ -x '.escapeshellarg($path).' ]');
}

/**
 * Resolves the sync tool binary to use: prefers the Composer-installed php-sync-tool
 * (https://github.com/konradmichalik/php-sync-tool) when present locally, falling back
 * to the legacy PATH-installed Python tool (db-sync-tool/file-sync-tool) otherwise.
 *
 * Lets each downstream project migrate independently by running
 * `composer require --dev konradmichalik/php-sync-tool` - no deploy.php opt-in needed.
 */
function resolveSyncTool(string $legacyBinary, string $phpBinary = 'vendor/bin/sync-tool'): string
{
    return isExecutableLocally($phpBinary) ? $phpBinary : $legacyBinary;
}

/**
 * Whether a resolved sync tool binary is php-sync-tool rather than the legacy tool.
 * Compared against the known php-sync-tool path, not path-shape - a downstream
 * project's legacy binary can itself be configured as an absolute or relative path,
 * which would otherwise be misclassified.
 */
function usingPhpSyncTool(string $resolvedBinary, string $phpBinary = 'vendor/bin/sync-tool'): bool
{
    return $resolvedBinary === $phpBinary;
}

/**
 * Checks whether a resolved sync tool binary is actually available locally: a path
 * (containing a slash) via isExecutableLocally(), a bare PATH command via
 * commandExistLocally().
 */
function syncToolAvailableLocally(string $binary): bool
{
    return str_contains($binary, '/')
        ? isExecutableLocally($binary)
        : commandExistLocally($binary);
}

/**
 * Resolves the sync tool binary and verifies it is actually available locally, or
 * throws. Used by the dev:* tasks, which have no "disabled" concept and must hard-fail
 * rather than silently skip when the tool is missing.
 *
 * @throws RuntimeException if db_sync_tool was disabled or is not available locally
 */
function requireSyncTool(string $action): string
{
    $dbSyncTool = get('db_sync_tool');

    if (false === $dbSyncTool) {
        throw new RuntimeException("db_sync_tool was disabled, cannot $action.");
    }

    if (!syncToolAvailableLocally($dbSyncTool)) {
        throw new RuntimeException("Sync tool \"$dbSyncTool\" not available locally.");
    }

    return $dbSyncTool;
}

/**
 * Upload generated content (it may hold credentials) through a private temporary file outside the project.
 *
 * @param int $mode mode of the uploaded file on the host, rsync would otherwise carry the 0600 of the temporary file
 *
 * @throws \Deployer\Exception\Exception
 */
function uploadContent(string $content, string $remoteTarget, int $mode = 0o600): void
{
    $temporaryFileName = tempnam(sys_get_temp_dir(), 'deployer-upload');
    if (false === $temporaryFileName) {
        throw error("Could not create a temporary file for $remoteTarget");
    }

    try {
        // an incomplete file would replace the working file on the host
        if (file_put_contents($temporaryFileName, $content) !== strlen($content)) {
            throw error("Could not write the content for $remoteTarget to $temporaryFileName");
        }
        upload($temporaryFileName, $remoteTarget, [
            'progress_bar' => false,
            'display_stats' => false,
            'options' => [sprintf('--chmod=F%o', $mode)],
        ]);
    } finally {
        unlink($temporaryFileName);
    }
}

/**
 * Runs a remote command with the possibility to overwrite the default command options.
 */
function runExtended(string $command, ?int $timeout = null, ?int $idle_timeout = null, ?string $secret = null, ?array $env = null, ?bool $real_time_output = null, ?bool $no_throw = null): string
{
    $secret = $secret ?? (string) get('run_secret');

    return run(
        $command,
        env: $env ?? (array) get('run_env'),
        secrets: '' !== $secret ? ['secret' => $secret] : null,
        nothrow: $no_throw ?? (bool) get('run_no_throw'),
        forceOutput: $real_time_output ?? (bool) get('run_real_time_output'),
        timeout: $timeout ?? (int) get('run_timeout'),
        idleTimeout: $idle_timeout ?? (int) get('run_idle_timeout'),
    );
}

function getRecentDatabaseCacheDumpPath(): string
{
    return get('dev_tr_db_dump_dir').'/'.getRecentDatabaseCacheDumpFilename().getDatabaseCacheDumpSuffix();
}

/**
 * php-sync-tool compresses every dump it keeps, db-sync-tool leaves a plain .sql file.
 */
function getDatabaseCacheDumpSuffix(): string
{
    $dbSyncTool = get('db_sync_tool');

    return false !== $dbSyncTool && usingPhpSyncTool($dbSyncTool) ? '.sql.gz' : '.sql';
}

function getRecentDatabaseCacheDumpFilename(): string
{
    return date('Y-m-d');
}

function recentDatabaseCacheDumpExists(): bool
{
    return test('[ -f '.getRecentDatabaseCacheDumpPath().' ]');
}

function cleanUpDatabaseCacheDumps(int $days = 7): void
{
    $dbDumpDir = get('dev_tr_db_dump_dir');
    run("mkdir -p $dbDumpDir");

    // cleanup beforehand: delete all dump files with the above naming scheme older than 7 days
    run("find $dbDumpDir \\( -name '*.sql' -o -name '*.sql.gz' \\) -mtime +$days -delete");
}

/**
 * Applies standardized file and directory permissions for a deployment.
 *
 * Handles:
 * - var/cache creation and writable permissions
 * - SGID-aware directory permissions for group inheritance
 * - Restrictive file permissions
 * - Shared directory baseline and writable permissions
 *
 * Config keys (with defaults):
 * - writable_chmod_mode_files: '644'
 * - writable_chmod_mode_dirs: '2755'
 * - writable_chmod_mode_writable_dirs: '2775'
 */
function applyDeployPermissions(): void
{
    $modeFiles = has('writable_chmod_mode_files') ? get('writable_chmod_mode_files') : '644';
    $modeDirs = has('writable_chmod_mode_dirs') ? get('writable_chmod_mode_dirs') : '2755';
    $modeWritableDirs = has('writable_chmod_mode_writable_dirs') ? get('writable_chmod_mode_writable_dirs') : '2775';

    // Ensure var/cache exists before any cache operation
    runExtended('cd {{ release_path }} && mkdir -p var/cache');

    // Set SGID + writable permissions on var directories
    runExtended("cd {{ release_path }} && chmod $modeWritableDirs var var/cache");

    // Set proper directory permissions with SGID for group inheritance, skip var
    runExtended("cd {{ release_path }} && find . -path \"./var\" -prune -o -type d -exec chmod $modeDirs {} +");

    // Set restrictive file permissions
    runExtended("cd {{ release_path }} && find . -type f -exec chmod $modeFiles {} +");

    // var/cache directories need recursive SGID+writable permissions; files need group-writable
    runExtended("cd {{ release_path }} && find var/cache -type d -exec chmod $modeWritableDirs {} +");
    runExtended('cd {{ release_path }} && find var/cache -type f -exec chmod 664 {} +');

    // Restore writable permissions on release-path-only writable dirs (not shared, not var)
    $sharedDirs = has('shared_dirs') ? get('shared_dirs') : [];
    foreach (has('writable_dirs') ? get('writable_dirs') : [] as $dir) {
        if (str_starts_with($dir, 'var') || in_array($dir, $sharedDirs)) {
            continue;
        }
        if (test("[ -d {{ release_path }}/$dir ]")) {
            runExtended("find {{ release_path }}/$dir -type d -exec chmod $modeWritableDirs {} +");
            runExtended("find {{ release_path }}/$dir -type f -exec chmod 664 {} +");
        }
    }

    // Fix shared directory permissions (baseline)
    runExtended("cd {{ deploy_path }}/shared && find . -type d -exec chmod $modeDirs {} +");
    runExtended("cd {{ deploy_path }}/shared && find . -type f -exec chmod $modeFiles {} +");

    // Shared writable directories need broader permissions (recursive for subdirectories)
    foreach (get('shared_dirs') as $dir) {
        if (test("[ -d {{ deploy_path }}/shared/$dir ]")) {
            runExtended("find {{ deploy_path }}/shared/$dir -type d -exec chmod $modeWritableDirs {} +");
        }
    }

    // Tighten permissions on shared sensitive files (.env, credentials)
    foreach (has('shared_files') ? get('shared_files') : [] as $file) {
        if (test("[ -f {{ deploy_path }}/shared/$file ]")) {
            runExtended("chmod 640 {{ deploy_path }}/shared/$file");
        }
    }
}
