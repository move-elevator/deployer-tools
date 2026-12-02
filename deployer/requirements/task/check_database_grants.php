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

use Deployer\Exception\RunException;
use MoveElevator\DeployerTools\Utility\{MysqlUtility, VarUtility};

use function count;
use function is_string;
use function sprintf;

task('requirements:check:database_grants', static function (): void {
    if (!get('requirements_check_database_grants_enabled')) {
        return;
    }

    $managerType = has('database_manager_type') ? get('database_manager_type') : null;

    if (null === $managerType) {
        addRequirementRow('Database grants', REQUIREMENT_SKIP, 'No database_manager_type configured');

        return;
    }

    if ('mittwald_api' === $managerType) {
        addRequirementRow('Database grants', REQUIREMENT_SKIP, 'Managed via Mittwald API');

        return;
    }

    if ('simple' === $managerType) {
        checkSimplePoolConnectivity();

        return;
    }

    // Root / default mode
    checkRootGrants();
})->hidden();

function checkRootGrants(): void
{
    $credentials = resolveDatabaseCredentials();

    if (null === $credentials) {
        addRequirementRow(
            'Database grants',
            REQUIREMENT_SKIP,
            'No credentials available (set database_user/database_password or DEPLOYER_CONFIG_DATABASE_PASSWORD)',
        );

        return;
    }

    $connectInfo = sprintf('%s@%s:%d', $credentials['user'], $credentials['host'], $credentials['port']);

    try {
        $output = runMysqlQuery($credentials, 'SHOW GRANTS FOR CURRENT_USER()');
    } catch (RunException) {
        addRequirementRow('Database: connectivity', REQUIREMENT_FAIL, "Cannot connect as $connectInfo");

        return;
    }

    addRequirementRow('Database: connectivity', REQUIREMENT_OK, "Connected as $connectInfo");

    $result = parseGlobalGrants($output);

    if ($result['ok']) {
        addRequirementRow('Database: global grants', REQUIREMENT_OK, 'All required grants on *.*');
    } else {
        addRequirementRow(
            'Database: global grants',
            REQUIREMENT_FAIL,
            'Missing on *.*: '.implode(', ', $result['missing']),
        );
    }
}

function checkSimplePoolConnectivity(): void
{
    if (!has('database_pool')) {
        addRequirementRow('Database pool', REQUIREMENT_FAIL, 'database_pool not configured');

        return;
    }

    $pool = get('database_pool');

    if (empty($pool)) {
        addRequirementRow('Database pool', REQUIREMENT_FAIL, 'database_pool is empty');

        return;
    }

    addRequirementRow('Database pool', REQUIREMENT_OK, sprintf('%d database(s) configured', count($pool)));

    $mysqlBin = has('mysql') ? get('mysql') : 'mysql';

    foreach ($pool as $alias => $config) {
        $requiredKeys = ['database_user', 'database_password', 'database_name'];
        $missingKeys = array_diff($requiredKeys, array_keys(array_filter($config, 'is_string')));

        if (!empty($missingKeys)) {
            addRequirementRow(
                "Database pool: $alias",
                REQUIREMENT_FAIL,
                'Missing config: '.implode(', ', $missingKeys),
            );

            continue;
        }

        $config = array_map(
            static fn (mixed $value): mixed => is_string($value) ? VarUtility::resolveEnvironmentReference($value) : $value,
            $config,
        );
        $unresolvedKeys = array_keys(array_filter(array_intersect_key($config, array_flip($requiredKeys)), static fn (string $value): bool => '' === $value));

        if (!empty($unresolvedKeys)) {
            addRequirementRow("Database pool: $alias", REQUIREMENT_SKIP, 'Not resolvable: '.implode(', ', $unresolvedKeys));

            continue;
        }

        $host = $config['database_host'] ?? '127.0.0.1';
        $port = (int) ($config['database_port'] ?? 3306);
        $password = $config['database_password'];

        try {
            $arguments = sprintf('--connect-timeout=5 -e %s %s 2>&1', escapeshellarg('SELECT 1'), escapeshellarg($config['database_name']));
            run(
                MysqlUtility::command(escapeshellarg($mysqlBin), $config['database_user'], $host, $port, $arguments),
                secrets: ['secret' => MysqlUtility::secret($password)],
            );

            addRequirementRow("Database pool: $alias", REQUIREMENT_OK, sprintf(
                '%s@%s:%d/%s',
                $config['database_user'],
                $host,
                $port,
                $config['database_name'],
            ));
        } catch (RunException) {
            addRequirementRow("Database pool: $alias", REQUIREMENT_FAIL, sprintf(
                'Cannot connect as %s@%s:%d/%s',
                $config['database_user'],
                $host,
                $port,
                $config['database_name'],
            ));
        }
    }
}
