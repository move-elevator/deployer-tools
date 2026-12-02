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

use Deployer\Exception\Exception;
use Deployer\Task\GroupTask;

use function in_array;
use function is_array;

function getNewVersion(): string
{
    if (null === input()->getOption('new-version')) {
        $version = ask('New release version?', guessNextMinorVersion());
    } else {
        $version = input()->getOption('new-version');
    }

    if (!preg_match(get('dev_semver_regex'), $version)) {
        throw new Exception("Given version '$version' not matching semantic version constraints", 1711458465);
    }

    set('new_version', $version);

    return $version;
}

function guessNextMinorVersion(): string|bool
{
    try {
        $lastTag = preg_replace('/^v/', '', runLocally('git describe --tags --abbrev=0'));
        $lastTagParts = explode('.', $lastTag);
        if (!preg_match(get('dev_semver_regex'), $lastTag)) {
            return false;
        }
        $lastTagParts[1] = (int) $lastTagParts[1] + 1;
        $lastTagParts[2] = 0;

        return implode('.', $lastTagParts);
    } catch (Exception) {
        return false;
    }
}

function getSubTask(string $task): array
{
    $task = Deployer::get()->tasks->get($task);
    if ($task->isEnabled()) {
        if ($task instanceof GroupTask) {
            $subTasks = [];
            foreach ($task->getGroup() as $subtask) {
                $subTasks = array_merge($subTasks, getSubTask($subtask));
            }

            return $subTasks;
        }

        return [$task->getName()];
    }

    return [];
}

function checkStepIsEnabled(string $step): bool
{
    if (is_array(get('dev_disabled_tasks')) && in_array($step, get('dev_disabled_tasks'))) {
        warning("Skip step \"$step\"");

        return false;
    }

    return true;
}

function commit(string $message, array $files): void
{
    // git add fails for a file that is missing or ignored, like the lock file of a project that does not track it
    $files = array_filter($files, static fn (string $file): bool => testLocally('[ -e '.escapeshellarg($file).' ]') && !testLocally('git check-ignore -q '.escapeshellarg($file)));
    if (empty($files)) {
        warning("Nothing to commit for \"$message\", none of the files exists or is tracked");

        return;
    }

    $paths = implode(' ', array_map('escapeshellarg', $files));
    runLocally("git add $paths");
    // the paths keep everything else that is already staged out of the commit
    runLocally('git commit '.get('dev_git_commit_options')." -m \"$message\" -- $paths");
}
