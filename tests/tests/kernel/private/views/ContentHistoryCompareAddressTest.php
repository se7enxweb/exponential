<?php
/**
 * File containing the ContentHistoryCompareAddressTest class.
 *
 * The address /content/history/<object>/(compare)/<from>-<to>, without the database:
 * \Exponential\View\Kernel\Content\History::compareAddress().
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\View\Kernel\Content\History;

class ContentHistoryCompareAddressTest extends ezpTestCase
{
    public function testTwoVersionNumbers()
    {
        $this->assertSame( array( 3, 4 ), History::compareAddress( array( 'compare' => '3-4' ) ) );
        $this->assertSame( array( 12, 2 ), History::compareAddress( array( 'compare' => '12-2' ) ) );
    }

    public function testWithoutTheParameter()
    {
        $this->assertNull( History::compareAddress( array() ) );
        $this->assertNull( History::compareAddress( array( 'status' => 'archived' ) ) );
    }

    public function testAnythingElseIsNoComparison()
    {
        foreach ( array( '', '3', '3-', '-4', '0-4', '3-0', '3-4-5', '3_4', 'a-b', '3 - 4', '1234567890-1' ) as $value )
            $this->assertNull( History::compareAddress( array( 'compare' => $value ) ), $value );
        $this->assertNull( History::compareAddress( array( 'compare' => array( '3-4' ) ) ) );
    }
}
