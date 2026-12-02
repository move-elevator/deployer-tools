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

set('security_composer_path', '{{app_path}}');
set('security_npm_path', '{{app_path}}');

set('security_notification_color', '#B71C1C');
set('security_use_cache', true);
// has to survive between the CI jobs, otherwise every run notifies about the same issues again
set('security_cache_path', '.build/security');
