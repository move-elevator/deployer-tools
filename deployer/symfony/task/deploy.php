<?php

/*
 * This file is part of the "deployer-tools" Composer package.
 *
 * (c) Konrad Michalik <km@move-elevator.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Deployer;

// Reuse https://github.com/sourcebroker/deployer-extended-symfony/blob/main/deployer/deploy/task/deploy.php
task('deploy', [
    // Standard deployer task.
    'deploy:info',

    // Standard deployer task.
    'deploy:setup',

    // Read more on https://github.com/sourcebroker/deployer-extended#deploy-check-lock
    'deploy:check_lock',
    // Standard deployer task.
    'deploy:lock',

    // Warn about (or abort on) dev packages in the rsync source.
    'deploy:check:dev_packages',

    // Standard deployer task.
    'deploy:release',

    // Building assets
    'build:assets',

    // Transfer application to remote
    'rsync',

    // Standard deployer task.
    'deploy:shared',

    // Standard deployer task.
    'deploy:writable',

    // Standard deployer task.
    'deploy:clear_paths',

    // Special for symfony
    'deploy:database:update',

    // Special for symfony
    'deploy:ckeditor:install',

    // Special for symfony
    'deploy:assets:install',

    // Special for symfony
    'deploy:cache:clear',

    // Special for symfony
    'deploy:cache:warmup',

    // Adjust permissions
    'deploy:writable:chmod',

    // Truncate caching tables, all cf_* tables
    // Read more on https://github.com/sourcebroker/deployer-extended-database#db-truncate
    //    'db:truncate',

    // Standard deployer task.
    'deploy:symlink',

    // Clear php cli cache.
    // Read more on https://github.com/sourcebroker/deployer-extended#cache-clear-php-cli
    'cache:clear_php_cli',

    // Clear frontend http cache.
    // Read more on https://github.com/sourcebroker/deployer-extended#cache-clear-php-http
    'cache:clear_php_http',

    // Standard deployer task.
    'deploy:unlock',

    // Standard deployer task.
    'deploy:cleanup',

    // Standard deployer task.
    'deploy:success',
])->desc('Deploy your Symfony5 project');

after('deploy:failed', 'deploy:unlock');
