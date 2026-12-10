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

use MoveElevator\DeployerTools\Database\Exception\DatabaseException;
use MoveElevator\DeployerTools\Utility\VarUtility;
use RuntimeException;

use function array_slice;
use function Deployer\{debug, get, has, set};
use function is_string;
use function sprintf;

/**
 * Database Management "Simple".
 *
 * This manager supports the database management via a simple user with limited privileges. The idea behind this is to use a fixed pool of existing databases.
 */
class Simple extends AbstractManager implements ManagerInterface
{
    private readonly FileAssignmentManager $assignmentManager;

    public function __construct()
    {
        $this->assignmentManager = new FileAssignmentManager();
    }

    public function create(): void
    {
        debug('Creating database');
        $this->ensureDatabasePoolExists();

        if (!$this->hasFreeAssignments() && null === $this->assignmentManager->getAssignment($this->getFeatureName())) {
            throw DatabaseException::noFreeDatabases();
        }

        $database = $this->assignmentManager->getAssignment($this->getFeatureName()) ?: $this->getFreeAssignment();
        $databaseConfiguration = $this->getDatabaseConfiguration($database);
        $this->checkAssignmentConfiguration($databaseConfiguration);
        $this->assignmentManager->updateAssignment($database, $this->getFeatureName());
        $this->initDatabaseConfiguration($database);
    }

    public function delete(string $feature): void
    {
        debug('Deleting database');
        $this->ensureDatabasePoolExists();
        $this->initDatabaseConfiguration(feature: $feature);
        $this->dropTables($this->resolveDatabaseName($feature));
        $this->assignmentManager->removeAssignment($this->getFeatureName($feature));
    }

    public function exists(?string $feature = null): bool
    {
        debug('Check database exists');
        $feature = $this->getFeatureName($feature);
        $this->ensureDatabasePoolExists();
        $databaseName = $this->resolveDatabaseName($feature);

        if (empty($databaseName)) {
            return false;
        }

        $this->initDatabaseConfiguration(feature: $feature);
        $databaseExistsCommand = sprintf(
            "SELECT COUNT(*) AS count FROM information_schema.tables WHERE table_schema = '%s';",
            $databaseName,
        );
        $result = $this->run($databaseExistsCommand);
        $lines = explode("\n", trim($result));
        $count = isset($lines[1]) ? (int) trim($lines[1]) : 0;

        return $count > 0;
    }

    public function resolveDatabaseName(?string $feature = null): string
    {
        $databaseAssignment = $this->assignmentManager->getAssignment($this->getFeatureName($feature));

        if (!$databaseAssignment) {
            return '';
        }

        return $this->getDatabaseConfiguration($databaseAssignment)['database_name'] ?? '';
    }

    private function getFreeAssignment(): ?string
    {
        $used = $this->assignmentManager->getUsedDatabases();
        $pool = get('database_pool');
        $free = array_diff(array_keys($pool), $used);

        return $free ? array_shift($free) : null;
    }

    private function hasFreeAssignments(): bool
    {
        return !empty(array_diff(array_keys(get('database_pool')), $this->assignmentManager->getUsedDatabases()));
    }

    private function getDatabaseConfiguration(string $database): array
    {
        $pool = get('database_pool');
        if (!isset($pool[$database])) {
            throw DatabaseException::configurationMissing("Database '{$database}' in pool");
        }

        $configuration = [];
        foreach ($pool[$database] as $key => $value) {
            if (is_string($value) && '' !== $value) {
                $resolved = VarUtility::resolveEnvironmentReference($value);
                if ('' === $resolved) {
                    throw DatabaseException::configurationMissing("environment variable {$value} for '{$key}' of pool entry '{$database}'");
                }
                $value = $resolved;
            }
            $configuration[$key] = $value;
        }

        return $configuration;
    }

    private function initDatabaseConfiguration(?string $database = null, ?string $feature = null): void
    {
        if (!$database) {
            $database = $this->assignmentManager->getAssignment($this->getFeatureName($feature));
        }

        foreach ($this->getDatabaseConfiguration((string) $database) as $key => $value) {
            set($key, $value);
        }
    }

    private function checkAssignmentConfiguration(array $assignment): void
    {
        $requiredKeys = ['database_user', 'database_password', 'database_name'];
        $isValid = !array_diff_key(array_flip($requiredKeys), array_filter($assignment));

        if (!$isValid) {
            throw new RuntimeException(sprintf('Invalid database assignment configuration. Required keys: %s', implode(', ', $requiredKeys)));
        }
    }

    private function ensureDatabasePoolExists(): void
    {
        if (!has('database_pool')) {
            throw DatabaseException::poolNotConfigured();
        }
    }

    private function dropTables(string $database): void
    {
        $result = $this->run(sprintf("SELECT table_name FROM information_schema.tables WHERE table_schema = '%s';", $database));
        $lines = array_values(array_filter(array_map(trim(...), explode("\n", $result)), static fn (string $line): bool => '' !== $line));
        // the first line is the column header
        $tables = array_slice($lines, 1);

        if ([] === $tables) {
            return;
        }

        // the client connects without a default database, so every table is qualified
        $quote = static fn (string $name): string => '`'.str_replace('`', '``', $name).'`';
        $quotedTables = implode(', ', array_map(static fn (string $table): string => $quote($database).'.'.$quote($table), $tables));
        $statement = "SET FOREIGN_KEY_CHECKS = 0; DROP TABLE IF EXISTS {$quotedTables};";
        // single quotes keep the shell from executing the backticks, a quote inside a name has to be escaped for them
        $this->run(str_replace("'", "'\\''", $statement), useDoubleQuotes: false);
    }
}
