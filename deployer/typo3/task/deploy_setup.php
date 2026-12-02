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

task('deploy:additional_setup', static function () {
    $activeDir = test('[ -e {{deploy_path}}/release ]') ?
        get('deploy_path').'/release' :
        get('deploy_path').'/current';
    runExtended('cd '.$activeDir.' &&  {{bin/php}} {{bin/typo3cms}} install:fixfolderstructure && {{bin/php}} {{bin/typo3cms}} install:extensionsetupifpossible');
});
