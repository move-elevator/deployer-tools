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

set('msteams_webhook', null);
set('msteams_text', 'Der Branch **[{{feature}}]({{public_url}})** wurde bereitgestellt.');
set('msteams_color', '#2E7D32');

set('msteams_webhook_version', 1);

set('deploy_prod_notify_text', 'Auf **[{{deploy_target}}]({{public_url}})** wurde die Version **{{deploy_version}}** veröffentlicht.');
set('deploy_prod_notify_color', '#B71C1C');
