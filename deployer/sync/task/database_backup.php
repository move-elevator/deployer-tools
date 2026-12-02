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

task('database:backup', static function () {
    $optionalVerbose = isVerbose() ? '-v' : '';

    $dbSyncTool = get('db_sync_tool');

    if (false === $dbSyncTool) {
        debug('Skipping database backup, db_sync_tool was disabled');

        return;
    }

    if (syncToolAvailableLocally($dbSyncTool)) {
        $useRsync = usingPhpSyncTool($dbSyncTool) ? '' : '--use-rsync';
        info('Generating a database backup');
        runLocally(escapeshellarg($dbSyncTool)." -f {{sync_database_backup_config}} $useRsync -y $optionalVerbose");
    } else {
        debug("Skipping database backup, $dbSyncTool not available");
    }
})
    ->once()
    ->desc('Generating a database backup');
