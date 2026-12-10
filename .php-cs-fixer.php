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

use KonradMichalik\PhpCsFixerPreset\Config;
use KonradMichalik\PhpCsFixerPreset\Rules\Header;
use KonradMichalik\PhpCsFixerPreset\Rules\Set\RuleSet;
use Symfony\Component\Finder\Finder;

return Config::create()
    ->withRule(
        Header::fromComposer(),
    )
    // Recipe files call trim() and friends on get() values, strict types would turn a null into a TypeError.
    // Inside "namespace Deployer;" the shortened \Exception would resolve to Deployer\Exception.
    // The manager hooks of AbstractManager (resolveDatabaseName) are meant to be overridden, a blanket final breaks Simple.
    ->withRule(
        RuleSet::fromArray([
            'declare_strict_types' => false,
            'fully_qualified_strict_types' => false,
            'final_public_method_for_abstract_class' => false,
        ]),
    )
    // dist/ is copied to the target server and runs standalone
    ->withFinder(static fn (Finder $finder) => $finder
        ->in([__DIR__.'/src', __DIR__.'/deployer', __DIR__.'/tests'])
        ->notPath('#(^|/)dist/#'))
;
