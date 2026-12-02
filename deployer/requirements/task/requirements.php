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

namespace Deployer;

task('requirements:check', [
    'requirements:check:locales',
    'requirements:check:packages',
    'requirements:check:sync_tool',
    'requirements:check:image_processing',
    'requirements:check:media_support',
    'requirements:check:php_extensions',
    'requirements:check:php_settings',
    'requirements:check:database',
    'requirements:check:database_grants',
    'requirements:check:user',
    'requirements:check:env',
    'requirements:check:eol',
    'requirements:check:disk_space',
    'requirements:check:summary',
])->desc('Check server requirements');

task('requirements:check:summary', static function (): void {
    renderRequirementsTable();
})->hidden();
