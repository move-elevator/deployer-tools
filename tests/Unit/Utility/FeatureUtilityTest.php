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

namespace MoveElevator\DeployerTools\Tests\Unit\Utility;

use InvalidArgumentException;
use MoveElevator\DeployerTools\Utility\FeatureUtility;
use PHPUnit\Framework\Attributes\{CoversClass, DataProvider};
use PHPUnit\Framework\TestCase;

use function strlen;

#[CoversClass(FeatureUtility::class)]
final class FeatureUtilityTest extends TestCase
{
    /**
     * @return iterable<string, array{?string, string}>
     */
    public static function directoryNames(): iterable
    {
        yield 'null' => [null, ''];
        yield 'empty' => ['', ''];
        yield 'blank' => ['   ', ''];
        yield 'allowed characters stay unchanged' => ['TEST-01_a.b', 'TEST-01_a.b'];
        yield 'path separator becomes a hyphen' => ['feature/ABC-12', 'feature-ABC-12'];
        yield 'backslash becomes a hyphen' => ['feature\\ABC-12', 'feature-ABC-12'];
        yield 'other characters are dropped' => ['feat ure@#!', 'feature'];
        yield 'surrounding whitespace is trimmed' => ["  main\n", 'main'];
    }

    #[DataProvider('directoryNames')]
    public function testNormalizeReturnsADirectorySafeName(?string $feature, string $expected): void
    {
        self::assertSame($expected, FeatureUtility::normalize($feature));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unusableNames(): iterable
    {
        yield 'current directory' => ['.'];
        yield 'parent directory' => ['..'];
        yield 'only dots' => ['...'];
        yield 'only dropped characters' => ['@@@'];
    }

    #[DataProvider('unusableNames')]
    public function testNormalizeRejectsNamesThatWouldAddressTheBaseInstance(string $feature): void
    {
        $this->expectException(InvalidArgumentException::class);

        FeatureUtility::normalize($feature);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function hostnameLabels(): iterable
    {
        yield 'lower case, dots and underscores become hyphens' => ['TEST_01.Branch', 'test-01-branch'];
        yield 'path separator' => ['feature/ABC-12', 'feature-abc-12'];
        yield 'duplicate hyphens are collapsed' => ['feature/ABC--12', 'feature-abc-12'];
        yield 'leading and trailing hyphens are trimmed' => ['.main_', 'main'];
        yield 'exactly 63 characters stay unchanged' => [str_repeat('b', 63), str_repeat('b', 63)];
    }

    #[DataProvider('hostnameLabels')]
    public function testNormalizeReturnsAHostnameLabel(string $feature, string $expected): void
    {
        self::assertSame($expected, FeatureUtility::normalize($feature, true));
    }

    public function testNormalizeShortensALongHostnameLabelWithAHash(): void
    {
        self::assertSame(
            'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb-0b649bcb',
            FeatureUtility::normalize(str_repeat('b', 64), true),
        );
        self::assertSame(
            'feature-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx-22aaa475',
            FeatureUtility::normalize('feature/'.str_repeat('x', 64), true),
        );
    }

    public function testNormalizeKeepsTheHashStableForBranchNamesThatDifferOnlyInCase(): void
    {
        self::assertSame(
            FeatureUtility::normalize('feature/'.str_repeat('x', 64), true),
            FeatureUtility::normalize('FEATURE/'.str_repeat('X', 64), true),
        );
    }

    public function testNormalizeNeverReturnsALongerLabelThanDnsAllows(): void
    {
        foreach ([64, 70, 120, 500] as $length) {
            $label = FeatureUtility::normalize('feature/'.str_repeat('ab-', $length), true);

            self::assertLessThanOrEqual(63, strlen($label));
            self::assertMatchesRegularExpression('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/', $label);
        }
    }

    public function testNormalizeRejectsAHostnameLabelThatIsEmpty(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FeatureUtility::normalize('___', true);
    }
}
