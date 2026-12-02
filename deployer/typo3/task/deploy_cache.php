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

task('deploy:cache:clear_and_warmup', [
    'deploy:cache:clear',
    'deploy:cache:warmup',
]);

task('deploy:cache:clear', static function () {
    $activeDir = test('[ -e {{deploy_path}}/release ]') ?
        get('deploy_path').'/release' :
        get('deploy_path').'/current';
    runExtended('cd '.$activeDir.' &&  {{bin/php}} {{bin/typo3cms}} cache:flush');
});

task('deploy:cache:warmup', static function () {
    $activeDir = test('[ -e {{deploy_path}}/release ]') ?
        get('deploy_path').'/release' :
        get('deploy_path').'/current';
    runExtended('cd '.$activeDir.' && {{bin/php}} {{bin/typo3cms}} cache:warmup');
});

task('deploy:warmup_frontend', static function () {
    foreach (get('public_urls') as $publicUrl) {
        runExtended('curl --silent --insecure --output /dev/null '.$publicUrl.'/');
    }
});

// task('typo3cms:cache:flushfrontend', function () {
//    $activeDir = test('[ -e {{deploy_path}}/release ]') ?
//        get('deploy_path') . '/release' :
//        get('deploy_path') . '/current';
//    runExtended('cd ' . $activeDir . ' &&  {{bin/php}} {{bin/typo3cms}} cache:flush -g pages');
// });
