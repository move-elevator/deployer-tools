<?php

namespace Deployer;

task('dev:import', function () {
    $dbSyncToolSync = get('dev_db_sync_tool_default_sync');

    $dbSyncTool = requireSyncTool('import');

    $dbSyncToolConfigPath = get('dev_db_sync_tool_config_path');
    runLocally(escapeshellarg($dbSyncTool) . " -f $dbSyncToolConfigPath/$dbSyncToolSync -y -i " . escapeshellarg(getRecentDatabaseCacheDumpPath()), forceOutput: true);
})
    ->desc('Import a database dump with db-sync-tool');
