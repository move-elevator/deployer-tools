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

use function call_user_func;
use function Deployer\{askHiddenResponse, get, has, set};
use function function_exists;
use function is_string;

class VarUtility
{
    /**
     * A value starting with "DEPLOYER_CONFIG_" names an environment variable, an unset one yields an empty string.
     */
    public static function resolveEnvironmentReference(string $value): string
    {
        if (!str_starts_with($value, 'DEPLOYER_CONFIG_')) {
            return $value;
        }

        $environmentValue = getenv($value);

        return is_string($environmentValue) ? $environmentValue : '';
    }

    /**
     * Get the database variable by app type.
     */
    public static function getDatabaseVarByType(string $var = 'password'): string|bool
    {
        $var = ucfirst($var);
        $type = get('app_type');
        $functionName = "\Deployer\getDatabase{$var}For".ucfirst((string) $type);
        require_once __DIR__."/../../deployer/$type/task/deploy_database.php";
        if (function_exists($functionName)) {
            return call_user_func($functionName);
        }

        return false;
    }

    /**
     * Get the database password for the feature branch.
     *
     * @throws Exception
     */
    public static function getDatabasePassword(): string
    {
        $databaseUser = get('database_user');
        $databaseHost = get('database_host');
        $databasePassword = has('database_password') ? get('database_password') : getenv('DEPLOYER_CONFIG_DATABASE_PASSWORD');

        if (!$databasePassword) {
            $result = self::getDatabaseVarByType();
            $databasePassword = is_string($result) ? $result : false;
        }

        if (!$databasePassword) {
            $databasePassword = askHiddenResponse("Enter the database password for $databaseUser@$databaseHost:");
            set('database_password', $databasePassword);
        }

        return $databasePassword;
    }
}
