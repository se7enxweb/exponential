<?php
/**
 * File containing the eZContentObjectTreeNodeLikeFilterPatternTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class eZContentObjectTreeNodeLikeFilterPatternTest extends TestCase
{
    public static function patterns()
    {
        return array(
            'escaped and plain asterisk' => array( 'a\*b*', 'a*b%' ),
            'double asterisk' => array( '**', '%%' ),
            'literal percent, plain underscore' => array( '50%_off', '50!%_off' ),
            'plain underscore' => array( 'a_b', 'a_b' ),
            'escaped backslash before asterisk' => array( '\\\\*', '\\%' ),
            'backslash before other char' => array( 'c:\\temp*', 'c:\\temp%' ),
            'trailing backslash with text' => array( 'ends with \\', 'ends with \\' ),
            'backslash before quote' => array( "d\\'arc", "d\\'arc" ),
            'exclamation mark' => array( 'hi!', 'hi!!' ),
            'empty' => array( '', '' ),
            'multibyte' => array( 'ä*ö', 'ä%ö' ),
            'lone backslash' => array( '\\', '\\' ),
            'escaped percent and underscore' => array( '50\\%\\_off', '50!%!_off' ),
            'escaped percent' => array( '\\%x', '!%x' ),
        );
    }

    #[DataProvider( 'patterns' )]
    public function testPattern( $value, $expected )
    {
        $this->assertSame( $expected, eZContentObjectTreeNode::likeFilterPattern( $value ) );
    }
}
