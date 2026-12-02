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

/*
 * This is an extendable task.
 */
// task() replaces a task of the same name, so an application recipe loaded before this file must not be overwritten
if (!Deployer::get()->tasks->has('feature:sync:standalone')) {
    task('feature:sync:standalone', [
        'feature:sync',
    ]);
}
