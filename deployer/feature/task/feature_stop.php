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

use MoveElevator\DeployerTools\Database\DbUtility;
use RuntimeException;

use function in_array;

require_once 'feature_init.php';
require_once 'url_shortener.php';

task('feature:stop', static function () {
    $feature = initFeature();

    if (in_array($feature, get('feature_stop_disallowed_names'))) {
        info('<info>Stopping the following features is not allowed: '.implode(', ', get('feature_stop_disallowed_names')).'. Please do that manually if necessary.</info>');

        return;
    }

    deleteFeature($feature);
})
  ->select('type=feature-branch-deployment')
  ->desc('Delete a feature branch instance. Typically used as a downstream pipeline.')
;

/**
 * Delete a feature branch including the instance folder and the related database.
 *
 * @throws \Deployer\Exception\Exception
 * @throws \Deployer\Exception\RunException
 * @throws \Deployer\Exception\TimeoutException
 */
function deleteFeature(?string $feature = null, $needConfirmation = false): void
{
    $feature = getFeatureName($feature);
    assertFeatureInstancePath($feature);

    $filesRemoveCommand = 'rm -rf '.get('deploy_path');

    if ($needConfirmation) {
        $delete = askConfirmation("Remove feature \"$feature\"? (<fg=gray>CLI: \"$filesRemoveCommand\"</>)", false);
        if (!$delete) {
            return;
        }
    }

    invoke('feature:deprovision');

    if (isUrlShortener()) {
        removeUrlShortenerPath($feature);
    }

    $manager = DbUtility::getDatabaseManager();
    $manager->delete($feature);
    runExtended($filesRemoveCommand);

    info("feature branch <fg=magenta;options=bold>$feature</> deleted");
}

/**
 * deploy_path is removed recursively, so it must be exactly one instance directory below deploy_base_path.
 *
 * @throws RuntimeException
 */
function assertFeatureInstancePath(string $feature): void
{
    $basePath = (string) get('deploy_base_path', '');
    $instance = isUrlShortener() ? get('feature_url_shortener_path').$feature : $feature;

    if ('' === $feature || '' === $basePath || get('deploy_path') !== $basePath.'/'.$instance) {
        throw new RuntimeException('Refusing to delete "'.get('deploy_path')."\": it is not the instance directory of feature \"$feature\" below \"$basePath\".");
    }
}
