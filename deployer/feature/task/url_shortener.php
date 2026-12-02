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

task('feature:urlshortener', static function () {
    if (!featureRequested()) {
        return;
    }
    if (!isUrlShortener()) {
        return;
    }

    $symlinkDir = get('deploy_path').'/current/'.get('web_path');

    runExtended('cd '.get('deploy_path_url_shortener')." && ln -sfn $symlinkDir ".get('feature'));
})
    ->select('type=feature-branch-deployment')
    ->desc('Add the feature branch symlink for the shortened url')
    ->once()
;

/**
 * Check if the url shortener function is activated.
 */
function isUrlShortener(): bool
{
    return has('feature_url_shortener') && get('feature_url_shortener');
}

/**
 * Initialize the url shortener function and adjust deploy_path & public_urls.
 *
 * @throws \Deployer\Exception\Exception
 */
function initUrlShortener(?string $feature = null): void
{
    if (!isUrlShortener()) {
        return;
    }

    debug('Adjust host configuration because of url shortener function');
    set('deploy_path_url_shortener', get('deploy_path'));
    set('deploy_path', get('deploy_path').'/'.get('feature_url_shortener_path').$feature);

    $publicUrls = [];
    foreach (get('public_urls') as $publicUrl) {
        $publicUrls[] = rtrim($publicUrl, '/').'/'.$feature.'/';
    }
    set('public_urls', $publicUrls);
}

function getUrlShortenerPath($feature): string
{
    return get('deploy_path_url_shortener')."/$feature";
}

/**
 * Remove the url shortener symlink to the feature branch instance.
 *
 * @throws \Deployer\Exception\Exception
 * @throws \Deployer\Exception\RunException
 * @throws \Deployer\Exception\TimeoutException
 */
function removeUrlShortenerPath($feature): void
{
    runExtended('rm -f '.getUrlShortenerPath($feature));
}
