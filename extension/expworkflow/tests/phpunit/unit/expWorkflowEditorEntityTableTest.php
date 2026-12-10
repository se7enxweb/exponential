<?php
// Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.

use PHPUnit\Framework\TestCase;

/**
 * The editor decodes the names of ezjsc::search, which encodes them with htmlentities() (HTML 4.01 table).
 * The table in expworkflow_editor.js must be PHP's table. D:fix-workflow-designer-followups/3
 */
class expWorkflowEditorEntityTableTest extends TestCase
{
    public function testEditorTableIsTheHtml401TableOfHtmlentities(): void
    {
        $js = file_get_contents( __DIR__ . '/../../../design/admin4/javascript/expworkflow_editor.js' );
        self::assertSame( 1, preg_match( "/var ENTITY_TABLE = '([^']*)';/", $js, $m ), 'ENTITY_TABLE not found' );
        $fromJs = array();
        foreach ( explode( ' ', $m[1] ) as $pair )
        {
            list( $name, $code ) = explode( ':', $pair );
            $fromJs[$name] = mb_chr( (int) $code, 'UTF-8' );
        }
        $fromPhp = array();
        foreach ( get_html_translation_table( HTML_ENTITIES, ENT_QUOTES | ENT_HTML401, 'UTF-8' ) as $char => $entity )
        {
            $name = substr( $entity, 1, -1 );
            if ( $name[0] !== '#' )
                $fromPhp[$name] = $char;
        }
        ksort( $fromJs );
        ksort( $fromPhp );
        self::assertSame( $fromPhp, $fromJs );
    }
}
