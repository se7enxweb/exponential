<?php
/**
 * File containing the expDataTypeIsAvailableTest class.
 *
 * eZDataType::isAvailable() without a database: a datatype of the kernel is available, one that no datatype
 * directory has is not, and asking writes nothing to the error log (the class package handler uses it to leave
 * out the attributes of a datatype the installation does not have).
 *
 *     php vendor/bin/phpunit --filter expDataTypeIsAvailableTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expDataTypeIsAvailableTest extends ezpTestCase
{
    public function testKernelDatatypeIsAvailable()
    {
        $this->assertTrue( eZDataType::isAvailable( 'ezstring' ) );
        $this->assertTrue( eZDataType::isAvailable( 'ezurl' ) );
    }

    public function testRegisteredDatatypeIsAvailable()
    {
        eZDataType::create( 'ezboolean' );
        $this->assertTrue( isset( $GLOBALS['eZDataTypes']['ezboolean'] ) );
        $this->assertTrue( eZDataType::isAvailable( 'ezboolean' ) );
    }

    public function testMissingDatatypeIsNotAvailableAndNotLogged()
    {
        $type = 'expnosuchdatatype' . mt_rand( 1000, 9999 );
        $errorsBefore = count( eZDebug::instance()->DebugStrings ?? array() );
        $this->assertFalse( eZDataType::isAvailable( $type ) );
        $this->assertFalse( isset( $GLOBALS['eZDataTypes'][$type] ) );
        $this->assertSame( $errorsBefore, count( eZDebug::instance()->DebugStrings ?? array() ) );
    }
}
