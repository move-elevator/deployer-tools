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

namespace MoveElevator\DeployerTools\Tests\Unit\Database\Manager;

use MoveElevator\DeployerTools\Database\Manager\{AbstractManager, ManagerInterface, MittwaldApi, Root, Simple};
use PHPUnit\Framework\Attributes\{CoversNothing, DataProvider};
use PHPUnit\Framework\TestCase;

use function Deployer\set;

/**
 * Loading a class fails fatally when it overrides a final method of its parent, which no other test would notice.
 */
#[CoversNothing]
final class ManagerLoadingTest extends TestCase
{
    /**
     * @param class-string<AbstractManager> $managerClass
     */
    #[DataProvider('managerClassProvider')]
    public function testManagerLoadsAsAManager(string $managerClass): void
    {
        self::assertTrue(class_exists($managerClass));
        self::assertTrue(is_subclass_of($managerClass, AbstractManager::class));
        self::assertTrue(is_subclass_of($managerClass, ManagerInterface::class));
    }

    public function testSimpleCanBeInstantiated(): void
    {
        set('deploy_base_path', '/var/www');
        set('feature_directory_path', 'feature');

        self::assertInstanceOf(Simple::class, new Simple());
    }

    /**
     * @return iterable<string, array{class-string<AbstractManager>}>
     */
    public static function managerClassProvider(): iterable
    {
        yield 'root' => [Root::class];
        yield 'simple' => [Simple::class];
        yield 'mittwald api' => [MittwaldApi::class];
    }
}
