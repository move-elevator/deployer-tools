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

task('dev:sync', static function () {
    $currentBranch = runLocally('git branch --show-current');

    if (has('dev_db_sync_tool_use_current_branch') && get('dev_db_sync_tool_use_current_branch')) {
        $target = $currentBranch;
    } else {
        if ('feature-branch-deployment' === host('stage')->get('labels')['type']) {
            on(host('stage'), static function () {
                $currentBranch = runLocally('git branch --show-current');
                $target = featureRequested() ? input()->getOption('feature') : askChoice('Please select a sync origin', array_merge(
                    ["[current] ($currentBranch)", '[prod]'],
                    array_map(static function ($array) {
                        return $array[2];
                    }, listFeatureInstances()),
                ), 0);
                // @ToDo why is the normal set function of deployer not working here?
                Deployer::get()->config->set('dev_db_sync_tool_current_target', $target);
            });
            $target = get('dev_db_sync_tool_current_target');
            if (str_starts_with($target, '[current]')) {
                $target = $currentBranch;
            }

            if (str_starts_with($target, '[prod]')) {
                $target = 'prod';
            }
        } else {
            // support legacy non feature branch deployments
            $target = askChoice('Please select a sync origin', ['prod', 'stage']);
        }
    }

    $additionalOptions = '';
    if ('prod' !== $target && 'stage' !== $target) {
        $dbSyncToolSync = get('dev_db_sync_tool_default_sync');

        // the remote path carries the instance name, not the raw branch name
        $dbSyncToolOriginPath = str_replace('<feature>', getFeatureName($target), get('dev_db_sync_tool_origin_path'));
        $additionalOptions = "--origin-path $dbSyncToolOriginPath";
    } else {
        $dbSyncToolSync = 'prod' === $target ? get('dev_db_sync_tool_prod_sync') : get('dev_db_sync_tool_default_sync');
    }

    info("sync database from remote: $target");

    $dbSyncTool = requireSyncTool('sync');

    $dbSyncToolConfigPath = get('dev_db_sync_tool_config_path');
    runLocally(escapeshellarg($dbSyncTool)." -f $dbSyncToolConfigPath/$dbSyncToolSync -y $additionalOptions", forceOutput: true);
    info("💽 Database from $target synced successfully");
})
    ->desc('Sync database with db-sync-tool');
