<?php
/**
 * A PDF with keywords and with entries of its table of contents is built without a PHP message, and both keep their
 * text: the text arrives encoded in the callback of the PDF text, with the marks eZPDFTable uses for white space.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
class eZPDFTableKeywordAndContentsTest extends PHPUnit\Framework\TestCase
{
    public function testKeywordsAndContentsAreWrittenWithoutAMessage()
    {
        $messages = array();
        set_error_handler( function ( $type, $message ) use ( &$messages ) { $messages[] = $message; return true; } );
        try
        {
            $pdf = new eZPDFTable();
            $pdf->selectFont( dirname( __DIR__, 4 ) . '/lib/ezpdf/classes/fonts/Helvetica' );
            $space = eZPDFTable::SPACE;
            $pdf->ezText( '<C:callInsertTOC:' . rawurlencode( "First{$space}chapter" ) . ",1>First chapter\n" );
            $pdf->ezText( '<C:callKeyword:' . rawurlencode( "two{$space}words" ) . ">two words\n" );
            $output = $pdf->ezOutput();
        }
        finally
        {
            restore_error_handler();
        }
        $this->assertSame( array(), $messages );
        $this->assertStringStartsWith( '%PDF', $output );
        $this->assertSame( array( 'First chapter' ), array_unique( array_column( $pdf->TOC, 'label' ) ) );
        $this->assertSame( array( 'two words' ), array_keys( $pdf->KeywordArray ) );
    }
}
