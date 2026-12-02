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

use RuntimeException;
use Throwable;

use function sprintf;

require_once 'feature_init.php';

/**
 * Verifies that the database host is reachable from the remote server before syncing.
 * This is necessary because DNS for newly created databases (e.g. Mittwald) can be
 * intermittent, and the time between feature:setup and feature:sync may cause DNS flapping.
 *
 * After confirming reachability, the hostname is resolved to its IP address and replaced
 * in the shared .env file to eliminate DNS dependency for all subsequent commands.
 */
function waitForDatabaseHost(): void
{
    if (!has('database_host')
        || '127.0.0.1' === get('database_host')
        || 'localhost' === get('database_host')
    ) {
        return;
    }

    $hostname = get('database_host');
    $port = (int) get('database_port', 3306);
    $waitingTime = (int) get('mittwald_database_wait', 30);
    $maxRetries = (int) get('mittwald_database_retries', 20);

    while ($maxRetries > 0) {
        try {
            info("Verifying database host {$hostname}:{$port} before sync, remaining attempts: {$maxRetries}");
            $check = sprintf(
                'echo @fsockopen("%s", %d, $errno, $errstr, 5) ? "1" : "";',
                $hostname,
                $port,
            );
            $result = run('php -r '.escapeshellarg($check));
            if ('1' === trim($result)) {
                info("Database host {$hostname}:{$port} is reachable.");
                resolveDatabaseHostToIp($hostname);

                return;
            }
        } catch (Throwable $e) {
            debug('Pre-sync connectivity check failed: '.$e->getMessage());
        }

        if ($maxRetries > 1) {
            sleep($waitingTime);
        }
        --$maxRetries;
    }

    throw new RuntimeException("Database host {$hostname}:{$port} is not reachable before sync after all attempts.");
}

/**
 * Resolves the database hostname to its IP address and replaces it in the shared .env file.
 * This eliminates DNS dependency for all subsequent remote commands (TYPO3 CLI, etc.),
 * working around DNS flapping for newly created databases on Mittwald infrastructure.
 *
 * Background: After Mittwald creates a new database, the DNS entry for the host
 * (e.g. mysql-xyz.pg-s-xxx.db.project.host) is intermittently resolvable for several
 * minutes - it resolves, then fails, then resolves again. A TCP connectivity check
 * passing does not guarantee that the next process can resolve the hostname seconds later.
 * By resolving the hostname to its IP once and writing the IP to .env, all subsequent
 * commands (db_sync_tool, typo3 database:updateschema, etc.) bypass DNS entirely.
 *
 * This workaround can be removed if Mittwald provides a stable DNS propagation status
 * via their API or resolves the underlying DNS flapping issue.
 *
 * @see MittwaldApi::checkDatabaseHostReachable() for the initial TCP connectivity check
 */
function resolveDatabaseHostToIp(string $hostname): void
{
    if (!get('mittwald_resolve_host_to_ip', false)) {
        debug("Hostname-to-IP resolution disabled, keeping host {$hostname} in .env.");

        return;
    }

    $resolveCmd = sprintf('echo gethostbyname("%s");', $hostname);
    $ip = trim(run('php -r '.escapeshellarg($resolveCmd)));

    if ($ip === $hostname) {
        debug("Could not resolve {$hostname} to IP, skipping .env replacement.");

        return;
    }

    $envPath = get('deploy_path').'/shared/.env';
    if (!test("[ -f {$envPath} ]")) {
        debug("No .env file found at {$envPath}, skipping hostname replacement.");

        return;
    }

    $escapedHostname = str_replace('.', '\\.', $hostname);
    run(sprintf("sed -i 's/%s/%s/g' %s", $escapedHostname, $ip, $envPath));
    set('database_host', $ip);
    info("Resolved database host {$hostname} to {$ip} in .env");
}

task('feature:wait_for_database', static function () {
    if ((has('feature_setup') && !get('feature_setup')) || !featureRequested()) {
        return;
    }
    waitForDatabaseHost();
})
    ->select('type=feature-branch-deployment')
    ->once()
    ->desc('Wait for database host to be reachable')
;

task('feature:sync', static function () {
    if ((has('feature_setup') && !get('feature_setup')) || !featureRequested()) {
        return;
    }

    $feature = initFeature();
    $synced = false;
    $optionalVerbose = isVerbose() ? '-v' : '';

    /*
     * db_sync_tool / php-sync-tool
     * https://github.com/jackd248/db-sync-tool
     * https://github.com/konradmichalik/php-sync-tool
     */
    $dbSyncTool = get('db_sync_tool');
    $isPhpSyncTool = false !== $dbSyncTool && usingPhpSyncTool($dbSyncTool);

    if (false !== $dbSyncTool) {
        if (syncToolAvailableLocally($dbSyncTool)) {
            $useRsync = $isPhpSyncTool ? '' : '--use-rsync';
            // php-sync-tool has file sync integrated, no separate file_sync_tool call needed
            $withFiles = $isPhpSyncTool && false !== get('file_sync_tool') ? '--with-files' : '';
            $filesTarget = '' !== $withFiles && null !== get('feature_sync_target_path_files')
                ? '--files-target '.escapeshellarg(get('feature_sync_target_path_files'))
                : '';
            info('Synching database');
            runLocally(escapeshellarg($dbSyncTool)." -f {{feature_sync_config}} --target-path {{feature_sync_target_path}} $filesTarget $useRsync $withFiles -y $optionalVerbose");
            $synced = true;
        } else {
            debug("Skipping database sync, command \”$dbSyncTool\” not available");
        }
    } else {
        debug('Skipping database sync, db_sync_tool was disabled');
    }

    /*
     * file_sync_tool (legacy only, see above)
     * https://github.com/jackd248/file-sync-tool
     */
    if (!$isPhpSyncTool) {
        if (false !== get('file_sync_tool')) {
            if (commandExistLocally('{{file_sync_tool}}')) {
                info('Synching files');
                runLocally("{{file_sync_tool}} -f {{feature_sync_config}} --files-target {{feature_sync_target_path_files}} $optionalVerbose");
                $synced = true;
            } else {
                debug("Skipping file sync, command \”{{file_sync_tool}}\” not available");
            }
        } else {
            debug('Skipping file sync, file_sync_tool was disabled');
        }
    }

    if ($synced) {
        info("feature branch <fg=magenta;options=bold>$feature</> was successfully synced");
    }
})
    ->select('type=feature-branch-deployment')
    ->desc('Sync a feature branch')
;
