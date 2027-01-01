<?php
/**
 * File containing the eZKeywordVersionsTest class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 * @group database
 */

require_once __DIR__ . '/eZKeywordVersionsEngineChecks.php';

/**
 * Another system that shares the database links keywords to single versions, in ezkeyword_attribute_link.version.
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZKeywordVersionsTest extends ezpDatabaseTestCase
{
    use eZKeywordVersionsEngineChecks;

    public function setUp(): void
    {
        parent::setUp();
        $this->makeObject();
    }
}
