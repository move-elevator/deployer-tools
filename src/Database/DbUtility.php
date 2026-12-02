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

namespace MoveElevator\DeployerTools\Database;

use MoveElevator\DeployerTools\Database\Exception\DatabaseException;
use MoveElevator\DeployerTools\Database\Manager\{ManagerInterface, MittwaldApi, Root, Simple};

use function array_key_exists;
use function Deployer\{get, has};

class DbUtility
{
    public const DATABASE_MANAGEMENT_TYPE_ROOT = 'root';
    public const DATABASE_MANAGEMENT_TYPE_SIMPLE = 'simple';
    public const DATABASE_MANAGEMENT_TYPE_MITTWALD_API = 'mittwald_api';

    protected static array $databaseManagers = [
        'default' => Root::class,
        self::DATABASE_MANAGEMENT_TYPE_ROOT => Root::class,
        self::DATABASE_MANAGEMENT_TYPE_SIMPLE => Simple::class,
        self::DATABASE_MANAGEMENT_TYPE_MITTWALD_API => MittwaldApi::class,
    ];

    public static function getDatabaseManager(): ManagerInterface
    {
        $type = has('database_manager_type') ? get('database_manager_type') : 'default';

        if (array_key_exists($type, self::$databaseManagers)) {
            $managerClass = self::$databaseManagers[$type];
            if (class_exists($managerClass)) {
                return new $managerClass();
            }
            throw DatabaseException::managerNotFound($type);
        } else {
            throw DatabaseException::managerNotFound($type);
        }
    }
}
