<?php
/**
 * The scenarios of the graph drivers against a SurrealDB server (EXP_TEST_SURREALDB_HOST, _PORT (8000), _USER (root),
 * _PASSWORD, _DATABASE (exp_test), _NAMESPACE (exp_test)).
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
class expSurrealDBLiveTest extends expGraphLiveCase
{
    protected function engine()
    {
        return 'surrealdb';
    }

    protected function driverClass()
    {
        return 'expSurrealDBDB';
    }
}
