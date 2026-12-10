<?php
/**
 * eZDiffXMLTextEngine compares the plain text of two rich text fields (content.ini [ContentVersionDiffSettings]
 * UseSimplifiedXML=disabled, the default): the text it hands to the diff templates is plain text, without the entities
 * of the edit output, because the templates escape it when they print it. Before, quotes and apostrophes were shown
 * as &quot; and &#039; in the version comparison of content/history.
 *
 * No database: the two versions are stand-ins whose content() gives the XML.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZDiffXMLTextEngineTest extends PHPUnit\Framework\TestCase
{
    private static function version( $paragraphs )
    {
        $xml = '<?xml version="1.0" encoding="utf-8"?>' . "\n"
             . '<section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" '
             . 'xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" '
             . 'xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';
        foreach ( $paragraphs as $paragraph )
            $xml .= '<paragraph>' . htmlspecialchars( $paragraph, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</paragraph>';
        $xml .= '</section>';
        $content = new class( $xml ) {
            private $xml;
            public function __construct( $xml ) { $this->xml = $xml; }
            public function attribute( $name ) { return $name === 'xml_data' ? $this->xml : null; }
        };
        return new class( $content ) {
            private $content;
            public function __construct( $content ) { $this->content = $content; }
            public function content() { return $this->content; }
        };
    }

    /**
     * The text of the changes of one status (0 unchanged, 1 removed, 2 added), joined.
     */
    private static function text( $diff, $status )
    {
        $key = array( 0 => 'unchanged', 1 => 'removed', 2 => 'added' )[$status];
        $parts = array();
        foreach ( $diff->attribute( 'changes' ) as $change )
        {
            if ( $change['status'] === $status )
                $parts[] = $change[$key];
        }
        return implode( ' ', $parts );
    }

    protected function setUp(): void
    {
        if ( eZINI::instance( 'content.ini' )->variable( 'ContentVersionDiffSettings', 'UseSimplifiedXML' ) === 'enabled' )
            $this->markTestSkipped( 'content.ini compares the simplified XML here, not the plain text' );
    }

    public function testQuotesApostrophesAndAmpersandsArePlainText()
    {
        $engine = new eZDiffXMLTextEngine();
        $diff = $engine->createDifferenceObject(
            self::version( array( 'We are "the operator".' ) ),
            self::version( array( 'We are "the operator".', 'Your device\'s address & <settings>.' ) )
        );

        $added = self::text( $diff, 2 );
        $this->assertStringContainsString( 'device\'s', $added );
        $this->assertStringContainsString( '& <settings>', $added );
        $this->assertStringContainsString( '"the operator"', self::text( $diff, 0 ) );
        foreach ( $diff->attribute( 'changes' ) as $change )
        {
            foreach ( array( 'unchanged', 'removed', 'added' ) as $key )
            {
                if ( isset( $change[$key] ) )
                    $this->assertDoesNotMatchRegularExpression( '/&(quot|#0?39|apos|amp|lt|gt);/', $change[$key] );
            }
        }
    }

    public function testRemovedTextIsPlainTextToo()
    {
        $engine = new eZDiffXMLTextEngine();
        $diff = $engine->createDifferenceObject(
            self::version( array( 'Old "quoted" text' ) ),
            self::version( array( 'New text' ) )
        );
        $this->assertStringContainsString( '"quoted"', self::text( $diff, 1 ) );
    }
}
