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

task('build:assets', static function () {
    runLocally('{{npm_variables}}{{npm}} ci --prefix {{app_path}} --cache .npm-cache --prefer-offline');
    runLocally('{{npm_variables}}{{npm}} run build --prefix {{app_path}} --cache .npm-cache --prefer-offline');
});
