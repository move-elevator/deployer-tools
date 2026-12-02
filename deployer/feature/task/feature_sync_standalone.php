<?php

namespace Deployer;

/**
 * This is an extendable task.
 */
// task() replaces a task of the same name, so an application recipe loaded before this file must not be overwritten
if (!Deployer::get()->tasks->has('feature:sync:standalone')) {
    task('feature:sync:standalone', [
        'feature:sync'
    ]);
}
