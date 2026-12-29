<?php
/**
 * eZUser::retrieveUserCacheFromFile() returns what the user cache file holds now, not the copy OPcache has compiled
 * from an earlier file of the same name, whatever opcache.revalidate_freq and opcache.validate_timestamps say.
 *
 * Runs in a PHP process of its own with OPcache on; no database, and only files below the system temp directory.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

use PHPUnit\Framework\Attributes\DataProvider;

class expUserCacheFileOpcacheTest extends PHPUnit\Framework\TestCase
{
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/user-cache-opcache-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir );
        file_put_contents( $this->dir . '/read.php', <<<'PHP'
<?php
chdir( $argv[1] );
require 'autoload.php';
$file = $argv[2] . '/user-data-10.cache.php';
// the rights were cleared seven times, whatever ran before; not stored
$expiry = eZExpiryHandler::instance();
$expiry->setTimestamp( 'user-info-cache-sequence', 7 );
$expiry->IsModified = false;
// written as another process does it: OPcache of this one is not told
$write = static function ( $mark, $role, $sequence = 7 ) use ( $file )
{
    $data = array( 'sequence' => $sequence, 'info' => array( 10 => array( 'contentobject_id' => 10 ) ), 'groups' => array(), 'roles' => array( $role ),
                   'role_limitations' => array(), 'access_array' => array(), 'personal_limitations' => array(),
                   'discount_rules' => array() );
    file_put_contents( $file . '.new', "<?php\n\treturn " . var_export( $mark === null ? $data : array( 'mark' => $mark ) + $data, true ) . ";\n?>\n" );
    touch( $file . '.new', time() - 100 + $role );
    rename( $file . '.new', $file );
};
$read = static function () use ( $file )
{
    $cache = eZUser::retrieveUserCacheFromFile( $file, filemtime( $file ), 10 );
    return is_array( $cache ) ? $cache['roles'][0] : 'generate';
};
$result = array();
$write( 'aa01', 1 );
$result['first'] = $read();
$write( 'aa02', 2 );
$result['plain include'] = ( include $file )['roles'][0];
$result['rewritten'] = $read();
$result['again'] = $read();
// as a file cluster does: another copy is fetched, and written into the same local file
$write( 'aa05', 5 );
$copy = file_get_contents( $file );
$write( 'aa02', 2 );
$read();
file_put_contents( $file, $copy );
touch( $file, time() - 50 );
$result['fetched again'] = $read();
$write( null, 3 );
$result['without a mark'] = $read();
$write( 'aa04', 4 );
$result['with a mark again'] = $read();
$write( 'aa06', 6, 6 );
$result['made before the last clearing'] = $read();
$write( 'aa07', 7 );
$result['made after it'] = $read();
echo 'RESULT ', json_encode( $result );
PHP
        );
    }

    protected function tearDown(): void
    {
        foreach ( glob( $this->dir . '/*' ) as $file )
            unlink( $file );
        rmdir( $this->dir );
    }

    public static function opcacheSettings()
    {
        return array(
            'checked every ten minutes' => array( 1, 600, '' ),
            'never checked' => array( 0, 2, '' ),
            'never checked, and OPcache may not be told' => array( 0, 2, '/another/folder' ),
        );
    }

    #[DataProvider( 'opcacheSettings' )]
    public function testReadsTheCurrentFile( $validateTimestamps, $revalidateFreq, $restrictApi )
    {
        if ( !function_exists( 'opcache_get_status' ) )
            $this->markTestSkipped( 'OPcache is not loaded' );
        $command = array( PHP_BINARY, '-d', 'opcache.enable=1', '-d', 'opcache.enable_cli=1', '-d', 'opcache.file_update_protection=0',
                          '-d', 'opcache.validate_timestamps=' . $validateTimestamps, '-d', 'opcache.revalidate_freq=' . $revalidateFreq,
                          '-d', 'opcache.restrict_api=' . $restrictApi,
                          $this->dir . '/read.php', dirname( __DIR__, 5 ), $this->dir );
        exec( implode( ' ', array_map( 'escapeshellarg', $command ) ) . ' 2>&1', $output );
        $output = implode( "\n", $output );
        $this->assertSame( 1, preg_match( '/RESULT (\{.*\})/', $output, $matches ), $output );
        $this->assertSame( array(
            'first' => 1,
            'plain include' => 1, // the old copy: what the test is about
            'rewritten' => 2,
            'again' => 2,
            'fetched again' => 5,
            'without a mark' => 'generate',
            'with a mark again' => 4,
            'made before the last clearing' => 'generate',
            'made after it' => 7,
        ), json_decode( $matches[1], true ), $output );
    }
}
