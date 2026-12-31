<?php
/**
 * The directories an image may be imported from (eZImageType::importDirectories(), used by fromString()): the
 * installation, its var directory, also when that is a link to a place outside the installation, and the temporary
 * directory.
 *
 * No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 * @group datatypes
 */

class eZImageTypeImportDirectoriesTest extends PHPUnit\Framework\TestCase
{
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/imgdirs-' . getmypid();
        mkdir( $this->dir . '/site', 0777, true );
        mkdir( $this->dir . '/state/var/storage/packages', 0777, true );
        mkdir( $this->dir . '/state/other', 0777, true );
        if ( !@symlink( $this->dir . '/state/var', $this->dir . '/site/var' ) )
        {
            $this->markTestSkipped( 'No symbolic links here' );
        }
        file_put_contents( $this->dir . '/state/var/storage/packages/logo.png', 'x' );
        file_put_contents( $this->dir . '/state/other/logo.png', 'x' );
    }

    protected function tearDown(): void
    {
        @unlink( $this->dir . '/site/var' );
        @unlink( $this->dir . '/state/var/storage/packages/logo.png' );
        @unlink( $this->dir . '/state/other/logo.png' );
        foreach ( array( 'state/var/storage/packages', 'state/var/storage', 'state/var', 'state/other', 'state', 'site', '' ) as $name )
        {
            @rmdir( rtrim( $this->dir . '/' . $name, '/' ) );
        }
    }

    public function testAPackageInALinkedVarDirectoryIsInside()
    {
        $this->assertTrue( $this->isInside( $this->dir . '/site/var/storage/packages/logo.png' ) );
    }

    public function testAFolderNextToTheLinkedVarDirectoryIsOutside()
    {
        $this->assertFalse( $this->isInside( $this->dir . '/state/other/logo.png' ) );
        $this->assertFalse( $this->isInside( $this->dir . '/site/var/../other/logo.png' ) );
    }

    public function testTheTemporaryDirectoryStaysInTheList()
    {
        $this->assertContains( sys_get_temp_dir(), eZImageType::importDirectories( '/site', 'var/site' ) );
    }

    /** As isImportablePath() compares; without the temporary directory, in which the files of this test lie */
    private function isInside( $file )
    {
        $dirs = eZImageType::importDirectories( $this->dir . '/site', $this->dir . '/site/var/site' );
        foreach ( array_diff( $dirs, array( sys_get_temp_dir() ) ) as $dir )
        {
            $dir = realpath( $dir );
            if ( $dir && eZDir::isInside( realpath( $file ), $dir ) )
            {
                return true;
            }
        }
        return false;
    }
}
