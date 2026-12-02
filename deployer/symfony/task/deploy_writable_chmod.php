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
 * Adjusts file and directory permissions for Symfony deployments.
 */
task('deploy:writable:chmod', static function () {
    applyDeployPermissions();
})->desc('Adjust file and directory permissions for Symfony release');
