<?php
/**
 * The set export (expApiExportOperations, doc/eng-us/headless/pdf-export.md) without a database: the set is valid,
 * internal, needs content/pdf and is off by default; the job type pdfexport is registered and has a file to download
 * like the exports of the set bulk; the input becomes the parameters of the job type; the file route exists only with
 * the download operation.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiExportOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiExportOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    public function testTheSetIsValidInternalAndOff()
    {
        $this->assertNotContains( 'export', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiExportOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertTrue( ( new expApiExportOperations() )->isAvailable(), 'the job type pdfexport is registered' );
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'export.pdf', 'export.pdfDownload', 'export.pdfJob' ), array_keys( $catalogue->operations() ) );
        foreach ( $catalogue->operations() as $operation )
        {
            $this->assertSame( array( 'content', 'pdf' ), $operation['policy'], $operation['id'] );
            $this->assertTrue( $operation['internal'], $operation['id'] );
        }
        $this->assertSame( 'edit', $catalogue->operation( 'export.pdf' )['scope'] );
        $this->assertSame( array( 'POST', '/export/pdf' ), array( $catalogue->operation( 'export.pdf' )['method'], $catalogue->operation( 'export.pdf' )['path'] ) );
    }

    public function testTheInputBecomesTheJobParameters()
    {
        $this->assertSame( array( 'node_id' => 42, 'tree' => true, 'classes' => array( 'article' ), 'title' => 'Report' ),
                           expApiExportOperations::params( array( 'nodeId' => 42, 'tree' => true, 'classes' => array( 'article' ), 'title' => 'Report', 'dryRun' => true ) ) );
        $this->assertSame( array( 'node_id' => 7, 'tree' => false, 'classes' => array(), 'title' => '' ), expApiExportOperations::params( array( 'nodeId' => 7 ) ) );
        $errors = expJsonSchemaValidator::validate( array( 'nodeId' => 1 ), self::catalogue()->operation( 'export.pdf' )['input'] );
        $this->assertNotSame( array(), $errors, 'the root node 1 is not a page' );
    }

    public function testThePdfIsAFileLikeAnExport()
    {
        $this->assertSame( 'expContentJobPdfExport', expApiBulkOperations::FILE_TYPES['pdfexport'] );
        $this->assertSame( 'expContentJobContentExport', expApiBulkOperations::FILE_TYPES['contentexport'] );
        foreach ( expApiBulkOperations::FILE_TYPES as $type => $class )
        {
            $this->assertArrayHasKey( $type, expContentJob::types(), $type );
            $this->assertNotEmpty( $class::FORMATS, $class );
        }
        $this->assertSame( array( 'pdf' => 'application/pdf' ), expContentJobPdfExport::FORMATS );
        $this->assertStringEndsWith( '/abcdef-123.pdf', expContentJobPdfExport::file( 'abcdef-123' ) );
        $handler = new expContentJobPdfExport();
        $this->assertSame( array(), $handler->locks( array( 'node_id' => 2 ) ), 'reads only' );
        $this->assertSame( 'PDF of node 2 and its children', $handler->describe( array( 'node_id' => 2, 'tree' => true ) ) );
        $this->assertSame( 4, $handler->countNodes( array( 'total' => 4 ) ) );
    }

    public function testTheFileRouteComesWithTheDownload()
    {
        $this->assertArrayHasKey( 'expApiOperation_export_pdf_id_file', expApiOperationRestController::routes( self::catalogue() ) );
        $this->assertArrayNotHasKey( 'expApiOperation_export_pdf_id_file', expApiOperationRestController::routes( new expApiOperationCatalogue( array() ) ) );
    }
}

?>
