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

require 'recipe/typo3.php';

set('default_timeout', 900);
set('keep_releases', 2);

// TYPO3
set('app_type', 'typo3');
set('web_path', 'public/');
set('bin/typo3cms', './vendor/bin/typo3cms');
set('debug_log_path', 'var/log');
set('debug_log_regex_pattern', '/^(\w+,\s\d+\s\w+\s\d+\s\d+:\d+:\d+\s\+\d+)\s\[(\w+)\]\s(.+?):\s(.+)/');

set('shared_dirs', [
    '{{web_path}}fileadmin',
    '{{web_path}}uploads',
    'var/session',
    'var/log',
    'var/lock',
    'var/charset',
    'var/transient',
]);

set('shared_files', [
    '.env',
]);

set('writable_mode', 'chmod');
set('writable_chmod_mode', '2770');
set('writable_recursive', false);
set('writable_chmod_mode_files', '644');
set('writable_chmod_mode_dirs', '2755');
set('writable_chmod_mode_writable_dirs', '2775');
set('writable_dirs', [
    '{{web_path}}typo3conf',
    '{{web_path}}typo3temp',
    '{{web_path}}uploads',
    '{{web_path}}fileadmin',
    'var/session',
    'var/log',
    'var/lock',
    'var/charset',
    'var/transient',
]);

set('composer_options', '--verbose --prefer-dist --no-progress --no-interaction --no-dev --optimize-autoloader --no-scripts');

// Opt-in: transfer a copy of the application with a --no-dev vendor/ instead of the workspace.
// Deployer keeps running from the workspace vendor/, which still has the dev packages.
set('deploy_payload', false);
// per host, so hosts of one run cannot overwrite each other's payload
set('payload_path', '.build/payload/{{alias}}');
set('payload_composer_options', '--prefer-dist --no-progress --no-interaction --no-dev --optimize-autoloader --no-scripts');
set('rsync_src', static fn () => get('deploy_payload') ? '{{payload_path}}' : './{{app_path}}');

set('run_real_time_output', true);

// Look on https://github.com/sourcebroker/deployer-extended#buffer-start for docs
set('buffer_config', static function () {
    return [
        'index.php' => [
            'entrypoint_filename' => get('web_path').'index.php',
        ],
        'typo3/index.php' => [
            'entrypoint_filename' => get('web_path').'typo3/index.php',
        ],
        'typo3/install.php' => [
            'entrypoint_filename' => get('web_path').'typo3/install.php',
        ],
    ];
});

/**
 * Rsync settings.
 */
set('rsync_default_excludes', [
    '.Build',
    // .build/ holds the payload, .composer-cache/ is restored by the CI deploy jobs
    '/.build',
    '/.composer-cache',
    '.git',
    '.gitlab',
    '.ddev',
    '.deployer',
    '.idea',
    '.DS_Store',
    '.gitlab-ci.yml',
    '.npm',
    'package.json',
    'package-lock.json',
    'node_modules/',
    'var/session',
    'var/log',
    'var/lock',
    'var/charset',
    'var/transient',
    'public/fileadmin/',
    'public/typo3temp/',
]);

// recipe/typo3.php sets its own rsync config, so ours has to be applied again after it.
set('rsync', rsyncConfig(...));

set('feature_index_app_type', 'typo3');
set('feature_index_backend_path', 'typo3/');

/**
 * Env Keys.
 */
set('env_key_database_passwort', 'TYPO3_CONF_VARS__DB__Connections__Default__password');
set('env_key_database_name', 'TYPO3_CONF_VARS__DB__Connections__Default__dbname');
