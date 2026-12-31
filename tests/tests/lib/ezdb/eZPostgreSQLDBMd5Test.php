<?php
/**
 * eZPostgreSQLDB::md5() works in a database without the extension pgcrypto.
 *
 * Without a PostgreSQL server only the expression is checked; on PostgreSQL the result is compared with PHP's md5().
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

    public function testTheResultIsThatOfPhp()
    {
        $db = eZDB::hasInstance() ? eZDB::instance() : null;
        if ( !$db || $db->databaseName() !== 'postgresql' || !$db->isConnected() )
            $this->markTestSkipped( 'Needs a PostgreSQL database' );

        foreach ( array( 'news', "gr\u{fc}\u{df}e-\u{65e5}\u{672c}", '' ) as $text )
        {
            $rows = $db->arrayQuery( 'SELECT ' . $db->md5( "'" . $db->escapeString( $text ) . "'" ) . ' AS hash' );
            $this->assertSame( md5( $text ), $rows[0]['hash'] );
        }
    }
}
