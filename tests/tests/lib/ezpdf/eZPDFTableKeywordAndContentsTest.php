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

    /** Each call adds its own text: what an earlier call wrote is not written again */
    public function testASecondTextDoesNotRepeatTheFirst()
    {
        $pdf = self::pdf();
        $pdf->ezText( "<C:callInsertTOC:One,1>First text\n" );
        $pdf->ezText( "Second text\n" );
        $pdf->ezText( '' );
        $this->assertSame( array( 'One' ), array_column( $pdf->TOC, 'label' ) );
        $this->assertSame( array( 'First text', 'Second text' ), self::texts( $pdf ) );
    }

    public static function contents()
    {
        return array(
            'without page numbers' => array( '', 18, array() ),
            'with page numbers' => array( '<C:callStartPageCounter:start:1:identifier:main>', 18, array( '1' ) ),
            'a size of one digit' => array( '<C:callStartPageCounter:start:1:identifier:main>', 8, array( '1' ) ),
        );
    }

    /**
     * The table of contents with dots up to the page number, as the template content/pdf/toc.tpl asks for it
     *
     * @dataProvider contents
     */
    #[PHPUnit\Framework\Attributes\DataProvider('contents')]
    public function testContentsWithDots( $counter, $size, $number )
    {
        $pdf = self::pdf();
        $pdf->ezText( "$counter<C:callInsertTOC:One,1>Heading\n" );
        $pdf->insertTOC( array( $size ), array( 0 ), true, 'Contents' );
        $this->assertSame( array_merge( array( 'Heading', 'Contents', 'One' ), $number ), self::texts( $pdf ) );
        if ( $number )
            $this->assertMatchesRegularExpression( '/ ' . $size . '\.0 Tf\s+\(1\) Tj/', $pdf->ezOutput( 1 ) );
    }

    public static function dots()
    {
        return array(
            'size:page' => array( '18:12', '18.0', '12' ),
            'one digit' => array( '8:12', '8.0', '12' ),
            'the form of older templates' => array( '1812', '18.0', '12' ),
        );
    }

    /**
     * A template or a subclass may write the directive itself, also as it was before the size had a mark
     *
     * @dataProvider dots
     */
    #[PHPUnit\Framework\Attributes\DataProvider('dots')]
    public function testBothFormsOfTheDotsDirective( $directive, $size, $number )
    {
        $pdf = self::pdf();
        $pdf->ezText( "Entry<C:dots:$directive>\n" );
        $this->assertSame( array( 'Entry', $number ), self::texts( $pdf ) );
        $this->assertMatchesRegularExpression( '/ ' . preg_quote( $size, '/' ) . ' Tf\s+\(' . $number . '\) Tj/', $pdf->ezOutput( 1 ) );
    }

    /** The link of the keyword index leads to the page of the keyword, also when its name is encoded in the directive */
    public function testTheIndexLinksToAKeywordWithASpace()
    {
        $messages = array();
        set_error_handler( function ( $type, $message ) use ( &$messages ) { $messages[] = $message; return true; } );
        try
        {
            $pdf = self::pdf();
            foreach ( array( 'plain', 'two' . eZPDFTable::SPACE . 'words', "gr\xFC\xDFe 100%25" ) as $keyword )
                $pdf->ezText( '<C:callKeyword:' . rawurlencode( $keyword ) . ">text\n" );
            $pdf->ezText( "<C:callIndex>\n" );
            $output = $pdf->ezOutput( 1 );
        }
        finally
        {
            restore_error_handler();
        }
        $this->assertSame( array(), $messages );
        $this->assertSame( 3, preg_match_all( '~/S /GoTo\s+/D \[\d+ 0 R /FitH~', $output ) );
    }

    public static function headingNumbers()
    {
        return array( array( '#indexLevel1:#indexLevel2' ), array( '#levelIndex1:#levelIndex2' ) );
    }

    /**
     * The number of the current heading in a header or footer: #indexLevel as in content/pdf/footer.tpl, #levelIndex as in header.tpl
     *
     * @dataProvider headingNumbers
     */
    #[PHPUnit\Framework\Attributes\DataProvider('headingNumbers')]
    public function testTheNumberOfTheHeadingInAFrame( $text )
    {
        $pdf = self::pdf();
        $pdf->ezText( "<C:callInsertTOC:One,1>One\n<C:callInsertTOC:Two,1>Two\n<C:callInsertTOC:Part,2>Part\n"
                    . '<ezGroup:callFrame:location:footer:page:all:newline:0:pageOffset:0:size:10>' . urlencode( $text ) . '</ezGroup:callFrame>' );
        $this->assertContains( '2:1', self::texts( $pdf ) );
    }

    private static function pdf()
    {
        $pdf = new eZPDFTable();
        $pdf->selectFont( dirname( __DIR__, 4 ) . '/lib/ezpdf/classes/fonts/Helvetica' );
        return $pdf;
    }

    /** @return string[] the texts of the document in the order they were written */
    private static function texts( $pdf )
    {
        preg_match_all( '/\(([^()]*)\) Tj/', $pdf->ezOutput( 1 ), $match );
        return array_values( array_filter( array_map( 'trim', $match[1] ), 'strlen' ) );
    }
}
