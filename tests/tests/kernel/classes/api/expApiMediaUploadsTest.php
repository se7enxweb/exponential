<?php
/**
 * Signed uploads of the set media (expApiMediaUploads): ids, safe names, the signature bound to the upload and its
 * expiry, the checks of the bytes (expired, sent twice, empty, larger than signed), quarantine with graphql.ini
 * UploadCheckList[] (a refused file is removed), the answer without a path, the sweep of expired uploads, and the
 * PUT route only beside the set. Needs no database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiMediaUploadsTestRefuseAll implements expGraphQLUploadCheck
{
    public function check( expGraphQLUpload $upload )
    {
        return 'refused by the test check';
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiMediaUploadsTest extends PHPUnit\Framework\TestCase
{
    protected $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/exp-media-uploads-' . bin2hex( random_bytes( 4 ) );
        expApiMediaUploads::$directory = $this->dir;
        expApiBulkOperations::$signingKey = str_repeat( 'k', 64 );
    }

    protected function tearDown(): void
    {
        foreach ( (array)glob( $this->dir . '/{,.}*', GLOB_BRACE ) as $file )
            if ( is_file( $file ) )
                unlink( $file );
        if ( is_dir( $this->dir ) )
            rmdir( $this->dir );
        expApiMediaUploads::$directory = null;
        expApiBulkOperations::$signingKey = null;
        eZINI::instance( 'graphql.ini' )->setVariable( 'GraphQLSettings', 'UploadCheckList', array() );
    }

    protected function record( array $extra = array() )
    {
        return $extra + array( 'id' => expApiMediaUploads::newId(), 'userId' => 14, 'objectId' => 331, 'version' => 2, 'language' => 'eng-US',
                               'attribute' => 'image', 'name' => 'lamp.jpg', 'type' => 'image/jpeg', 'size' => 10, 'state' => 'signed',
                               'expires' => time() + 600, 'created' => time() );
    }

    public function testIdsAndNames()
    {
        $this->assertTrue( expApiMediaUploads::validId( expApiMediaUploads::newId() ) );
        $this->assertFalse( expApiMediaUploads::validId( '../../etc/passwd' ) );
        $this->assertFalse( expApiMediaUploads::validId( str_repeat( 'g', 32 ) ) );
        $this->assertSame( 'passwd', expApiMediaUploads::safeName( '../../etc/passwd' ) );
        $this->assertSame( 'my_lamp_.jpg', expApiMediaUploads::safeName( 'C:\\Users\\x\\my lamp?.jpg' ) );
        $this->assertSame( 'upload', expApiMediaUploads::safeName( '...' ) );
        $this->assertSame( 100, strlen( expApiMediaUploads::safeName( str_repeat( 'a', 300 ) . '.png' ) ) );
    }

    public function testTheSignatureIsBoundToTheUploadAndItsExpiry()
    {
        $id = expApiMediaUploads::newId();
        $expires = time() + 600;
        $signature = expApiMediaUploads::signature( $id, $expires );
        $this->assertTrue( expApiMediaUploads::verify( $id, (string)$expires, $signature ) );
        $this->assertFalse( expApiMediaUploads::verify( expApiMediaUploads::newId(), (string)$expires, $signature ), 'another upload' );
        $this->assertFalse( expApiMediaUploads::verify( $id, (string)( $expires + 1 ), $signature ), 'another expiry' );
        $this->assertFalse( expApiMediaUploads::verify( $id, (string)( time() - 1 ), expApiMediaUploads::signature( $id, time() - 1 ) ), 'expired' );
        // an export download's signature of the same id does not open an upload
        $this->assertFalse( expApiMediaUploads::verify( $id, (string)$expires, expApiBulkOperations::signature( $id, $expires ) ) );
    }

    public function testTheBytesAreChecked()
    {
        $now = time();
        $this->assertNull( expApiMediaUploads::receiveProblem( $this->record(), 10, $now ) );
        $this->assertSame( 'expired', expApiMediaUploads::receiveProblem( $this->record( array( 'expires' => $now - 1 ) ), 10, $now )[1] );
        $this->assertSame( 'conflict', expApiMediaUploads::receiveProblem( $this->record( array( 'state' => 'received' ) ), 10, $now )[1] );
        $this->assertSame( 'bad_request', expApiMediaUploads::receiveProblem( $this->record(), 0, $now )[1] );
        $this->assertSame( array( 413, 'too_large' ), array_slice( expApiMediaUploads::receiveProblem( $this->record(), 11, $now ), 0, 2 ) );
    }

    public function testQuarantineAndTheAnswer()
    {
        $record = $this->record();
        $this->assertTrue( expApiMediaUploads::store( $record ) );
        $this->assertSame( $record, expApiMediaUploads::fetch( $record['id'] ) );
        $this->assertFileExists( $this->dir . '/.htaccess' );
        $received = expApiMediaUploads::receive( $record, '0123456789' );
        $this->assertSame( 'received', $received['state'] );
        $this->assertSame( hash( 'sha256', '0123456789' ), $received['sha256'] );
        $this->assertFileExists( expApiMediaUploads::filePath( $record['id'] ) );
        $answer = expApiMediaUploads::answer( $received );
        $this->assertSame( array( 'uploadId', 'state', 'contentId', 'version', 'attribute', 'language', 'name', 'type', 'size', 'bytes', 'sha256', 'reason', 'expires' ),
                           array_keys( $answer ) );
        $this->assertStringNotContainsString( $this->dir, json_encode( $answer ), 'never the path' );
        $this->assertSame( 10, $answer['bytes'] );
    }

    public function testACheckOfUploadCheckListRefusesAndTheFileIsRemoved()
    {
        eZINI::instance( 'graphql.ini' )->setVariable( 'GraphQLSettings', 'UploadCheckList', array( 'expApiMediaUploadsTestRefuseAll' ) );
        $record = $this->record();
        expApiMediaUploads::store( $record );
        $refused = expApiMediaUploads::receive( $record, '0123456789' );
        $this->assertSame( 'refused', $refused['state'] );
        $this->assertSame( 'refused by the test check', $refused['reason'] );
        $this->assertFileDoesNotExist( expApiMediaUploads::filePath( $record['id'] ) );
        $this->assertSame( 'refused', expApiMediaUploads::fetch( $record['id'] )['state'] );
    }

    public function testExpiredUploadsAreSwept()
    {
        $old = $this->record( array( 'expires' => time() - 5 ) );
        $new = $this->record();
        expApiMediaUploads::store( $old );
        expApiMediaUploads::store( $new );
        file_put_contents( expApiMediaUploads::filePath( $old['id'] ), 'x' );
        $this->assertSame( 1, expApiMediaUploads::sweep() );
        $this->assertNull( expApiMediaUploads::fetch( $old['id'] ) );
        $this->assertFileDoesNotExist( expApiMediaUploads::filePath( $old['id'] ) );
        $this->assertNotNull( expApiMediaUploads::fetch( $new['id'] ) );
    }

    public function testThePutRouteOnlyBesideTheSet()
    {
        $with = new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiMediaOperations() ) );
        $this->assertArrayHasKey( 'expApiOperation_media_uploads_id_file', expApiOperationRestController::routes( $with ) );
        $without = new expApiOperationCatalogue( array( new expApiCoreOperations() ) );
        $this->assertArrayNotHasKey( 'expApiOperation_media_uploads_id_file', expApiOperationRestController::routes( $without ) );
    }
}
