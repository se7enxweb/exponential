<?php
/**
 * The texts of the saved-search alert: one hit is said in the singular ("1 new hits" before), and the German
 * administration shows them in German (the strings were missing from the context kernel/usernotification).
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expSearchAlertTextsTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    /** @return string[] the sources of ezpI18n::tr( 'kernel/usernotification', … ) in the class */
    private static function sources()
    {
        $php = (string)file_get_contents( self::root() . '/kernel/classes/usernotification/expsearchalertnotificationtype.php' );
        preg_match_all( "/ezpI18n::tr\\(\\s*'kernel\\/usernotification',\\s*'((?:[^'\\\\]|\\\\.)*)'/", $php, $m );
        return array_map( 'stripslashes', $m[1] );
    }

    public function testOneHitIsSaidInTheSingular()
    {
        $this->assertContains( 'One new hit was published since the last look.', self::sources() );
        $php = (string)file_get_contents( self::root() . '/kernel/classes/usernotification/expsearchalertnotificationtype.php' );
        $this->assertMatchesRegularExpression( '/\$count === 1/', $php );
    }

    public function testEveryTextIsTranslatedToGerman()
    {
        $ts = (string)file_get_contents( self::root() . '/share/translations/ger-DE/translation.ts' );
        $this->assertSame( 1, preg_match( '#<name>kernel/usernotification</name>(.*?)</context>#s', $ts, $m ) );
        foreach ( self::sources() as $source )
        {
            $pattern = '#<source>' . preg_quote( htmlspecialchars( $source, ENT_NOQUOTES ), '#' ) . '</source>\s*<translation>[^<]+</translation>#';
            $this->assertMatchesRegularExpression( $pattern, $m[1], $source );
        }
    }
}
