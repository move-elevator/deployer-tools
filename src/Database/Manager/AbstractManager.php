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

use Exception;
use MoveElevator\DeployerTools\Database\Exception\DatabaseException;
use MoveElevator\DeployerTools\Utility\{FeatureUtility, MysqlUtility, VarUtility};

use function Deployer\{get, input, isFeatureSubdomainMode, runExtended};
use function strlen;

abstract class AbstractManager
{
    final public function run(string $command, bool $useDoubleQuotes = true): string
    {
        try {
            $databaseUser = get('database_user');
            $databaseHost = get('database_host');
            $databasePort = get('database_port');
            $databasePassword = VarUtility::getDatabasePassword();
            $quote = $useDoubleQuotes ? '"' : '\'';

            if (empty($databaseUser) || empty($databaseHost) || empty($databasePassword)) {
                throw DatabaseException::configurationMissing('database connection parameters');
            }

            return runExtended(MysqlUtility::command(get('mysql'), $databaseUser, $databaseHost, (int) $databasePort, "-e {$quote}$command{$quote}"), null, null, MysqlUtility::secret($databasePassword), real_time_output: false);
        } catch (Exception $e) {
            throw DatabaseException::connectionFailed($e->getMessage(), $e);
        }
    }

    /**
     * Generate a database name.
     */
    final public function getDatabaseName(?string $feature = null): string
    {
        // both parts are normalized separately, so the "--" separator survives
        $project = FeatureUtility::normalize((string) get('project'));
        $feature = $this->getFeatureName($feature);

        // truncate the project prefix, not the concatenated name: $feature alone may already
        // carry a uniqueness hash suffix (hostname mode, see FeatureUtility::normalize()), and
        // cutting the combined string to 63 chars from the right would silently discard
        // exactly that suffix, letting distinct long-named instances collide on one database
        $separator = '--';
        $projectBudget = 63 - strlen($separator) - strlen($feature);
        if ($projectBudget < 1) {
            return substr($feature, 0, 63);
        }

        return substr($project, 0, $projectBudget).$separator.$feature;
    }

    /**
     * The database name the instance actually uses, managers with a fixed database pool override this.
     */
    public function resolveDatabaseName(?string $feature = null): string
    {
        return $this->getDatabaseName($feature);
    }

    final public function getFeatureName(?string $feature = null): string
    {
        // only null and blank count as absent, "0" is a valid instance name
        if (null === $feature || '' === trim($feature)) {
            $feature = (string) input()->getOption('feature');
        }

        // must match Deployer\getFeatureName(), or the directory and the database name diverge
        return FeatureUtility::normalize($feature, isFeatureSubdomainMode());
    }
}
