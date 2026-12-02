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

task('dev:dump', static function () {
    $target = runLocally('git branch --show-current');

    $dbDumpDir = get('dev_tr_db_dump_dir');
    $dbDumpFilename = getRecentDatabaseCacheDumpFilename();

    run("mkdir -p $dbDumpDir");

    // cleanup beforehand: delete all dump files with the above naming scheme older than 7 days
    cleanUpDatabaseCacheDumps();

    $dbSyncToolSync = get('dev_db_sync_tool_default_sync');

    $dbSyncToolOriginPath = str_replace('<feature>', $target, get('dev_db_sync_tool_origin_path'));
    $additionalOptions = "--origin-path $dbSyncToolOriginPath";

    $dbSyncTool = requireSyncTool('dump');

    $dumpLocationOptions = usingPhpSyncTool($dbSyncTool)
        ? '--keep-dump --target-dump-dir='.escapeshellarg($dbDumpDir).' --dump-name='.escapeshellarg($dbDumpFilename)
        : "-kd $dbDumpDir -dn $dbDumpFilename";

    $dbSyncToolConfigPath = get('dev_db_sync_tool_config_path');
    runLocally(escapeshellarg($dbSyncTool)." -f $dbSyncToolConfigPath/$dbSyncToolSync -y $dumpLocationOptions $additionalOptions", forceOutput: true);
})
    ->desc('Dump the database with db-sync-tool');
