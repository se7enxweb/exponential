<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class ExtensionSkeletonTest extends TestCase
{
    private const ACTIONS = array( 'notify', 'hide', 'unhide', 'webhook', 'expai.draft', 'expai.translation.check', 'approval_mail', 'newsletter.send' );

    private function root(): string
    {
        return dirname( __DIR__, 3 );
    }

    public function testExtensionXmlParses(): void
    {
        $xml = simplexml_load_file( $this->root() . '/extension.xml' );
        self::assertNotFalse( $xml );
        // Shipped with the kernel: the version is the Exponential release it ships with, in both files
        self::assertSame( '6.0.15', (string) $xml->metadata->version );
        self::assertStringContainsString( "'Version'   => \"6.0.15\"", (string) file_get_contents( $this->root() . '/ezinfo.php' ) );
    }

    public function testIniIsPhpWrappedAndListsExactlyTheEightActions(): void
    {
        $text = file_get_contents( $this->root() . '/settings/expworkflow.ini.append.php' );
        self::assertStringStartsWith( '<?php /* #?ini charset="utf-8"?', $text );
        self::assertStringEndsWith( "*/ ?>\n", $text );

        $names = array();
        foreach ( explode( "\n", $text ) as $line )
        {
            if ( preg_match( '/^List\[\]=(.+)$/', trim( $line ), $m ) )
            {
                $names[] = $m[1];
            }
        }
        self::assertSame( self::ACTIONS, $names );
    }
}
