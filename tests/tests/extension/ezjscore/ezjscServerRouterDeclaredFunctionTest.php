<?php
/**
 * Which methods ezjscore/call (and the packer) may call: a public static method the configured class declares itself.
 *
 *  DF-01  a public static method declared by the class is a server function
 *  DF-02  a public static method the class inherits (a helper of a base class) is not
 *  DF-03  protected, private and non-static methods, getCacheTime() and unknown names are not
 *  DF-04  getInstance() with the existence check refuses an inherited method as an invalid call
 *  DF-05  an expservices class (expServiceBase) offers the methods of its $services list, and no other
 *  DF-06  every server call the kernel's templates and scripts make is still accepted
 *  DF-07  PublicFunctions[] lets a function of a group with Functions[] through without the policy; the others
 *         of the group are still checked
 *  DF-08  a stream: a signed-in user only, an interval from 1 second to the stream's 29 seconds, rounds capped
 *
 * Run: php vendor/bin/phpunit tests/tests/extension/ezjscore/ezjscServerRouterDeclaredFunctionTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

$ezjscoreRoot = dirname( __DIR__, 4 ) . '/extension/ezjscore';
require_once $ezjscoreRoot . '/classes/ezjscserverrouter.php';
require_once $ezjscoreRoot . '/classes/ezjscserverfunctions.php';
unset( $ezjscoreRoot );

/** A base class with a public static helper, as several server function classes have */
class ezjscDeclaredFunctionTestBase extends ezjscServerFunctions
{
    public static function helper( $args )
    {
        return 'helper';
    }
}

/** The configured class: one server function of its own */
class ezjscDeclaredFunctionTestServer extends ezjscDeclaredFunctionTestBase
{
    public static function own( $args )
    {
        return 'own';
    }

    protected static function hidden( $args )
    {
        return 'hidden';
    }

    private static function secret( $args )
    {
        return 'secret';
    }

    public function instance( $args )
    {
        return 'instance';
    }

    public static function getCacheTime( $functionName )
    {
        return 0;
    }
}

/** A router whose policy check answers from a fixed value */
class ezjscDeclaredFunctionTestRouter extends ezjscServerRouter
{
    /** @var bool */
    public static $access = false;

    public static function hasAccess( $requiredFunctions, $functionName = null )
    {
        return self::$access;
    }
}

/** A user stand-in for canStream() */
class ezjscDeclaredFunctionTestUser extends eZUser
{
    /** @var bool */
    public $registered = false;

    public function __construct( $registered )
    {
        $this->registered = $registered;
    }

    public function isRegistered()
    {
        return $this->registered;
    }
}

class ezjscServerRouterDeclaredFunctionTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    protected $cwd;

    protected function setUp(): void
    {
        $this->cwd = getcwd();
        chdir( dirname( __DIR__, 4 ) );
        $ini = eZINI::instance( 'ezjscore.ini' );
        $ini->setReadOnlySettingsCheck( false );
        $ini->setVariables( eZINI::fetchFromFile( 'extension/ezjscore/settings/ezjscore.ini' )->groups() );
        $ini->setVariable( 'ezjscServer_declaredtest', 'Class', 'ezjscDeclaredFunctionTestServer' );
        ezjscDeclaredFunctionTestRouter::$access = false;
    }

    protected function tearDown(): void
    {
        eZINI::resetInstance( 'ezjscore.ini' );
        chdir( $this->cwd );
    }

    /** DF-01, DF-02, DF-03 */
    public function testOnlyTheClassesOwnPublicStaticMethods()
    {
        $class = 'ezjscDeclaredFunctionTestServer';
        $this->assertTrue( ezjscServerRouter::staticHasFunction( $class, 'own' ) );
        $this->assertTrue( ezjscServerRouter::staticHasFunction( $class, 'OWN' ), 'method names are case-insensitive in PHP' );
        $this->assertFalse( ezjscServerRouter::staticHasFunction( $class, 'helper' ), 'inherited from a base class' );
        $this->assertTrue( ezjscServerRouter::staticHasFunction( 'ezjscDeclaredFunctionTestBase', 'helper' ), 'declared there' );
        foreach ( array( 'hidden', 'secret', 'instance', 'getCacheTime', 'nosuchmethod', '', '__construct' ) as $name )
            $this->assertFalse( ezjscServerRouter::staticHasFunction( $class, $name ), $name );
        $this->assertFalse( ezjscServerRouter::staticHasFunction( 'NoSuchClassAtAll', 'own' ) );
        $this->assertFalse( ezjscServerRouter::staticHasFunction( array(), 'own' ) );
        $this->assertTrue( ezjscServerRouter::staticHasFunction( $class, 'anything', true ), 'template functions are not looked up' );
    }

    /** DF-04 */
    public function testGetInstanceRefusesAnInheritedMethod()
    {
        $router = ezjscDeclaredFunctionTestRouter::getInstance( array( 'declaredtest', 'own' ), true, true, $refusal );
        $this->assertInstanceOf( 'ezjscServerRouter', $router );
        $this->assertNull( $refusal );
        $this->assertTrue( $router->hasFunction() );

        $this->assertNull( ezjscDeclaredFunctionTestRouter::getInstance( array( 'declaredtest', 'helper' ), true, true, $refusal ) );
        $this->assertSame( 'invalid', $refusal );
        $this->assertNull( ezjscDeclaredFunctionTestRouter::getInstance( array( 'declaredtest', 'getCacheTime' ), true, true, $refusal ) );
        $this->assertSame( 'invalid', $refusal );
        // the packer asks hasFunction() after getInstance()
        $packed = ezjscDeclaredFunctionTestRouter::getInstance( array( 'declaredtest', 'helper' ) );
        $this->assertFalse( $packed->hasFunction() );
    }

    /** DF-05 */
    public function testServicesOfExpservicesAreTheirDeclaredList()
    {
        $base = dirname( __DIR__, 4 ) . '/extension/expservices/classes/expservicebase.php';
        if ( !class_exists( 'expServiceBase' ) && is_file( $base ) )
            require_once $base;
        if ( !class_exists( 'expServiceBase' ) )
            $this->markTestSkipped( 'expservices is not installed' );
        if ( !class_exists( 'ezjscDeclaredFunctionTestServices', false ) )
        {
            eval( 'class ezjscDeclaredFunctionTestServices extends expServiceBase {
                public static $services = array( "listed" => array( "summary" => "s", "access" => "public", "write" => false, "args" => array(), "returns" => "r" ) );
                public static function listed( $args ) { return self::ok( 1 ); }
                public static function unlisted( $args ) { return self::ok( 2 ); }
            }' );
        }
        $this->assertTrue( ezjscServerRouter::staticHasFunction( 'ezjscDeclaredFunctionTestServices', 'listed' ) );
        $this->assertFalse( ezjscServerRouter::staticHasFunction( 'ezjscDeclaredFunctionTestServices', 'unlisted' ) );
        $this->assertFalse( ezjscServerRouter::staticHasFunction( 'ezjscDeclaredFunctionTestServices', 'invoke' ) );
        $this->assertFalse( ezjscServerRouter::staticHasFunction( 'ezjscDeclaredFunctionTestServices', 'formToken' ) );
    }

    /**
     * The server calls of the kernel's templates and scripts: "<group>::<function>" in a .tpl or .js file of a design or
     * of a kernel-shipped extension, for the groups the kernel ships.
     *
     * @return array group::function => file
     */
    public static function shippedCalls()
    {
        $root = dirname( __DIR__, 4 );
        $groups = array();
        foreach ( array( 'extension/ezjscore/settings/ezjscore.ini', 'extension/ezoe/settings/ezjscore.ini.append.php' ) as $file )
        {
            // eZINI reads paths relative to the installation (setUp() changed into it)
            $ini = eZINI::fetchFromFile( $file );
            foreach ( $ini->groups() as $name => $settings )
            {
                if ( strpos( $name, 'ezjscServer_' ) !== 0 || ( isset( $settings['TemplateFunction'] ) && $settings['TemplateFunction'] === 'true' ) )
                    continue;
                $groups[substr( $name, 12 )] = isset( $settings['Class'] ) ? $settings['Class'] : substr( $name, 12 );
            }
        }
        $calls = array();
        $iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/design', FilesystemIterator::SKIP_DOTS ) );
        $files = iterator_to_array( $iterator, false );
        foreach ( array( 'ezjscore', 'ezoe', 'expservices', 'expworkflow' ) as $extension )
        {
            if ( is_dir( "$root/extension/$extension/design" ) )
                $files = array_merge( $files, iterator_to_array( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/extension/$extension/design", FilesystemIterator::SKIP_DOTS ) ), false ) );
        }
        $pattern = '/[\'"(]\s*(' . implode( '|', array_map( 'preg_quote', array_keys( $groups ) ) ) . ')::([A-Za-z_][A-Za-z0-9_]*)/';
        foreach ( $files as $file )
        {
            $path = (string)$file;
            if ( !preg_match( '/\.(tpl|js)$/', $path ) || preg_match( '/\.min\.js$/', $path ) )
                continue;
            if ( !preg_match_all( $pattern, (string)file_get_contents( $path ), $m, PREG_SET_ORDER ) )
                continue;
            foreach ( $m as $hit )
                $calls[$hit[1] . '::' . $hit[2]] = array( $groups[$hit[1]], $hit[2], substr( $path, strlen( $root ) + 1 ) );
        }
        ksort( $calls );
        return $calls;
    }

    /**
     * Loads a server function class of a kernel-shipped extension when no autoload array has it (a test run without
     * generated extension autoloads).
     *
     * @param string $class
     * @return bool
     */
    protected static function loadClass( $class )
    {
        $root = dirname( __DIR__, 4 );
        foreach ( array( 'extension/ezjscore/classes', 'extension/ezoe/classes' ) as $dir )
        {
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$dir", FilesystemIterator::SKIP_DOTS ) ) as $file )
            {
                if ( substr( (string)$file, -4 ) === '.php'
                  && preg_match( '/^\s*class\s+' . preg_quote( $class, '/' ) . '\b/mi', (string)file_get_contents( (string)$file ) ) )
                {
                    require_once (string)$file;
                    return class_exists( $class, false );
                }
            }
        }
        return false;
    }

    /** DF-06 */
    public function testEveryShippedCallIsStillAccepted()
    {
        $calls = self::shippedCalls();
        $this->assertGreaterThan( 10, count( $calls ), 'the scan finds the shipped calls' );
        $refused = array();
        foreach ( $calls as $name => list( $class, $function, $file ) )
        {
            if ( !class_exists( $class ) && !self::loadClass( $class ) )
            {
                $refused[] = "$name ($file): no class $class";
                continue;
            }
            if ( !ezjscServerRouter::staticHasFunction( $class, $function ) )
                $refused[] = "$name ($file)";
        }
        $this->assertSame( array(), $refused );
    }

    /** DF-07 */
    public function testPublicFunctionsSkipTheGroupsPolicy()
    {
        $ini = eZINI::instance( 'ezjscore.ini' );
        $ini->setVariable( 'ezjscServer_declaredtest', 'Functions', array( 'ezjscnode' ) );
        $ini->setVariable( 'ezjscServer_declaredtest', 'RequirePolicy', 'enabled' );
        $this->assertNull( ezjscDeclaredFunctionTestRouter::getInstance( array( 'declaredtest', 'own' ), true, true, $refusal ) );
        $this->assertSame( 'policy-required', $refusal );

        $ini->setVariable( 'ezjscServer_declaredtest', 'PublicFunctions', array( 'own' ) );
        $this->assertInstanceOf( 'ezjscServerRouter', ezjscDeclaredFunctionTestRouter::getInstance( array( 'declaredtest', 'own' ), true, true, $refusal ) );
        $this->assertNull( $refusal );
        // the name must match exactly; another function of the group is still checked
        $this->assertNull( ezjscDeclaredFunctionTestRouter::getInstance( array( 'declaredtest', 'Own' ), true, true, $refusal ) );
        $this->assertSame( 'policy-required', $refusal );

        ezjscDeclaredFunctionTestRouter::$access = true;
        $this->assertInstanceOf( 'ezjscServerRouter', ezjscDeclaredFunctionTestRouter::getInstance( array( 'declaredtest', 'own' ) ) );
    }

    /** DF-08 */
    public function testStreamLimits()
    {
        $this->assertSame( 1000, ezjscServerRouter::STREAM_MIN_INTERVAL );
        $this->assertSame( 29, ezjscServerRouter::STREAM_MAX_DURATION );
        foreach ( array( null, '', 'abc', '50', 50, 999, '-5', array() ) as $requested )
            $this->assertSame( 1000, ezjscServerRouter::streamInterval( $requested ), var_export( $requested, true ) );
        $this->assertSame( 1000, ezjscServerRouter::streamInterval( '1000' ) );
        $this->assertSame( 2500, ezjscServerRouter::streamInterval( '2500.7' ) );
        $this->assertSame( 29000, ezjscServerRouter::streamInterval( '99999999999' ) );
        $this->assertSame( 29, ezjscServerRouter::streamRounds( 1000 ) );
        $this->assertSame( 29, ezjscServerRouter::streamRounds( 50 ), 'never more often than once a second' );
        $this->assertSame( 2, ezjscServerRouter::streamRounds( 10000 ) );
        $this->assertSame( 1, ezjscServerRouter::streamRounds( 29000 ) );

        $this->assertFalse( ezjscServerRouter::canStream( new ezjscDeclaredFunctionTestUser( false ) ) );
        $this->assertTrue( ezjscServerRouter::canStream( new ezjscDeclaredFunctionTestUser( true ) ) );
    }

    /** DF-08: the view refuses a stream before it runs a call, and loops a bounded number of rounds */
    public function testTheCallViewGuardsTheStream()
    {
        $code = (string)file_get_contents( dirname( __DIR__, 4 ) . '/extension/ezjscore/classes/runnable/views/ezjscore/call.php' );
        $guard = strpos( $code, "\\ezjscServerRouter::canStream()" );
        $this->assertNotFalse( $guard );
        $this->assertLessThan( strpos( $code, 'echo $streamSeparator' ), $guard );
        $this->assertStringContainsString( 'while( $rounds-- > 0 && time() < $endTime )', $code );
        $this->assertStringNotContainsString( '> 49', $code, 'the old 50 ms minimum is gone' );
    }
}
