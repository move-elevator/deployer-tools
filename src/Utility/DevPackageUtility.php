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

namespace MoveElevator\DeployerTools\Utility;

use function is_array;
use function is_string;

final class DevPackageUtility
{
    /**
     * Reads the dev packages out of the contents of a Composer 2 vendor/composer/installed.json.
     *
     * Composer 1 and malformed files carry no "dev-package-names" and yield an empty result.
     *
     * @return array{extensions: list<string>, packages: list<string>}
     */
    public static function parseInstalledJson(string $json): array
    {
        $data = json_decode($json, true);
        $devNames = is_array($data) ? ($data['dev-package-names'] ?? null) : null;

        if (!is_array($devNames) || !is_array($data['packages'] ?? null)) {
            return ['extensions' => [], 'packages' => []];
        }

        $types = [];
        foreach ($data['packages'] as $package) {
            if (is_array($package) && is_string($package['name'] ?? null)) {
                $types[$package['name']] = is_string($package['type'] ?? null) ? $package['type'] : '';
            }
        }

        $extensions = [];
        $packages = [];
        foreach ($devNames as $name) {
            if (!is_string($name)) {
                continue;
            }
            if (str_starts_with($types[$name] ?? '', 'typo3-cms-')) {
                $extensions[] = $name;
            } else {
                $packages[] = $name;
            }
        }

        sort($extensions);
        sort($packages);

        return ['extensions' => $extensions, 'packages' => $packages];
    }
}
