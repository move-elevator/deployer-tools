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

// rollback
task('after_rollback', [
    // custom flush and warmup system specific caches
    'deploy:cache:clear_and_warmup',
]);
after('rollback', 'after_rollback');
