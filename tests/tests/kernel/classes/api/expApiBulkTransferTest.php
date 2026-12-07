<?php
/**
 * The imports and exports of the set bulk without a database (expContentJobContentImport, expContentJobContentExport,
 * expApiBulkOperations): JSON lines and CSV parsed (the export's base columns and formula guards taken off), the plan
 * of an import (creates, updates by remote id, unknown columns, duplicate and foreign remote ids, rows without a field),
 * export lines in both formats, the signed download address (valid, tampered, expired, too far ahead), and the rows of
 * an import answered as their number.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiBulkTransferTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiBulkOperations::$signingKey = null;
    }

    public function testJsonLinesAreParsed()
    {
        $parsed = expContentJobContentImport::parse( "{\"remoteId\":\"a1\",\"fields\":{\"title\":\"One\",\"count\":3}}\n\n{\"title\":\"Two\",\"nodeId\":5}\n[1,2]\nnot json\n{\"fields\":{\"title\":{\"x\":1}}}\n", 'jsonl' );
        $this->assertSame( array( array( 'line' => 1, 'remoteId' => 'a1', 'fields' => array( 'title' => 'One', 'count' => '3' ) ),
                                  array( 'line' => 3, 'remoteId' => '', 'fields' => array( 'title' => 'Two' ) ) ), $parsed['rows'], 'top-level fields, base columns dropped' );
        $this->assertSame( array( 4, 5, 6 ), array_column( $parsed['errors'], 'line' ) );
    }

    public function testCsvIsParsed()
    {
        $csv = "\xEF\xBB\xBFnodeId,remoteId,title,body\r\n5,a1,\"One, with comma\",\"'=SUM(1)\"\r\n6,,Two\r\n7,b2,Three,\"multi\nline\"\r\n";
        $parsed = expContentJobContentImport::parse( $csv, 'csv' );
        $this->assertSame( array( 'title' => 'One, with comma', 'body' => '=SUM(1)' ), $parsed['rows'][0]['fields'], 'the formula guard of the export is taken off' );
        $this->assertSame( 'a1', $parsed['rows'][0]['remoteId'] );
        $this->assertSame( "multi\nline", $parsed['rows'][1]['fields']['body'] );
        $this->assertSame( array( 3 ), array_column( $parsed['errors'], 'line' ), 'a short line' );
        $this->assertSame( 1, expContentJobContentImport::parse( '', 'csv' )['errors'][0]['line'] );
    }

    public function testThePlanOfAnImport()
    {
        $parsed = array( 'rows' => array(
            array( 'line' => 1, 'remoteId' => '', 'fields' => array( 'title' => 'New', 'colour' => 'red' ) ),
            array( 'line' => 2, 'remoteId' => 'known', 'fields' => array( 'title' => 'Updated' ) ),
            array( 'line' => 3, 'remoteId' => 'foreign', 'fields' => array( 'title' => 'Not mine' ) ),
            array( 'line' => 4, 'remoteId' => 'known', 'fields' => array( 'title' => 'Twice' ) ),
            array( 'line' => 5, 'remoteId' => 'new-one', 'fields' => array( 'colour' => 'blue' ) ),
            array( 'line' => 6, 'remoteId' => 'bad id!', 'fields' => array( 'title' => 'x' ) ),
        ), 'errors' => array( array( 'line' => 7, 'message' => 'The line is not a JSON object.' ) ) );
        $existing = function ( $remoteId ) { return $remoteId === 'known' ? true : ( $remoteId === 'foreign' ? false : null ); };
        $plan = expContentJobContentImport::plan( $parsed, array( 'title', 'body' ), $existing, true );
        $this->assertSame( 1, $plan['creates'] );
        $this->assertSame( 1, $plan['updates'] );
        $this->assertSame( array( 'create', 'update' ), array_column( $plan['rows'], 'action' ) );
        $this->assertSame( array( 'title' => 'New' ), $plan['rows'][0]['fields'], 'an unknown column is left out' );
        $this->assertSame( array( 'title' ), $plan['columns'] );
        $this->assertSame( array( 'colour' ), $plan['ignored'] );
        $this->assertSame( array( 3, 4, 5, 6, 7 ), array_column( $plan['errors'], 'line' ) );
        $this->assertSame( 5, $plan['errorCount'] );
        $off = expContentJobContentImport::plan( $parsed, array( 'title' ), $existing, false );
        $this->assertSame( 0, $off['updates'], 'update off: an existing remote id is an error' );
        $this->assertSame( 'import:abc-123:7', expContentJobContentImport::generatedRemoteId( 'abc-123', 7 ) );
    }

    public function testExportLines()
    {
        $record = array( 'nodeId' => 61, 'objectId' => 59, 'remoteId' => 'r', 'parentNodeId' => 60, 'classIdentifier' => 'article', 'name' => 'A "quoted" name',
                         'language' => 'eng-GB', 'urlAlias' => 'a', 'published' => '2026-12-05T00:00:00+00:00', 'modified' => null,
                         'fields' => array( 'title' => 'A', 'formula' => '=1+1' ) );
        $json = json_decode( expContentJobContentExport::line( $record, 'jsonl' ), true );
        $this->assertSame( 'A', $json['fields']['title'] );
        $this->assertSame( '{}', json_encode( json_decode( expContentJobContentExport::line( array( 'fields' => array() ) + $record, 'jsonl' ) )->fields ) );
        $csv = expContentJobContentExport::line( $record, 'csv', array( 'nodeId', 'name', 'title', 'formula', 'missing' ) );
        $this->assertSame( "\"61\",\"A \"\"quoted\"\" name\",\"A\",\"'=1+1\",\"\"\r\n", $csv );
        $parsed = expContentJobContentImport::parse( expContentJobContentExport::csvLine( array( 'remoteId', 'formula' ) ) . expContentJobContentExport::csvLine( array( 'r', '=1+1' ) ), 'csv' );
        $this->assertSame( '=1+1', $parsed['rows'][0]['fields']['formula'], 'an export reads back' );
    }

    public function testTheSignedAddress()
    {
        expApiBulkOperations::$signingKey = str_repeat( 'k', 64 );
        $now = 1800000000;
        $signature = expApiBulkOperations::signature( 'job-abc', $now + 600 );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', $signature );
        $this->assertTrue( expApiBulkOperations::verify( 'job-abc', (string)( $now + 600 ), $signature, $now ) );
        $this->assertFalse( expApiBulkOperations::verify( 'job-abd', (string)( $now + 600 ), $signature, $now ), 'another job' );
        $this->assertFalse( expApiBulkOperations::verify( 'job-abc', (string)( $now + 601 ), $signature, $now ), 'another expiry' );
        $this->assertFalse( expApiBulkOperations::verify( 'job-abc', (string)( $now + 600 ), $signature, $now + 601 ), 'expired' );
        $far = $now + 90000;
        $this->assertFalse( expApiBulkOperations::verify( 'job-abc', (string)$far, expApiBulkOperations::signature( 'job-abc', $far ), $now ), 'more than a day ahead' );
        $this->assertFalse( expApiBulkOperations::verify( 'job-abc', 'x', $signature, $now ) );
        expApiBulkOperations::$signingKey = str_repeat( 'z', 64 );
        $this->assertFalse( expApiBulkOperations::verify( 'job-abc', (string)( $now + 600 ), $signature, $now ), 'another key' );
    }

    public function testTheRowsOfAnImportAreNotAnswered()
    {
        $this->assertSame( array( 'class' => 'article', 'rows' => 3, 'data' => 5 ),
                           expApiBulkOperations::shown( array( 'class' => 'article', 'rows' => array( 1, 2, 3 ), 'data' => 'abcde' ) ) );
    }
}
