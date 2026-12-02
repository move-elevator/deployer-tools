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

task('deploy:assets:install', static function () {
    runExtended('{{bin/php}} {{bin/console}} assets:install {{console_options}}');
})->desc('Install symfony bundle assets');
