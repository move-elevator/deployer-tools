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

require 'contrib/rsync.php';

set('repository', '');
set('default_timeout', 900);

set('rsync-exclude-file', '.deployment/rsync/exclude.txt');

set('rsync_default_excludes', [
    '.Build',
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
]);

/**
 * rsync.
 */
set('rsync_src', './{{app_path}}');

// Lazy, so shared_dirs, shared_files and rsync_default_excludes are read at run time, not at load time.
// A function because typo3/config/set.php applies it again after recipe/typo3.php.
function rsyncConfig(): array
{
    return [
        'exclude' => array_merge(get('shared_dirs'), get('shared_files'), get('rsync_default_excludes')),
        'exclude-file' => '{{rsync-exclude-file}}',
        'include' => [],
        'include-file' => false,
        'filter' => [],
        'filter-file' => false,
        'filter-perdir' => false,
        'flags' => 'rzltp',
        'options' => ['delete'],
        'timeout' => 600,
    ];
}

set('rsync', rsyncConfig(...));

// warn (default), fail or ignore: how to react to dev packages in {{rsync_src}}/vendor
set('deploy_dev_packages_mode', 'warn');
