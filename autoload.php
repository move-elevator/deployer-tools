<?php

namespace Deployer;

require_once(__DIR__ . '/deployer/functions.php');


/*
 * notification
 */
require_once(__DIR__ . '/deployer/notification/config/set.php');
require_once(__DIR__ . '/deployer/notification/task/ms_teams.php');
require_once(__DIR__ . '/deployer/notification/task/deploy_prod_notify.php');

/*
 * build
 */
require_once(__DIR__ . '/deployer/build/autoload.php');

/*
 * rsync
 */
require_once(__DIR__ . '/deployer/rsync/config/set.php');
require_once(__DIR__ . '/deployer/rsync/task/check_dev_packages.php');

/*
 * sync
 */
require_once(__DIR__ . '/deployer/sync/config/set.php');
require_once(__DIR__ . '/deployer/sync/task/database_backup.php');

/*
 * backup
 */
require_once(__DIR__ . '/deployer/backup/config/set.php');
require_once(__DIR__ . '/deployer/backup/task/backup_exclude_cache.php');

/*
 * security
 */
require_once(__DIR__ . '/deployer/security/config/set.php');
require_once(__DIR__ . '/deployer/security/config/options.php');
require_once(__DIR__ . '/deployer/security/task/security.php');

/*
 * requirements
 */
require_once(__DIR__ . '/deployer/requirements/functions.php');
require_once(__DIR__ . '/deployer/requirements/config/set.php');
require_once(__DIR__ . '/deployer/requirements/task/requirements.php');
require_once(__DIR__ . '/deployer/requirements/task/check_locales.php');
require_once(__DIR__ . '/deployer/requirements/task/check_packages.php');
require_once(__DIR__ . '/deployer/requirements/task/check_sync_tool.php');
require_once(__DIR__ . '/deployer/requirements/task/check_image_processing.php');
require_once(__DIR__ . '/deployer/requirements/task/check_media_support.php');
require_once(__DIR__ . '/deployer/requirements/task/check_php_extensions.php');
require_once(__DIR__ . '/deployer/requirements/task/check_php_settings.php');
require_once(__DIR__ . '/deployer/requirements/task/check_database.php');
require_once(__DIR__ . '/deployer/requirements/task/check_database_grants.php');
require_once(__DIR__ . '/deployer/requirements/task/check_user.php');
require_once(__DIR__ . '/deployer/requirements/task/check_env.php');
require_once(__DIR__ . '/deployer/requirements/task/check_eol.php');
require_once(__DIR__ . '/deployer/requirements/task/check_disk_space.php');
require_once(__DIR__ . '/deployer/requirements/task/list.php');
require_once(__DIR__ . '/deployer/requirements/task/health.php');

/*
 * dev
 */
require_once(__DIR__ . '/deployer/dev/functions.php');
require_once(__DIR__ . '/deployer/dev/config/set.php');
require_once(__DIR__ . '/deployer/dev/config/options.php');
require_once(__DIR__ . '/deployer/dev/task/composer_update.php');
require_once(__DIR__ . '/deployer/dev/task/dump.php');
require_once(__DIR__ . '/deployer/dev/task/import.php');
require_once(__DIR__ . '/deployer/dev/task/npm_update.php');
require_once(__DIR__ . '/deployer/dev/task/qa.php');
require_once(__DIR__ . '/deployer/dev/task/release_finish.php');
require_once(__DIR__ . '/deployer/dev/task/release_reset.php');
require_once(__DIR__ . '/deployer/dev/task/start_new_release.php');
require_once(__DIR__ . '/deployer/dev/task/sync.php');
require_once(__DIR__ . '/deployer/dev/task/tabula_rasa.php');
require_once(__DIR__ . '/deployer/dev/task/test.php');
require_once(__DIR__ . '/deployer/dev/task/release.php');

/*
 * debug
 */
require_once(__DIR__ . '/deployer/debug/config/set.php');
require_once(__DIR__ . '/deployer/debug/task/debug_db.php');
require_once(__DIR__ . '/deployer/debug/task/debug_ssh.php');
require_once(__DIR__ . '/deployer/debug/task/debug_log_app.php');
