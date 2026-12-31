<?php
/**
 * eZPostgreSQLDB::md5() uses PostgreSQL's built-in function. eZPostgreSQLDBMd5LiveTest compares the results.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezdb
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
class eZPostgreSQLDBMd5Test extends PHPUnit\Framework\TestCase
{
    public function testTheExpressionNeedsNoExtension()
    {
        $db = ( new ReflectionClass( 'eZPostgreSQLDB' ) )->newInstanceWithoutConstructor();
        $this->assertSame( "md5( 'news' )", trim( $db->md5( "'news'" ) ) );
    }
}
