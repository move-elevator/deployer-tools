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

/**
 * Debug.
 */
set('debug_log_date_format', 'Y-m-d H:i:s');
set('debug_log_preview_length', 350);
set('debug_log_default_header', ['#', 'Date', 'Level', 'Message']);
set('debug_log_tail_options', '');
