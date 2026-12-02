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

task('dev:import', static function () {
    $dbSyncToolSync = get('dev_db_sync_tool_default_sync');

    $dbSyncTool = requireSyncTool('import');

    $dbSyncToolConfigPath = get('dev_db_sync_tool_config_path');
    runLocally(escapeshellarg($dbSyncTool)." -f $dbSyncToolConfigPath/$dbSyncToolSync -y -i ".escapeshellarg(getRecentDatabaseCacheDumpPath()), forceOutput: true);
})
    ->desc('Import a database dump with db-sync-tool');
