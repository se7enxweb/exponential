<?php
/**
 * The scenarios of the graph drivers against an ArangoDB server (EXP_TEST_ARANGODB_HOST, _PORT (8529), _USER (root),
 * _PASSWORD, _DATABASE (exp_test)).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expGraphLiveCase.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('graph')]
#[\PHPUnit\Framework\Attributes\Group('graph-live')]
class expArangoDBLiveTest extends expGraphLiveCase
{
    protected function engine()
    {
        return 'arangodb';
    }

    protected function driverClass()
    {
        return 'expArangoDBDB';
    }
}
