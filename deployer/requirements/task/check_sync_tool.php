<?php

declare(strict_types=1);

/*
 * This file is part of the "deployer-tools" Composer package.
 *
 * (c) Konrad Michalik <km@move-elevator.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Deployer;

// The sync tools run on the deploy machine, so unlike the other checks this one does not look at the host.
task('requirements:check:sync_tool', static function (): void {
    if (!get('requirements_check_sync_tool_enabled')) {
        return;
    }

    $dbSyncTool = get('db_sync_tool');

    if (false === $dbSyncTool) {
        addRequirementRow('Sync tool', REQUIREMENT_SKIP, 'Disabled (db_sync_tool is false)');

        return;
    }

    if (!syncToolAvailableLocally($dbSyncTool)) {
        addRequirementRow('Sync tool', REQUIREMENT_FAIL, "\"$dbSyncTool\" not available locally (preferred: composer require --dev konradmichalik/php-sync-tool)");

        return;
    }

    addRequirementRow('Sync tool', REQUIREMENT_OK, usingPhpSyncTool($dbSyncTool) ? "php-sync-tool ($dbSyncTool)" : "db-sync-tool ($dbSyncTool, legacy)");
})->hidden();
