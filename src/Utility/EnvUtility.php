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

use Exception;

use function count;
use function Deployer\{get, run, test};

class EnvUtility
{
    /**
     * Get remote environment variables from .env file.
     *
     * @throws Exception
     */
    public static function getRemoteEnvVars(string $envFilePath = '/.env'): array
    {
        $activePath = get('deploy_path').'/'.(test('[ -L {{deploy_path}}/release ]') ? 'release' : 'current');

        if (!test("[ -e {$activePath}{$envFilePath} ]")) {
            // no env file found, maybe not initialized?
            return [];
        }
        $remoteEnv = run('cat '.$activePath.$envFilePath);
        $lines = array_filter(explode(\PHP_EOL, $remoteEnv));
        $vars = [];

        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '#')) {
                continue;
            }
            $result = explode('=', $line, 2);
            if (count($result) < 2) {
                continue;
            }
            $vars[trim($result[0])] = str_replace('\'', '', trim($result[1]));
        }

        return $vars;
    }
}
