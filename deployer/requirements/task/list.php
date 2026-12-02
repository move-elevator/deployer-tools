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

use function count;
use function in_array;
use function is_int;
use function sprintf;

task('requirements:list', static function (): void {
    $appType = has('app_type') ? get('app_type') : 'default';
    $label = strtoupper($appType);

    writeln('');
    writeln("<fg=cyan;options=bold>Server Requirements ($label)</>");
    writeln(str_repeat('=', 50));

    // PHP
    if (get('requirements_check_php_settings_enabled') || get('requirements_check_php_extensions_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>PHP</>');
        writeln(sprintf('  Version:      >= %s', get('requirements_php_min_version')));

        if (get('requirements_check_php_extensions_enabled')) {
            writeln(sprintf('  Extensions:   %s', implode(', ', get('requirements_php_extensions'))));
        }

        if (get('requirements_check_php_settings_enabled')) {
            writeln('  Settings:');

            foreach (get('requirements_php_settings') as $setting => $value) {
                $isComparison = in_array($setting, REQUIREMENT_BYTE_SETTINGS, true)
                    || in_array($setting, REQUIREMENT_NUMERIC_SETTINGS, true);
                $operator = $isComparison ? '>=' : '=';
                writeln(sprintf('    %-30s %s %s', $setting, $operator, $value));
            }
        }
    }

    // Database
    if (get('requirements_check_database_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>Database</>');
        writeln(sprintf('  MariaDB:      >= %s', get('requirements_mariadb_min_version')));
        writeln(sprintf('  MySQL:        >= %s', get('requirements_mysql_min_version')));
    }

    // Database Grants
    if (get('requirements_check_database_grants_enabled')) {
        $managerType = has('database_manager_type') ? get('database_manager_type') : null;

        if (null !== $managerType) {
            writeln('');
            writeln('<fg=yellow;options=bold>Database Grants</>');

            if ('simple' === $managerType) {
                $poolSize = has('database_pool') ? count(get('database_pool')) : 0;
                writeln(sprintf('  Mode: Simple (pool with %d database(s))', $poolSize));
                writeln('  Check: Connectivity per pool entry');
            } elseif ('mittwald_api' === $managerType) {
                writeln('  Mode: Mittwald API (managed, no grant check)');
            } else {
                writeln('  Mode: Root');
                writeln('  Required grants on *.*:');
                writeln('  '.implode(', ', REQUIREMENT_DATABASE_GRANTS));
            }
        }
    }

    // Image Processing
    if (get('requirements_check_image_processing_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>Image Processing</>');
        writeln(sprintf(
            '  GraphicsMagick >= %s (recommended) or ImageMagick >= %s',
            get('requirements_graphicsmagick_min_version'),
            get('requirements_imagemagick_min_version'),
        ));
    }

    // System Packages
    if (get('requirements_check_packages_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>System Packages</>');

        $packages = get('requirements_packages');
        $packageNames = [];

        foreach ($packages as $displayName => $command) {
            $name = is_int($displayName) ? $command : $displayName;

            if ('composer' === $command) {
                $name .= sprintf(' (>= %s)', get('requirements_composer_min_version'));
            }

            $packageNames[] = $name;
        }

        writeln('  '.implode(', ', $packageNames));
    }

    // Sync Tool
    if (get('requirements_check_sync_tool_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>Sync Tool (deploy machine)</>');
        writeln('  php-sync-tool (vendor/bin/sync-tool) or the legacy db-sync-tool');
    }

    // Locales
    if (get('requirements_check_locales_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>Locales</>');
        writeln('  '.implode(', ', get('requirements_locales')));
    }

    // User & Permissions
    if (get('requirements_check_user_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>User & Permissions</>');
        writeln(sprintf('  Group:        %s', get('requirements_user_group')));
        writeln(sprintf('  Permissions:  %s (deploy path)', get('requirements_deploy_path_permissions')));
    }

    // End-of-life checks
    if (get('requirements_check_eol_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>End-of-Life Checks</>');
        writeln('  PHP and database versions checked against endoflife.date API');
        writeln(sprintf('  Warning threshold: %d months before EOL', (int) get('requirements_eol_warn_months')));
    }

    // Environment Variables
    if (get('requirements_check_env_enabled')) {
        $envVars = get('requirements_env_vars');

        if (!empty($envVars)) {
            writeln('');
            writeln('<fg=yellow;options=bold>Environment Variables</>');
            writeln(sprintf('  File: {{deploy_path}}/shared/%s', get('requirements_env_file')));

            foreach ($envVars as $var) {
                writeln("  - $var");
            }
        }
    }

    // Disk Space
    if (get('requirements_check_disk_space_enabled')) {
        writeln('');
        writeln('<fg=yellow;options=bold>Disk Space</>');
        writeln(sprintf('  Warn:   >= %d%% used', (int) get('requirements_disk_space_warn_percent')));
        writeln(sprintf('  Fail:   >= %d%% used', (int) get('requirements_disk_space_fail_percent')));
        writeln('  Checked: webspace path, and database data directory when the DB host is local');
    }

    writeln('');
})->desc('List server requirements');
