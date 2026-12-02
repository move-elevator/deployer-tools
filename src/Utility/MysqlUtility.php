<?php

declare(strict_types=1);

namespace MoveElevator\DeployerTools\Utility;

class MysqlUtility
{
    /**
     * The password stays out of the command: Deployer replaces %secret% with secret() only when it runs the
     * command, so logs and error messages keep the placeholder.
     */
    public static function command(string $binary, string $user, string $host, int $port, string $arguments): string
    {
        return sprintf('%s -u %s -p%%secret%% -h %s -P %d %s', $binary, escapeshellarg($user), escapeshellarg($host), $port, $arguments);
    }

    /**
     * Quote the password for the shell, because Deployer inserts the secret into the command verbatim.
     */
    public static function secret(string $password): string
    {
        return escapeshellarg($password);
    }
}
