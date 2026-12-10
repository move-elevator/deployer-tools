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

namespace MoveElevator\DeployerTools\Database\Manager;

interface ManagerInterface
{
    public function run(string $command): string;

    public function create(): void;

    public function delete(string $feature): void;

    public function exists(?string $feature = null): bool;

    public function resolveDatabaseName(?string $feature = null): string;
}
