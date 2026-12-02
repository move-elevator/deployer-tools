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

// cache warmup
task('cache:warmup', static function () {
    $siteConfig = has('site_config') ? get('site_config') : 'main';
    $activeDir = test('[ -e {{deploy_path}}/release ]') ?
        get('deploy_path').'/release' :
        get('deploy_path').'/current';
    runExtended('cd '.$activeDir.' && {{bin/php}} {{bin/typo3cms}} warming:cachewarmup -s '.$siteConfig);
});
before('cache:warmup', 'feature:init');
