<?php
/**
 * Materialize (the container materialize/materialized) live (EXP_TEST_PGWIRE_MATERIALIZE_HOST ...): the checks of expPostgreSQLWireDataTableLiveTestCase, for a
 * database of the protocol that holds data tables, not a site.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expPostgreSQLWireDataTableLiveTestCase.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('pgwire-live')]
class expMaterializeLiveTest extends expPostgreSQLWireDataTableLiveTestCase
{
    const PROFILE = 'materialize';
    const DRIVER = 'expMaterializeDB';
}
