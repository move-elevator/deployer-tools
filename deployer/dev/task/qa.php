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

task('dev:release:qa:php', static function () {
    if (!checkStepIsEnabled('dev:release:qa:php')) {
        return;
    }
    runLocally('composer check --working-dir '.get('composer_path_app'));
})
    ->desc('QA php');

task('dev:release:qa:npm', static function () {
    if (!checkStepIsEnabled('dev:release:qa:npm')) {
        return;
    }
    runLocally('npm run lint --prefix '.get('npm_path_app'));
})
    ->desc('QA npm');
