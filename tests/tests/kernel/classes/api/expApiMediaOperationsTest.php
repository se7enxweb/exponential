<?php
/**
 * The set media (doc/eng-us/headless/media.md): valid descriptors, public operations, the alias catalogue from the
 * filters, srcset, the EXIF subset without position, PDF pages.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiMediaOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiMediaOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function check( expApiOperationCatalogue $catalogue, $id, $answer )
    {
        $operation = $catalogue->operation( $id );
        return expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $ids = array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'media.' ) === 0; } ) );
        $this->assertSame( array( 'media.aliases', 'media.focalPoint.set', 'media.image', 'media.metadata', 'media.upload.commit', 'media.upload.sign',
                                  'media.upload.status' ), $ids );
        foreach ( array( 'media.upload.sign', 'media.upload.status', 'media.upload.commit' ) as $id )
        {
            $upload = $catalogue->operation( $id );
            $this->assertSame( array( 'content', 'edit' ), $upload['policy'], $id );
            $this->assertTrue( $upload['internal'], $id );
        }
        $set = $catalogue->operation( 'media.focalPoint.set' );
        $this->assertSame( array( 'content', 'edit' ), $set['policy'] );
        $this->assertTrue( $set['internal'] );
        $this->assertSame( 'mediaFocalPointSet', $set['name'] );
        $this->assertContains( 'expApiMediaOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'media', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'mediaImage', $document['paths']['/media/images/{contentId}/{attribute}']['get']['operationId'] );
    }

    public function testTheAliasCatalogueReadsTheGeometryFilters()
    {
        $aliases = expApiMediaOperations::aliasCatalogue( array(
            'small' => array( 'geometry/scaledownonly=100;160' ),
            'wide' => array( 'geometry/scalewidthdownonly=770', 'sharpen' ),
            'gray' => array( 'colorspace/gray' ),
        ) );
        $this->assertSame( array(
            array( 'name' => 'small', 'maxWidth' => 100, 'maxHeight' => 160, 'filters' => array( 'geometry/scaledownonly=100;160' ) ),
            array( 'name' => 'wide', 'maxWidth' => 770, 'maxHeight' => null, 'filters' => array( 'geometry/scalewidthdownonly=770', 'sharpen' ) ),
            array( 'name' => 'gray', 'maxWidth' => null, 'maxHeight' => null, 'filters' => array( 'colorspace/gray' ) ),
        ), $aliases );
        $answer = array( 'generation' => 'on-demand', 'negotiate' => true, 'formats' => array( 'webp' ), 'aliases' => $aliases );
        $this->assertSame( array(), self::check( self::catalogue(), 'media.aliases', $answer ) );
    }

    public function testSrcsetHasOneAddressPerWidthNarrowestFirst()
    {
        $variations = array(
            array( 'alias' => 'large', 'url' => 'https://x.test/a b,c_large.jpg', 'width' => 600, 'height' => 400, 'mimeType' => 'image/jpeg' ),
            array( 'alias' => 'small', 'url' => 'https://x.test/a_small.jpg', 'width' => 100, 'height' => 66, 'mimeType' => 'image/jpeg' ),
            array( 'alias' => 'same', 'url' => 'https://x.test/a_same.jpg', 'width' => 100, 'height' => 66, 'mimeType' => 'image/jpeg' ),
            array( 'alias' => 'svg', 'url' => 'https://x.test/a.svg', 'width' => null, 'height' => null, 'mimeType' => 'image/svg+xml' ),
        );
        $this->assertSame( 'https://x.test/a_small.jpg 100w, https://x.test/a%20b%2Cc_large.jpg 600w', expApiMediaOperations::srcset( $variations ) );
        $this->assertSame( '', expApiMediaOperations::srcset( array() ) );
        $image = array( 'contentId' => 57, 'attribute' => 'image', 'alternativeText' => '', 'original' => null, 'variations' => $variations,
                        'srcset' => '', 'focalPoint' => array( 'x' => 0.5, 'y' => 0.25 ), 'crop' => null, 'formats' => array() );
        $this->assertSame( array(), self::check( self::catalogue(), 'media.image', $image ) );
        $url = expApiMediaOperations::absoluteUrl( '/var/a.jpg', 'https://x.test' );
        $this->assertStringStartsWith( 'https://x.test/', $url );
        $this->assertStringEndsWith( '/var/a.jpg', $url );
        $this->assertStringNotContainsString( '//var', $url );
        $this->assertSame( 'https://cdn.test/a.jpg', expApiMediaOperations::absoluteUrl( 'https://cdn.test/a.jpg', 'https://x.test' ) );
    }

    public function testExifNeverGivesAPositionOrSerialNumber()
    {
        $exif = expApiMediaOperations::exifSubset( array(
            'Make' => 'Canon', 'Model' => "EOS R5\x00", 'GPSLatitude' => array( '47/1' ), 'GPSLatitudeRef' => 'N',
            'BodySerialNumber' => '0123', 'OwnerName' => 'Someone', 'FNumber' => '28/10', 'UserComment' => 'x',
        ) );
        $this->assertSame( array( array( 'tag' => 'Make', 'value' => 'Canon' ), array( 'tag' => 'Model', 'value' => 'EOS R5' ),
                                  array( 'tag' => 'FNumber', 'value' => '28/10' ) ), $exif );
        $this->assertNotContains( 'GPSLatitudeRef', array_column( $exif, 'tag' ) );
    }

    public function testPdfPagesAreCounted()
    {
        $pdf = "%PDF-1.4\n1 0 obj << /Type /Pages /Count 2 >> endobj\n2 0 obj << /Type /Page >> endobj\n3 0 obj << /Type/Page /Parent 1 0 R >> endobj";
        $this->assertSame( 2, expApiMediaOperations::pdfPageCount( $pdf ) );
        $this->assertNull( expApiMediaOperations::pdfPageCount( 'GIF89a' ) );
        $this->assertNull( expApiMediaOperations::pdfPageCount( "%PDF-1.7\nnothing" ) );
        $metadata = array( 'contentId' => 1, 'attribute' => 'file', 'datatype' => 'ezbinaryfile', 'fileName' => 'a.pdf', 'mimeType' => 'application/pdf',
                           'size' => 1024, 'width' => null, 'height' => null, 'pageCount' => 2, 'exif' => array() );
        $this->assertSame( array(), self::check( self::catalogue(), 'media.metadata', $metadata ) );
    }
}

?>
