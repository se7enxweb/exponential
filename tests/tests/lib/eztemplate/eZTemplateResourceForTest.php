<?php
/**
 * The resource and the name in a template URI (eZTemplate::resourceFor()): the first colon ends the resource, and
 * the drive letter of a Windows path is part of the name. A file named by its full path is rendered; on Windows
 * that path has a drive letter.
 *
 * No kernel bootstrap, no database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group lib
 * @group eztemplate
 */
class eZTemplateResourceForTest extends PHPUnit\Framework\TestCase
{
    public static function uris(): array
    {
        return array(
            'file, relative' => array( 'file:design/x.tpl', 'file', 'design/x.tpl' ),
            'file, absolute' => array( 'file:/site/x.tpl', 'file', '/site/x.tpl' ),
            'file, drive letter' => array( 'file:D:/site/x.tpl', 'file', 'D:/site/x.tpl' ),
            'file, drive letter and backslashes' => array( 'file:D:\\site\\x.tpl', 'file', 'D:\\site\\x.tpl' ),
            'design' => array( 'design:node/view/full.tpl', 'design', 'node/view/full.tpl' ),
            'no resource' => array( 'design/x.tpl', null, 'design/x.tpl' ),
            'no resource, drive letter' => array( 'D:/site/x.tpl', null, 'D:/site/x.tpl' ),
            'no resource, drive letter and backslashes' => array( 'd:\\site\\x.tpl', null, 'd:\\site\\x.tpl' ),
        );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'uris' )]
    public function testTheResourceEndsAtTheFirstColon( $uri, $resource, $name ): void
    {
        $tpl = new eZTemplate();
        $foundResource = null;
        $foundName = null;
        $handler = $tpl->resourceFor( $uri, $foundResource, $foundName );
        $this->assertSame( $resource, $foundResource );
        $this->assertSame( $name, $foundName );
        $this->assertIsObject( $handler );
    }

    public function testAFileNamedByItsFullPathIsRendered(): void
    {
        $dir = dirname( __DIR__, 4 ) . '/var/tmp';
        if ( !is_dir( $dir ) )
            mkdir( $dir, 0777, true );
        $file = realpath( $dir ) . DIRECTORY_SEPARATOR . 'phpunit-eztemplate-fullpath-' . getmypid() . '.tpl';
        file_put_contents( $file, 'found' );
        $compile = $GLOBALS['eZTemplateCompilerSettings'] ?? null;
        $GLOBALS['eZTemplateCompilerSettings']['compile'] = false;
        try
        {
            $tpl = new eZTemplate();
            $this->assertSame( 'found', $tpl->fetch( 'file:' . $file ) );
            $this->assertTrue( $tpl->validateTemplateFile( $file ) );
        }
        finally
        {
            unlink( $file );
            if ( $compile === null )
                unset( $GLOBALS['eZTemplateCompilerSettings'] );
            else
                $GLOBALS['eZTemplateCompilerSettings'] = $compile;
        }
    }
}
