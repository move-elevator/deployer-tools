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

task('deploy:cache:warmup', static function () {
    runExtended('{{bin/php}} {{bin/console}} cache:warmup {{console_options}}');
})->desc('Warm up symfony cache');
