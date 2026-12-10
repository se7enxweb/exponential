<?php
/**
 * The codepage cache file eZCodePage writes into var/<dir>/codepages gives back what the table gave:
 *   - every single byte table in share/codepages: a first eZCodePage writes the cache, a second one reads it, and
 *     convertString() of each byte 0x00-0xFF is the same for both
 *   - windows-1252 with an apostrophe, a backslash and a zero in the text, after the cache is written
 *   - a cache file with an older code date is not used: the table is read again and the file replaced by one
 *     carrying the current date
 *
 * The cache directory is a temporary one under var/tmp, set as the codepage permission setting directly.
 * Codepage objects shared through $GLOBALS, eZSiteBasics and the permission setting are restored in tearDown().
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezi18n
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezi18n')]
class eZCodePageCacheTest extends PHPUnit\Framework\TestCase
{
    private $savedGlobals;
    private $savedPermissions;
    private $savedSiteBasics;
    private $varDir;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        $this->savedGlobals = array();
        foreach ( $GLOBALS as $key => $value )
        {
            if ( strpos( $key, 'eZCodePage' ) === 0 )
                $this->savedGlobals[$key] = $value;
        }
        $this->savedPermissions = array_key_exists( 'EZCODEPAGEPERMISSIONS', $GLOBALS ) ? array( $GLOBALS['EZCODEPAGEPERMISSIONS'] ) : null;
        $this->savedSiteBasics = array_key_exists( 'eZSiteBasics', $GLOBALS ) ? array( $GLOBALS['eZSiteBasics'] ) : null;
        unset( $GLOBALS['eZSiteBasics'] );
        $this->dropInstances();

        $this->varDir = 'var/tmp/codepagecache-' . getmypid() . '-' . uniqid();
        mkdir( $this->varDir . '/codepages', 0777, true );
        $GLOBALS['EZCODEPAGEPERMISSIONS'] = array( 'file_permission' => 0666,
                                                   'dir_permission' => 0777,
                                                   'var_directory' => $this->varDir );
    }

    protected function tearDown(): void
    {
        $this->dropInstances();
        foreach ( $this->savedGlobals as $key => $value )
            $GLOBALS[$key] = $value;
        if ( $this->savedPermissions !== null )
            $GLOBALS['EZCODEPAGEPERMISSIONS'] = $this->savedPermissions[0];
        else
            unset( $GLOBALS['EZCODEPAGEPERMISSIONS'] );
        if ( $this->savedSiteBasics !== null )
            $GLOBALS['eZSiteBasics'] = $this->savedSiteBasics[0];
        foreach ( glob( $this->varDir . '/codepages/*' ) as $file )
            unlink( $file );
        rmdir( $this->varDir . '/codepages' );
        rmdir( $this->varDir );
    }

    private function dropInstances()
    {
        foreach ( array_keys( $GLOBALS ) as $key )
        {
            if ( strpos( $key, 'eZCodePage' ) === 0 )
                unset( $GLOBALS[$key] );
        }
    }

    public static function tableProvider()
    {
        $rows = array();
        $dir = dirname( __DIR__, 4 ) . '/share/codepages';
        foreach ( scandir( $dir ) as $name )
        {
            if ( $name[0] === '.' || !is_file( $dir . '/' . $name ) )
                continue;
            $cp = new eZCodePage( $name, false );
            if ( $cp->isValid() && $cp->maxCharValue() <= 255 )
                $rows[$name] = array( $name );
        }
        return $rows;
    }

    private function cacheFile( $name )
    {
        return $this->varDir . '/codepages/' . md5( $name ) . '.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('tableProvider')]
    public function testCachedTableConvertsLikeTheTable( $name )
    {
        $fresh = new eZCodePage( $name );
        $this->assertFileExists( $this->cacheFile( $name ), "$name writes its cache" );

        $cached = new eZCodePage( $name );
        $this->assertTrue( $cached->isValid() );
        // bytes the table defines; convertString() of an undefined byte is a deprecation inside the class
        foreach ( array_keys( $fresh->UTF8Map ) as $i )
        {
            $this->assertSame( $fresh->convertString( chr( $i ) ), $cached->convertString( chr( $i ) ),
                               "$name byte $i after the cache is written" );
        }
    }

    public function testApostropheBackslashAndZeroSurviveTheCache()
    {
        $text = "it's C:\\x 0 \0";
        $expected = ( new eZCodePage( 'windows-1252', false ) )->convertString( $text );
        $this->assertSame( $text, $expected );

        new eZCodePage( 'windows-1252' );
        $this->assertFileExists( $this->cacheFile( 'windows-1252' ) );
        $cached = new eZCodePage( 'windows-1252' );
        $this->assertSame( $expected, $cached->convertString( $text ) );
    }

    public function testCacheFileWithAnOlderCodeDateIsReplaced()
    {
        $cacheFile = $this->cacheFile( 'windows-1252' );
        file_put_contents( $cacheFile,
                           "<?php\n\$umap = array();\n\$utf8map = array();\n\$utf8map[39] = \"\\\\'\";\n" .
                           "\$cmap = array();\n\$utf8cmap = array();\n\$eZCodePageCacheCodeDate = 1028204478;\n" .
                           "\$min_char = 0;\n\$max_char = 255;\n" );
        touch( $cacheFile, time() + 60 );

        $cp = new eZCodePage( 'windows-1252' );
        $this->assertTrue( $cp->isValid() );
        $this->assertSame( "it's C:\\x 0 \0", $cp->convertString( "it's C:\\x 0 \0" ) );
        clearstatcache();
        $contents = file_get_contents( $cacheFile );
        $this->assertStringContainsString( '$eZCodePageCacheCodeDate = ' . eZCodePage::CACHE_CODE_DATE, $contents );
        $this->assertStringNotContainsString( '1028204478', $contents );
    }
}
