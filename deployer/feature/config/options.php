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

option('feature', null, InputOption::VALUE_OPTIONAL, 'Enable feature branch deployment');
option('force-cleanup', null, InputOption::VALUE_NONE, 'Delete untracked feature instances in feature:cleanup without asking for confirmation');
