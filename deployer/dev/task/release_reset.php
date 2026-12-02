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

task('dev:release:reset', static function () {
    /* get new version */
    $version = getNewVersion();

    info('checkout branch: '.get('dev_default_branch'));
    runLocally('git checkout '.get('dev_default_branch').' --force');
    runLocally('git reset');

    info("remove new branch: \"release-$version\"");
    runLocally("git branch -D \"release-$version\"");

    invoke('dev:release:tabula_rasa');

    info('🧽 Reset back to '.get('dev_default_branch'));
})
    ->desc('Delete a new unreleased release and reset to default branch');
