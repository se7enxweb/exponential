<?php
/**
 * ezcsvexport.php copies the stored file of an image, binary file or media attribute, and writes a column
 * ezcsvimport.php reads back.
 *
 * ezimage's toString() is "path|alternative text", and the export used the whole string as the path of the file to
 * copy, so no image was ever exported. Ezcsvexport::storedFile() splits each datatype's string the same way now.
 *
 *  CSV-01  ezimage: the path without the alternative text; the column is the file name and the text
 *  CSV-02  ezimage without an image: nothing to copy, an empty column
 *  CSV-03  ezbinaryfile and ezmedia: the path, written under the original file name
 *  CSV-04  any other datatype: no stored file
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/classes/commands/ezcsvexportStoredFileTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 6 ) . '/kernel/private/classes/commands/ezcsvexport.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class ezcsvexportStoredFileTest extends PHPUnit\Framework\TestCase
{
    public function testImage()
    {
        $this->assertSame(
            array( 'path' => 'var/site/storage/images/a/b/42-1-eng-GB/photo.jpg', 'name' => 'photo.jpg', 'value' => 'photo.jpg|A red bike' ),
            \Exponential\Command\Kernel\Ezcsvexport::storedFile( 'ezimage', 'var/site/storage/images/a/b/42-1-eng-GB/photo.jpg|A red bike' )
        );
        $this->assertSame(
            array( 'path' => 'var/site/storage/images/photo.jpg', 'name' => 'photo.jpg', 'value' => 'photo.jpg' ),
            \Exponential\Command\Kernel\Ezcsvexport::storedFile( 'ezimage', 'var/site/storage/images/photo.jpg|' )
        );
    }

    public function testImageWithoutAnImage()
    {
        $this->assertSame(
            array( 'path' => '', 'name' => '', 'value' => '' ),
            \Exponential\Command\Kernel\Ezcsvexport::storedFile( 'ezimage', '|Only a text' )
        );
    }

    public function testBinaryFileAndMedia()
    {
        foreach ( array( 'ezbinaryfile', 'ezmedia' ) as $datatype )
        {
            $this->assertSame(
                array( 'path' => 'var/site/storage/original/application/0123abcd.pdf', 'name' => 'Price list.pdf', 'value' => 'Price list.pdf' ),
                \Exponential\Command\Kernel\Ezcsvexport::storedFile( $datatype, 'var/site/storage/original/application/0123abcd.pdf|Price list.pdf' ),
                $datatype
            );
        }
        $this->assertSame( array( 'path' => '', 'name' => '', 'value' => '' ),
                           \Exponential\Command\Kernel\Ezcsvexport::storedFile( 'ezbinaryfile', '' ) );
    }

    public function testOtherDatatypes()
    {
        $this->assertNull( \Exponential\Command\Kernel\Ezcsvexport::storedFile( 'ezstring', 'a|b' ) );
    }
}
