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

use MoveElevator\DeployerTools\Database\Manager\AbstractManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

use function Deployer\set;
use function strlen;

#[CoversClass(AbstractManager::class)]
final class AbstractManagerTest extends TestCase
{
    private AbstractManager $manager;

    protected function setUp(): void
    {
        $this->manager = new class extends AbstractManager {};

        set('project', 'demo');
        set('feature_url_pattern', '');
    }

    public function testGetDatabaseNameJoinsProjectAndFeature(): void
    {
        self::assertSame('demo--feature-ABC-12', $this->manager->getDatabaseName('feature/ABC-12'));
    }

    public function testGetDatabaseNameNormalizesTheProject(): void
    {
        set('project', 'My Project!');

        self::assertSame('MyProject--main', $this->manager->getDatabaseName('main'));
    }

    public function testGetDatabaseNameShortensTheProjectToKeepTheFeature(): void
    {
        set('project', str_repeat('p', 80));

        $name = $this->manager->getDatabaseName('main');

        self::assertSame(str_repeat('p', 57).'--main', $name);
        self::assertSame(63, strlen($name));
    }

    public function testGetDatabaseNameLeavesOneCharacterForTheProjectAtTheLimit(): void
    {
        set('project', 'project');

        $name = $this->manager->getDatabaseName(str_repeat('f', 60));

        self::assertSame('p--'.str_repeat('f', 60), $name);
        self::assertSame(63, strlen($name));
    }

    public function testGetDatabaseNameDropsTheProjectWhenTheFeatureLeavesNoRoom(): void
    {
        self::assertSame(str_repeat('f', 61), $this->manager->getDatabaseName(str_repeat('f', 61)));
        self::assertSame(str_repeat('f', 63), $this->manager->getDatabaseName(str_repeat('f', 70)));
    }

    public function testResolveDatabaseNameDefaultsToTheGeneratedName(): void
    {
        self::assertSame($this->manager->getDatabaseName('feature/ABC-12'), $this->manager->resolveDatabaseName('feature/ABC-12'));
    }

    public function testGetDatabaseNameUsesTheHostnameFormOfTheFeatureWhenAUrlPatternIsSet(): void
    {
        set('feature_url_pattern', 'https://<feature>.example.test');
        $feature = 'Feature/ABC_12';

        self::assertSame('demo--feature-abc-12', $this->manager->getDatabaseName($feature));
    }
}
