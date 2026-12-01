<?php
/**
 * File containing the eZFileRenameReplaceTest class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

/**
 * eZFile::rename() over an existing destination: the destination is replaced, never deleted first, and on Windows a
 * rename that another process blocks for a moment (a sharing violation) is tried again.
 *
 * The Windows path runs on every system through eZFileRenameReplaceSeam, which scripts the result of each try. The
 * test with a real reader holding the destination open runs on Windows only.
 */
class eZFileRenameReplaceTest extends ezpTestCase
{
    private $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/ezfile-rename-replace-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir, 0777, true );
        eZFileRenameReplaceSeam::reset();
    }

    public function tearDown(): void
    {
        foreach ( glob( $this->dir . '/*' ) ?: array() as $file )
        {
            @chmod( $file, 0666 );
            @unlink( $file );
        }
        @rmdir( $this->dir );
        eZFileRenameReplaceSeam::reset();
        parent::tearDown();
    }

    private function write( $name, $content )
    {
        $path = "$this->dir/$name";
        file_put_contents( $path, $content );
        return $path;
    }

    /**
     * The real rename on this system replaces an existing destination.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testRenameReplacesAnExistingDestination()
    {
        $src = $this->write( 'new.tmp', 'new content' );
        $dest = $this->write( 'cache.php', 'old content' );

        self::assertTrue( eZFile::rename( $src, $dest ) );
        self::assertFileDoesNotExist( $src );
        self::assertSame( 'new content', file_get_contents( $dest ) );
    }

    /**
     * A rename that fails leaves the existing destination in place. On Windows it used to be deleted before the rename.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testFailedRenameKeepsTheDestination()
    {
        $dest = $this->write( 'cache.php', 'old content' );

        self::assertFalse( @eZFile::rename( "$this->dir/missing.tmp", $dest ) );
        self::assertSame( 'old content', file_get_contents( $dest ) );
    }

    /**
     * The real rename on this system replaces a read-only destination: Windows does not replace one, so it is made
     * writable first.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testRenameReplacesAReadOnlyDestination()
    {
        $src = $this->write( 'new.tmp', 'new content' );
        $dest = $this->write( 'cache.php', 'old content' );
        chmod( $dest, 0444 );

        self::assertTrue( eZFile::rename( $src, $dest ) );
        self::assertSame( 'new content', file_get_contents( $dest ) );
    }

    /**
     * Windows path: a sharing violation is tried again after a pause that doubles, and the destination is never deleted.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testWindowsRetriesASharingViolation()
    {
        $src = $this->write( 'new.tmp', 'new content' );
        $dest = $this->write( 'cache.php', 'old content' );
        eZFileRenameReplaceSeam::$windows = true;
        // two blocked tries (sharing violation, then access denied), then the real rename
        eZFileRenameReplaceSeam::$script = array( 32, 5 );

        self::assertTrue( eZFileRenameReplaceSeam::rename( $src, $dest ) );
        self::assertSame( 'new content', file_get_contents( $dest ) );
        self::assertCount( 3, eZFileRenameReplaceSeam::$tries );
        self::assertSame( array( true, true, true ), eZFileRenameReplaceSeam::$destPresent );
        self::assertSame( array( 10000, 20000 ), eZFileRenameReplaceSeam::$pauses );
    }

    /**
     * Windows path: after RENAME_RETRIES blocked tries it gives up, warns on the last try only, keeps the destination
     * and honours the flags.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testWindowsGivesUpAfterTheRetriesAndKeepsTheDestination()
    {
        $src = $this->write( 'new.tmp', 'new content' );
        $dest = $this->write( 'cache.php', 'old content' );
        eZFileRenameReplaceSeam::$windows = true;
        eZFileRenameReplaceSeam::$script = array_fill( 0, eZFile::RENAME_RETRIES + 1, 32 );

        self::assertFalse( eZFileRenameReplaceSeam::rename( $src, $dest, false, eZFile::CLEAN_ON_FAILURE ) );
        self::assertSame( 'old content', file_get_contents( $dest ) );
        self::assertFileDoesNotExist( $src, 'CLEAN_ON_FAILURE removes the source' );

        $tries = eZFile::RENAME_RETRIES + 1;
        self::assertCount( $tries, eZFileRenameReplaceSeam::$tries );
        // quiet on every try but the last
        self::assertSame( array_merge( array_fill( 0, $tries - 1, true ), array( false ) ), eZFileRenameReplaceSeam::$tries );
        self::assertSame( array( 10000, 20000, 40000, 80000, 160000 ), eZFileRenameReplaceSeam::$pauses );
    }

    /**
     * Windows path: an error that waiting does not cure (here: path not found, 3) is not tried again.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testWindowsDoesNotRetryOtherErrors()
    {
        $src = $this->write( 'new.tmp', 'new content' );
        $dest = $this->write( 'cache.php', 'old content' );
        eZFileRenameReplaceSeam::$windows = true;
        eZFileRenameReplaceSeam::$script = array( 3 );

        self::assertFalse( eZFileRenameReplaceSeam::rename( $src, $dest ) );
        self::assertCount( 1, eZFileRenameReplaceSeam::$tries );
        self::assertSame( array(), eZFileRenameReplaceSeam::$pauses );
        self::assertSame( 'old content', file_get_contents( $dest ) );
        self::assertFileExists( $src );
    }

    /**
     * Windows path: a failure whose warning names no system error is not tried again.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testWindowsDoesNotRetryAFailureWithoutAnErrorCode()
    {
        $src = $this->write( 'new.tmp', 'new content' );
        $dest = $this->write( 'cache.php', 'old content' );
        eZFileRenameReplaceSeam::$windows = true;
        eZFileRenameReplaceSeam::$script = array( null );

        self::assertFalse( eZFileRenameReplaceSeam::rename( $src, $dest ) );
        self::assertCount( 1, eZFileRenameReplaceSeam::$tries );
    }

    /**
     * POSIX path: one rename, no retry, whatever it returns.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testPosixRenamesOnceWithoutTheWindowsPath()
    {
        $src = $this->write( 'new.tmp', 'new content' );
        $dest = $this->write( 'cache.php', 'old content' );
        eZFileRenameReplaceSeam::$windows = false;
        eZFileRenameReplaceSeam::$script = array( 32 );

        self::assertTrue( eZFileRenameReplaceSeam::rename( $src, $dest ) );
        self::assertSame( 'new content', file_get_contents( $dest ) );
        self::assertSame( array(), eZFileRenameReplaceSeam::$tries, 'the Windows try is not used' );
        self::assertSame( array(), eZFileRenameReplaceSeam::$pauses );
    }

    /**
     * The warning of a failed rename on Windows yields its system error code.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testRenameFileReadsTheErrorCodeOfAFailedRename()
    {
        $dest = $this->write( 'cache.php', 'old content' );
        $errorCode = 'unset';

        self::assertFalse( eZFileRenameReplaceSeam::realRenameFile( "$this->dir/missing.tmp", $dest, true, $errorCode ) );
        if ( eZFileRenameReplaceSeam::realIsWindows() )
            self::assertIsInt( $errorCode, 'PHP on Windows names the system error in the warning' );
        else
            self::assertNull( $errorCode, 'the POSIX warning names no Windows error' );
        self::assertSame( 'old content', file_get_contents( $dest ) );
    }

    /**
     * Windows only: a reader holds the destination open while it is replaced. The rename succeeds, at once or after
     * the reader lets go during a pause, and the destination never goes missing.
     */
    #[\PHPUnit\Framework\Attributes\Group('ezfile')]
    #[\PHPUnit\Framework\Attributes\Group('ezfilerename')]
    public function testWindowsReplacesADestinationAReaderHoldsOpen()
    {
        if ( !eZFileRenameReplaceSeam::realIsWindows() )
            self::markTestSkipped( 'Windows only: on POSIX systems an open file never blocks a rename' );

        $src = $this->write( 'new.tmp', 'new content' );
        $dest = $this->write( 'cache.php', 'old content' );
        eZFileRenameReplaceSeam::$windows = true;
        eZFileRenameReplaceSeam::$realTries = true;
        eZFileRenameReplaceSeam::$reader = fopen( $dest, 'rb' );
        self::assertIsResource( eZFileRenameReplaceSeam::$reader );

        self::assertTrue( eZFileRenameReplaceSeam::rename( $src, $dest ) );
        if ( is_resource( eZFileRenameReplaceSeam::$reader ) )
            fclose( eZFileRenameReplaceSeam::$reader );
        self::assertSame( 'new content', file_get_contents( $dest ) );
        self::assertNotContains( false, eZFileRenameReplaceSeam::$destPresent, 'the destination was never missing' );
    }
}

/**
 * eZFile with its rename() seams replaced: the platform is chosen by the test, and each try of the Windows path takes
 * its result from a script (an error code fails the try, null fails it without a code) before the real rename runs.
 */
class eZFileRenameReplaceSeam extends eZFile
{
    /** @var bool|null The platform rename() takes; null: the real one */
    public static $windows = null;
    /** @var array Results of the next tries: an int or null fails the try with that error code */
    public static $script = array();
    /** @var bool Every try is the real rename (the Windows-only test) */
    public static $realTries = false;
    /** @var resource|null A reader holding the destination open, closed at the first pause */
    public static $reader = null;
    /** @var bool[] The $quiet argument of each try */
    public static $tries = array();
    /** @var bool[] Whether the destination existed at each try */
    public static $destPresent = array();
    /** @var int[] The pauses asked for, in microseconds */
    public static $pauses = array();

    public static function reset()
    {
        if ( is_resource( self::$reader ) )
            fclose( self::$reader );
        self::$windows = null;
        self::$script = array();
        self::$realTries = false;
        self::$reader = null;
        self::$tries = array();
        self::$destPresent = array();
        self::$pauses = array();
    }

    protected static function isWindows()
    {
        return self::$windows === null ? parent::isWindows() : self::$windows;
    }

    protected static function renameFile( $srcFile, $destFile, $quiet, &$errorCode )
    {
        self::$tries[] = $quiet;
        self::$destPresent[] = file_exists( $destFile );
        if ( !self::$realTries && self::$script )
        {
            $errorCode = array_shift( self::$script );
            return false;
        }
        return parent::renameFile( $srcFile, $destFile, true, $errorCode );
    }

    protected static function renamePause( $microseconds )
    {
        self::$pauses[] = $microseconds;
        // the reader lets go while rename() waits
        if ( is_resource( self::$reader ) )
        {
            fclose( self::$reader );
            self::$reader = null;
        }
    }

    public static function realIsWindows()
    {
        return parent::isWindows();
    }

    public static function realRenameFile( $srcFile, $destFile, $quiet, &$errorCode )
    {
        return parent::renameFile( $srcFile, $destFile, $quiet, $errorCode );
    }
}
?>
