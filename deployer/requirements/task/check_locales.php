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

namespace Deployer;

use Deployer\Exception\RunException;

use function in_array;

task('requirements:check:locales', static function (): void {
    if (!get('requirements_check_locales_enabled')) {
        return;
    }

    try {
        $availableLocales = strtolower(run('locale -a 2>/dev/null'));
    } catch (RunException) {
        addRequirementRow('Locales', REQUIREMENT_SKIP, 'Could not retrieve locale list');

        return;
    }

    $localeLines = array_map('trim', explode("\n", $availableLocales));

    foreach (get('requirements_locales') as $locale) {
        $normalizedLocale = strtolower($locale);
        $altLocale = str_replace('.utf8', '.utf-8', $normalizedLocale);

        $found = in_array($normalizedLocale, $localeLines, true)
            || in_array($altLocale, $localeLines, true);

        if ($found) {
            addRequirementRow("Locale: $locale", REQUIREMENT_OK, 'Available');
        } else {
            addRequirementRow("Locale: $locale", REQUIREMENT_FAIL, 'Not available');
        }
    }
})->hidden();
