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

task('debug:ssh', static function () {
    $activePath = get('deploy_path').'/'.(test('[ -L {{deploy_path}}/release ]') ? 'release' : 'current');
    $ssh_command = 'ssh -t '.get('remote_user').'@'.get('hostname')." \"cd $activePath ; bash --login\"";
    output()->writeln($ssh_command);
})
    ->desc('Get the ssh command to open the shell for a remote app');
