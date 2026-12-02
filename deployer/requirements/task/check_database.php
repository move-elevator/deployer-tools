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

task('requirements:check:database', static function (): void {
    if (!get('requirements_check_database_enabled')) {
        return;
    }

    $db = detectDatabaseProduct();

    if (null === $db) {
        addRequirementRow('Database client', REQUIREMENT_SKIP, 'Neither mariadb nor mysql command available');

        return;
    }

    $minVersion = 'mariadb' === $db['product']
        ? get('requirements_mariadb_min_version')
        : get('requirements_mysql_min_version');

    $meets = version_compare($db['version'], $minVersion, '>=');
    $info = $meets
        ? "{$db['label']} {$db['version']}"
        : "{$db['label']} {$db['version']} (required: >= $minVersion)";

    addRequirementRow('Database client', $meets ? REQUIREMENT_OK : REQUIREMENT_FAIL, $info);
})->hidden();
