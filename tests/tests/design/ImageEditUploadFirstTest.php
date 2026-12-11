<?php
/**
 * The edit template of the image datatype (content/datatype/edit/ezimage.tpl) in design/standard and design/admin4
 * puts the upload first, and shows the current image, its details and the "Remove image" button only when the
 * field holds an image. Before, both drew "Current image", "There is no image file." and a disabled "Remove image"
 * button above the upload on a field without an image. Checked on the files alone (no database):
 *
 * - the file input comes before the "Current image" heading and the remove button;
 * - the heading, the image table and the remove button are inside {if $attribute_content.original.is_valid}, and
 *   that block holds no {else} with a remove button;
 * - no "There is no image file." line and no disabled remove button are left;
 * - the form names stay the datatype's (imagename, imagealttext, the delete_image custom action, MAX_FILE_SIZE).
 *
 * Run: php vendor/bin/phpunit tests/tests/design/ImageEditUploadFirstTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class ImageEditUploadFirstTest extends PHPUnit\Framework\TestCase
{
    /** @return array<string, array{string}> */
    public static function designs()
    {
        return array( 'standard' => array( 'standard' ), 'admin4' => array( 'admin4' ) );
    }

    private static function template( $design )
    {
        $path = dirname( __DIR__, 3 ) . '/design/' . $design . '/templates/content/datatype/edit/ezimage.tpl';
        self::assertFileExists( $path );
        // comments out: they may name what the template no longer does
        return preg_replace( '/\{\*.*?\*\}/s', '', file_get_contents( $path ) );
    }

    /**
     * @dataProvider designs
     */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'designs' )]
    public function testTheUploadComesFirst( $design )
    {
        $source = self::template( $design );
        $file = strpos( $source, '_data_imagename_{$attribute.id}' );
        $this->assertNotFalse( $file, "$design: the file input" );
        $this->assertLessThan( strpos( $source, "'Current image'" ), $file, "$design: the upload before the current image" );
        $this->assertLessThan( strpos( $source, '_delete_image]' ), $file, "$design: the upload before the remove button" );
        $this->assertLessThan( strpos( $source, '_data_imagealttext_{$attribute.id}' ), $file, "$design: the upload before the alternative text" );
    }

    /**
     * @dataProvider designs
     */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'designs' )]
    public function testNothingToRemoveIsNotShown( $design )
    {
        $source = self::template( $design );
        $this->assertStringNotContainsString( 'There is no image file', $source, "$design: no empty-image line" );
        $this->assertStringNotContainsString( 'button-disabled', $source, "$design: no disabled remove button" );
        $this->assertSame( 1, substr_count( $source, '_delete_image]' ), "$design: one remove button" );

        $open = strpos( $source, '{if $attribute_content.original.is_valid}' );
        $this->assertNotFalse( $open, "$design: the current image block" );
        $close = strpos( $source, '{/if}', $open );
        $else = strpos( $source, '{else}', $open );
        $end = ( $else !== false && $else < $close ) ? $else : $close;
        $block = substr( $source, $open, $end - $open );
        foreach ( array( "'Current image'", '<table', '_delete_image]', 'attribute_view_gui' ) as $part )
            $this->assertStringContainsString( $part, $block, "$design: $part only beside a stored image" );
    }

    /**
     * @dataProvider designs
     */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'designs' )]
    public function testTheFormNamesStay( $design )
    {
        $source = self::template( $design );
        foreach ( array( 'name="MAX_FILE_SIZE"', 'name="{$attribute_base}_data_imagename_{$attribute.id}"',
                         'name="{$attribute_base}_data_imagealttext_{$attribute.id}"', 'name="CustomActionButton[{$attribute.id}_delete_image]"' ) as $name )
            $this->assertStringContainsString( $name, $source, "$design: $name" );
    }
}
