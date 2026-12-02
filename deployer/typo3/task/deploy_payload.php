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

use Deployer\Exception\Exception;

task('deploy:payload', static function (): void {
    if (!get('deploy_payload')) {
        return;
    }

    $payload = parse('{{payload_path}}');
    // rsync --delete empties everything in the target that the source does not have,
    // so the payload must live in the dedicated .build directory and never alias a workspace directory
    if (!preg_match('#^\.build/\w[\w.-]*(/\w[\w.-]*)*$#', $payload)) {
        throw new Exception("payload_path \"$payload\" must be a path below .build/, e.g. .build/payload");
    }
    if (!testLocally('command -v composer > /dev/null')) {
        throw new Exception('deploy_payload needs composer in the deploy job to install the payload without dev packages');
    }

    $excludes = implode(' ', array_map(
        static fn (string $pattern): string => '--exclude='.escapeshellarg($pattern),
        array_merge(array_map('Deployer\\parse', get('rsync')['exclude']), ['/vendor/', "/$payload"]),
    ));

    runLocally("mkdir -p '$payload'");
    runLocally("rsync -a --delete $excludes './{{app_path}}/' '$payload/'");
    runLocally("composer install {{payload_composer_options}} --working-dir='$payload'", timeout: 900);
});
