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

/**
 * Release-local directories that are fully regenerated on every deploy (composer/npm install,
 * cache warmup) and therefore don't need to be part of a hosting backup.
 */
set('backup_exclude_dirs', [
    'vendor',
    'var/cache',
]);
