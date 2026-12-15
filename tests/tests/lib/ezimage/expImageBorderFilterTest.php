<?php
/**
 * The border filters of image.ini (border, border/color, border/width) with GD and with ImageMagick, without a
 * database: both handlers draw the same border around the image.
 *
 *  BF-01 - GD: border=W;H draws W pixels left and right and H pixels at the top and bottom in the colour of
 *          border/color; the image itself is untouched (before 6.0.15 GD drew a grey frame of one pixel over the
 *          image, as the border's size was never read)
 *  BF-02 - GD: border/width=N is border=N;N; without border/color the colour is ImageMagick's default (#DFDFDF)
 *  BF-03 - GD: a border of no size leaves the image as it is
 *  BF-04 - image.ini: ImageMagick's border/width is -border NxN (-borderwidth is not a convert option, the
 *          conversion failed), and its command line runs
 *  BF-05 - ImageMagick and GD give the same pixels for the same filters (when ImageMagick is installed)
 *  BF-06 - the result size: GD's filterResultSize() and the focal point plan count both border filters
 *
 * Run: php vendor/bin/phpunit tests/tests/lib/ezimage/expImageBorderFilterTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expImageBorderFilterTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !function_exists( 'imagecreatetruecolor' ) )
            $this->markTestSkipped( 'GD is needed' );
        $this->dir = dirname( __DIR__, 4 ) . '/var/tmp/exp_image_border_' . getmypid() . '_' . mt_rand();
        mkdir( $this->dir, 0700, true );
    }

    protected function tearDown(): void
    {
        foreach ( (array)glob( $this->dir . '/*' ) as $file )
            @unlink( $file );
        if ( is_dir( $this->dir ) )
            rmdir( $this->dir );
        parent::tearDown();
    }

    private static function filter( $name, array $data = array() )
    {
        return array( 'name' => $name, 'data' => $data, 'is_mime_type_filter' => false );
    }

    /** A 20x10 PNG, blue */
    private function sample()
    {
        $image = imagecreatetruecolor( 20, 10 );
        imagefilledrectangle( $image, 0, 0, 19, 9, imagecolorallocate( $image, 0, 0, 255 ) );
        $path = $this->dir . '/sample.png';
        imagepng( $image, $path );
        return $path;
    }

    private static function mime( $path )
    {
        return array( 'name' => 'image/png', 'url' => $path, 'dirpath' => dirname( $path ), 'filename' => basename( $path ),
                      'suffix' => 'png', 'suffixes' => array( 'png' ) );
    }

    /**
     * Converts the sample with $handler and $filters to $name, returns the path or false.
     */
    private function convert( eZImageHandler $handler, array $filters, $name )
    {
        $destination = self::mime( $this->dir . '/' . $name );
        $done = $handler->convert( eZImageManager::factory(), self::mime( $this->sample() ), $destination, $filters );
        return $done && is_file( $this->dir . '/' . $name ) ? $this->dir . '/' . $name : false;
    }

    private static function gd()
    {
        return eZImageGDHandler::createFromINI( 'GD' );
    }

    private static function pixel( $path, $x, $y )
    {
        $image = imagecreatefrompng( $path );
        $rgb = imagecolorat( $image, $x, $y );
        // ImageMagick writes a palette PNG for few colours: the value is an index then
        if ( !imageistruecolor( $image ) )
        {
            $c = imagecolorsforindex( $image, $rgb );
            return array( $c['red'], $c['green'], $c['blue'] );
        }
        return array( ( $rgb >> 16 ) & 0xff, ( $rgb >> 8 ) & 0xff, $rgb & 0xff );
    }

    /** The colours along the middle row and the middle column, and the size */
    private static function profile( $path )
    {
        $size = getimagesize( $path );
        $row = array();
        for ( $x = 0; $x < $size[0]; $x++ )
            $row[] = implode( ',', self::pixel( $path, $x, (int)( $size[1] / 2 ) ) );
        $column = array();
        for ( $y = 0; $y < $size[1]; $y++ )
            $column[] = implode( ',', self::pixel( $path, (int)( $size[0] / 2 ), $y ) );
        return array( 'size' => array( $size[0], $size[1] ), 'row' => $row, 'column' => $column );
    }

    /** BF-01 */
    public function testGDDrawsTheBorderInItsColourAroundTheImage()
    {
        $path = $this->convert( self::gd(), array( self::filter( 'border/color', array( 255, 0, 0 ) ), self::filter( 'border', array( 4, 2 ) ) ), 'gd.png' );
        $this->assertNotFalse( $path );
        $this->assertSame( array( 28, 14 ), array_slice( getimagesize( $path ), 0, 2 ) );
        foreach ( array( array( 0, 0 ), array( 3, 7 ), array( 27, 13 ), array( 24, 7 ), array( 14, 1 ), array( 14, 12 ) ) as $p )
            $this->assertSame( array( 255, 0, 0 ), self::pixel( $path, $p[0], $p[1] ), 'border at ' . implode( ',', $p ) );
        foreach ( array( array( 4, 2 ), array( 23, 11 ), array( 14, 7 ), array( 4, 7 ), array( 23, 2 ) ) as $p )
            $this->assertSame( array( 0, 0, 255 ), self::pixel( $path, $p[0], $p[1] ), 'image at ' . implode( ',', $p ) );
    }

    /** BF-02 */
    public function testGDBorderWidthAndTheDefaultColour()
    {
        $path = $this->convert( self::gd(), array( self::filter( 'border/width', array( 3 ) ) ), 'gdwidth.png' );
        $this->assertNotFalse( $path );
        $this->assertSame( array( 26, 16 ), array_slice( getimagesize( $path ), 0, 2 ) );
        $this->assertSame( array( 223, 223, 223 ), self::pixel( $path, 0, 0 ) );
        $this->assertSame( array( 223, 223, 223 ), self::pixel( $path, 2, 8 ) );
        $this->assertSame( array( 0, 0, 255 ), self::pixel( $path, 3, 3 ) );

        // border/color after the border does not colour it (as -bordercolor after -border)
        $path = $this->convert( self::gd(), array( self::filter( 'border', array( 1, 1 ) ), self::filter( 'border/color', array( 0, 255, 0 ) ) ), 'gdorder.png' );
        $this->assertSame( array( 223, 223, 223 ), self::pixel( $path, 0, 0 ) );
    }

    /** BF-03 */
    public function testGDBorderOfNoSizeKeepsTheImage()
    {
        $path = $this->convert( self::gd(), array( self::filter( 'border/color', array( 255, 0, 0 ) ), self::filter( 'border', array( 0, 0 ) ) ), 'gdzero.png' );
        $this->assertNotFalse( $path );
        $this->assertSame( array( 20, 10 ), array_slice( getimagesize( $path ), 0, 2 ) );
        $this->assertSame( array( 0, 0, 255 ), self::pixel( $path, 0, 0 ) );
        $this->assertSame( array( 0, 0, 255 ), self::pixel( $path, 19, 9 ) );
    }

    /** BF-04 */
    public function testImageMagickFilterTexts()
    {
        $filters = eZINI::instance( 'image.ini' )->variable( 'ImageMagick', 'Filters' );
        $this->assertContains( 'border=-border %1x%2', $filters );
        $this->assertContains( 'border/color=-bordercolor rgb(%1,%2,%3)', $filters );
        $this->assertContains( 'border/width=-border %1x%1', $filters );
        foreach ( $filters as $filter )
            $this->assertStringNotContainsString( '-borderwidth', $filter, 'not an option of convert' );

        $handler = eZImageShellHandler::createFromINI( 'ImageMagick' );
        // each part quoted as the platform's shell quotes it (escapeshellarg(): '...' on POSIX, "..." on Windows)
        $this->assertSame( escapeshellarg( '-border' ) . ' ' . escapeshellarg( '3x3' ), $handler->textForFilter( self::filter( 'border/width', array( 3 ) ) ) );
        // the parentheses are quoted: unquoted, the shell stops at them
        $this->assertSame( escapeshellarg( '-bordercolor' ) . ' ' . escapeshellarg( 'rgb(1,2,3)' ), $handler->textForFilter( self::filter( 'border/color', array( 1, 2, 3 ) ) ) );
    }

    /** BF-05 */
    public function testImageMagickAndGDGiveTheSameResult()
    {
        $executable = eZINI::instance( 'image.ini' )->variable( 'ImageMagick', 'Executable' );
        exec( escapeshellcmd( $executable ) . ' -version 2>&1', $output, $code );
        if ( $code !== 0 )
            $this->markTestSkipped( 'ImageMagick is not installed' );
        $im = eZImageShellHandler::createFromINI( 'ImageMagick' );
        $cases = array(
            'color and border' => array( self::filter( 'border/color', array( 255, 0, 0 ) ), self::filter( 'border', array( 4, 2 ) ) ),
            'color and width' => array( self::filter( 'border/color', array( 0, 128, 0 ) ), self::filter( 'border/width', array( 3 ) ) ),
            'default colour' => array( self::filter( 'border', array( 2, 5 ) ) ),
            'border, width, color' => array( self::filter( 'border', array( 1, 1 ) ), self::filter( 'border/width', array( 2 ) ), self::filter( 'border/color', array( 9, 9, 9 ) ) ),
        );
        $n = 0;
        foreach ( $cases as $label => $filters )
        {
            $n++;
            $gd = $this->convert( self::gd(), $filters, "gd$n.png" );
            $magick = $this->convert( $im, $filters, "im$n.png" );
            $this->assertNotFalse( $gd, "$label: GD" );
            $this->assertNotFalse( $magick, "$label: ImageMagick" );
            $this->assertSame( self::profile( $gd ), self::profile( $magick ), $label );
        }
    }

    /** BF-06 */
    public function testTheResultSizeCountsTheBorder()
    {
        $gd = self::gd();
        $this->assertSame( array( 408, 204 ), $gd->filterResultSize( self::filter( 'border', array( 4, 2 ) ), 400, 200 ) );
        $this->assertSame( array( 406, 206 ), $gd->filterResultSize( self::filter( 'border/width', array( 3 ) ), 400, 200 ) );
        $this->assertSame( array( 400, 200 ), $gd->filterResultSize( self::filter( 'border/color', array( 1, 2, 3 ) ), 400, 200 ) );

        $plan = expImageFocalPoint::plan( array( self::filter( 'border/width', array( 3 ) ) ), 400, 200, array( 'x' => 0.5, 'y' => 0.5 ) );
        $this->assertSame( array( 406, 206 ), array( $plan['width'], $plan['height'] ) );
        $plan = expImageFocalPoint::plan( array( self::filter( 'border/width', array( 3 ) ), self::filter( 'geometry/crop', array( 100, 100, 0, 0 ) ) ),
                                          400, 200, array( 'x' => 0.5, 'y' => 0.5 ) );
        // the focal point moved with the border: 203,103 is the middle of the bordered image
        $this->assertSame( array( 100, 100, 153, 53 ), $plan['filters'][1]['data'] );
    }
}

?>
