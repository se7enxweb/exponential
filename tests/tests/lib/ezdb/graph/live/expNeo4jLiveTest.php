<?php
/**
 * The scenarios of the graph drivers against a Neo4j server (EXP_TEST_NEO4J_HOST, _PORT (7474), _USER, _PASSWORD,
 * _DATABASE (neo4j)).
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
class expNeo4jLiveTest extends expGraphLiveCase
{
    protected function engine()
    {
        return 'neo4j';
    }

    protected function driverClass()
    {
        return 'expNeo4jDB';
    }
}
