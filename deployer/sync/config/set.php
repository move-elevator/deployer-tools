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

// resolves to vendor/bin/sync-tool (php-sync-tool) when available locally, falling back
// to the legacy db_sync_tool PATH binary; set to false, to disable db backup
set('db_sync_tool', static function () {
    return resolveSyncTool('db_sync_tool');
});
// set('sync_database_backup_config', null);
