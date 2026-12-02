<?php

declare(strict_types=1);

namespace MoveElevator\DeployerTools\Database\Manager;

use MoveElevator\DeployerTools\Database\Exception\DatabaseException;
use MoveElevator\DeployerTools\Utility\FeatureUtility;
use MoveElevator\DeployerTools\Utility\MysqlUtility;
use MoveElevator\DeployerTools\Utility\VarUtility;

use function Deployer\get;
use function Deployer\run;
use function Deployer\input;
use function Deployer\isFeatureSubdomainMode;
use function Deployer\runExtended;
use function Deployer\test;

abstract class AbstractManager
{
    public function run(string $command, bool $useDoubleQuotes = true): string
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
        } catch (\Exception $e) {
            throw DatabaseException::connectionFailed($e->getMessage(), $e);
        }
    }

    /**
     * Generate a database name
     * @param ?string $feature
     * @return string
     */
    public function getDatabaseName(?string $feature = null): string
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

        return substr($project, 0, $projectBudget) . $separator . $feature;
    }


    public function getFeatureName(?string $feature = null): string
    {
        // only null and blank count as absent, "0" is a valid instance name
        if (null === $feature || '' === trim($feature)) {
            $feature = (string) input()->getOption('feature');
        }

        // must match Deployer\getFeatureName(), or the directory and the database name diverge
        return FeatureUtility::normalize($feature, isFeatureSubdomainMode());
    }
}
