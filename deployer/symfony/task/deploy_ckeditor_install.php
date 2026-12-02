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

task('deploy:ckeditor:install', static function () {
    if (commandSupportSubcommand('{{bin/php}} {{bin/console}}', 'ckeditor:install')) {
        runExtended('{{bin/php}} {{bin/console}} ckeditor:install --clear=drop {{console_options}}');
    } else {
        debug('ckeditor not installed, skipping command');
    }
})->desc('Install symfony bundle ckeditor');
