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

use Symfony\Component\Console\Input\InputOption;

option('new-version', null, InputOption::VALUE_OPTIONAL, 'Version for new release');
option('no-db-sync', null, InputOption::VALUE_NONE, 'Add to avoid database sync in tabula rasa task');
option('cache-db', null, InputOption::VALUE_NONE, 'Add to cache the database for 1 day after syncing it');
