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

require_once __DIR__.'/../../notification/task/ms_teams.php';

task('feature:notify', static function () {
    if ((has('feature_setup') && !get('feature_setup')) || !featureRequested()) {
        return;
    }
    checkVerbosity();

    set('public_url', get('public_urls')[0]);
    sendMessage(get('feature_msteams_text'), get('feature_msteams_color'));
})
    ->select('type=feature-branch-deployment')
    ->desc('Notify about successful feature branch deployment')
;
