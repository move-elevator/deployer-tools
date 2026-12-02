<?php

declare(strict_types=1);

/*
 * This file is part of the "deployer-tools" Composer package.
 *
 * (c) Konrad Michalik <km@move-elevator.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Deployer\Deployer;
use Symfony\Component\Console\Application;

require_once __DIR__.'/../vendor/autoload.php';

// Only these two files of the procedural recipes define constants and functions without running anything
require_once __DIR__.'/../deployer/functions.php';
require_once __DIR__.'/../deployer/requirements/functions.php';

// A Deployer instance without hosts gives get() and set() a configuration to work on
new Deployer(new Application('tests'));
