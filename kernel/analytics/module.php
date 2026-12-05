<?php
/**
 * The module analytics: no views of its own, only the policy function read of the feature set analytics of the API
 * contract (doc/eng-us/headless/analytics-and-audit.md): view counts, popular content and publishing activity.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$Module = array( 'name' => 'Analytics',
                 'variable_params' => true );

$ViewList = array();

$FunctionList = array();
// read: view counts, popular content and publishing activity through the API (set analytics)
$FunctionList['read'] = array();

?>
