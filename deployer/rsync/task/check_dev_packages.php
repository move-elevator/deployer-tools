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
use MoveElevator\DeployerTools\Utility\DevPackageUtility;

use function count;
use function in_array;
use function is_callable;
use function sprintf;

task('deploy:check:dev_packages', static function (): void {
    $mode = get('deploy_dev_packages_mode');
    if (!in_array($mode, ['warn', 'fail', 'ignore'], true)) {
        throw new Exception("Invalid deploy_dev_packages_mode \"$mode\", use warn, fail or ignore");
    }
    if ('ignore' === $mode) {
        return;
    }

    // rsync_src may be a closure, the rsync task unwraps it the same way
    $src = get('rsync_src');
    while (is_callable($src)) {
        $src = $src();
    }

    $installedJson = parse("$src/vendor/composer/installed.json");
    if (!is_file($installedJson)) {
        debug("No installed.json found at \"$installedJson\", skipping dev package check");

        return;
    }

    $result = DevPackageUtility::parseInstalledJson((string) file_get_contents($installedJson));
    $count = count($result['extensions']) + count($result['packages']);
    if (0 === $count) {
        return;
    }

    $message = parse(sprintf(
        "%d dev package(s) in \"%s\" will be transferred to the host:\n  %s",
        $count,
        $src,
        implode("\n  ", array_merge(
            array_map(static fn (string $name): string => "$name (TYPO3 extension)", $result['extensions']),
            $result['packages'],
        )),
    ));

    if ('fail' === $mode) {
        throw new Exception($message);
    }

    warning($message);
});
