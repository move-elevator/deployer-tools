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

namespace MoveElevator\DeployerTools\Tests\Unit\Requirements;

use PHPUnit\Framework\Attributes\{CoversFunction, DataProvider};
use PHPUnit\Framework\TestCase;

use function Deployer\{meetsPhpRequirement, parseGlobalGrants, parsePhpBytes};

#[CoversFunction('Deployer\parsePhpBytes')]
#[CoversFunction('Deployer\meetsPhpRequirement')]
#[CoversFunction('Deployer\parseGlobalGrants')]
final class RequirementsFunctionsTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int}>
     */
    public static function phpByteValues(): iterable
    {
        yield 'megabytes' => ['128M', 134217728];
        yield 'gigabytes' => ['1G', 1073741824];
        yield 'kilobytes' => ['512K', 524288];
        yield 'lower case unit' => ['256m', 268435456];
        yield 'lower case gigabytes' => ['2g', 2147483648];
        yield 'surrounding whitespace' => [' 64M ', 67108864];
        yield 'plain bytes' => ['1024', 1024];
        yield 'unlimited' => ['-1', -1];
        yield 'empty' => ['', 0];
        yield 'not a number' => ['abc', 0];
    }

    #[DataProvider('phpByteValues')]
    public function testParsePhpBytesConvertsTheShorthandNotation(string $value, int $expected): void
    {
        self::assertSame($expected, parsePhpBytes($value));
    }

    /**
     * @return iterable<string, array{string, string, string, bool}>
     */
    public static function phpRequirements(): iterable
    {
        yield 'bytes: more than required' => ['256M', '128M', 'memory_limit', true];
        yield 'bytes: exactly the requirement' => ['128M', '128M', 'memory_limit', true];
        yield 'bytes: less than required' => ['64M', '128M', 'memory_limit', false];
        yield 'bytes: different units' => ['1G', '512M', 'post_max_size', true];
        yield 'bytes: upload limit too small' => ['2M', '8M', 'upload_max_filesize', false];
        yield 'bytes: unlimited meets any requirement' => ['-1', '128M', 'memory_limit', true];
        yield 'bytes: nothing meets an unlimited requirement' => ['512M', '-1', 'memory_limit', false];
        yield 'bytes: unlimited meets unlimited' => ['-1', '-1', 'memory_limit', true];
        yield 'numeric: more than required' => ['2000', '1000', 'max_input_vars', true];
        yield 'numeric: less than required' => ['500', '1000', 'max_input_vars', false];
        yield 'numeric: zero execution time is unlimited' => ['0', '30', 'max_execution_time', true];
        yield 'numeric: short execution time' => ['10', '30', 'max_execution_time', false];
        yield 'numeric: zero is no exception for other settings' => ['0', '1000', 'max_input_vars', false];
        yield 'numeric: pcre.jit enabled' => ['1', '1', 'pcre.jit', true];
        yield 'numeric: pcre.jit disabled' => ['0', '1', 'pcre.jit', false];
        yield 'numeric: opcache memory' => ['128', '64', 'opcache.memory_consumption', true];
        yield 'other: equal values' => ['On', 'On', 'display_errors', true];
        yield 'other: different values' => ['Off', 'On', 'display_errors', false];
        yield 'other: the comparison is case sensitive' => ['on', 'On', 'display_errors', false];
    }

    #[DataProvider('phpRequirements')]
    public function testMeetsPhpRequirementComparesBySettingType(string $actual, string $expected, string $setting, bool $meets): void
    {
        self::assertSame($meets, meetsPhpRequirement($actual, $expected, $setting));
    }

    public function testParseGlobalGrantsAcceptsAllPrivileges(): void
    {
        self::assertSame(
            ['ok' => true, 'missing' => []],
            parseGlobalGrants('GRANT ALL PRIVILEGES ON *.* TO `root`@`localhost` WITH GRANT OPTION'),
        );
        self::assertSame(['ok' => true, 'missing' => []], parseGlobalGrants("GRANT USAGE ON *.* TO `u`@`%`\nGRANT ALL ON *.* TO `u`@`%`"));
    }

    public function testParseGlobalGrantsAcceptsEveryRequiredGrant(): void
    {
        $grants = 'GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, INDEX, ALTER, CREATE TEMPORARY TABLES, LOCK TABLES, '
            .'EXECUTE, CREATE VIEW, SHOW VIEW, CREATE ROUTINE, ALTER ROUTINE ON *.* TO `u`@`%`';

        self::assertSame(['ok' => true, 'missing' => []], parseGlobalGrants($grants));
    }

    public function testParseGlobalGrantsIgnoresCaseAndWindowsLineEndings(): void
    {
        $grants = "grant select, insert, update, delete, create, drop, index, alter on *.* to u\r\n"
            ."grant create temporary tables, lock tables, execute, create view, show view, create routine, alter routine on *.* to u\r\n";

        self::assertSame(['ok' => true, 'missing' => []], parseGlobalGrants($grants));
    }

    public function testParseGlobalGrantsNamesTheMissingGrants(): void
    {
        self::assertSame(
            [
                'ok' => false,
                'missing' => [
                    'UPDATE',
                    'DELETE',
                    'CREATE',
                    'DROP',
                    'INDEX',
                    'ALTER',
                    'CREATE TEMPORARY TABLES',
                    'LOCK TABLES',
                    'EXECUTE',
                    'CREATE VIEW',
                    'SHOW VIEW',
                    'CREATE ROUTINE',
                    'ALTER ROUTINE',
                ],
            ],
            parseGlobalGrants('GRANT SELECT, INSERT ON *.* TO `u`@`%`'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function grantsWithoutAnyGlobalPrivilege(): iterable
    {
        yield 'empty output' => [''];
        yield 'usage only' => ['GRANT USAGE ON *.* TO `u`@`%`'];
        yield 'all privileges on one database only' => ['GRANT ALL PRIVILEGES ON `app`.* TO `u`@`%`'];
        yield 'select on one table only' => ['GRANT SELECT ON `app`.`pages` TO `u`@`%`'];
    }

    #[DataProvider('grantsWithoutAnyGlobalPrivilege')]
    public function testParseGlobalGrantsRequiresEveryGrantOnTheGlobalLevel(string $grants): void
    {
        $result = parseGlobalGrants($grants);

        self::assertFalse($result['ok']);
        self::assertSame(
            [
                'SELECT',
                'INSERT',
                'UPDATE',
                'DELETE',
                'CREATE',
                'DROP',
                'INDEX',
                'ALTER',
                'CREATE TEMPORARY TABLES',
                'LOCK TABLES',
                'EXECUTE',
                'CREATE VIEW',
                'SHOW VIEW',
                'CREATE ROUTINE',
                'ALTER ROUTINE',
            ],
            $result['missing'],
        );
    }
}
