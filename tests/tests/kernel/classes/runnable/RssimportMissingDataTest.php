<?php
/**
 * The RSS import cronjob (cronjobs/rssimport.php, \Exponential\Cronjob\Kernel\Rssimport) meets data that is gone or
 * incomplete: an import whose content class was removed, and a feed item without link and guid.
 *
 *  Removed class   - the import is skipped with a warning naming it, the other import still runs
 *  No identifier   - the item is skipped with the "no unique identifier" message and no PHP warning
 *
 * Live database, nothing kept: everything happens inside a database transaction that is rolled back at the end.
 * The feed comes from a loopback web server, the search engine and the command line output are recording doubles.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/runnable/RssimportMissingDataTest.php
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class RssimportMissingDataTest extends PHPUnit\Framework\TestCase
{
    /** @var string|null */
    private static $unavailable;

    /** @var resource|null */
    private static $server;

    /** @var string|null */
    private static $base;

    /** @var bool */
    private $inTransaction = false;

    /** @var array settings changed by the test: array( file, block, name, had, old value ) */
    private $settings = array();

    /** @var string */
    private $engineKey;

    /** @var array|null array( engine ) or null when there was none */
    private $engineBackup;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$unavailable = ezpLiveInstallation::unavailableReason();
        $probe = stream_socket_server( 'tcp://127.0.0.1:0', $errno, $errstr );
        if ( !$probe )
            return;
        $port = (int)substr( strrchr( stream_socket_get_name( $probe, false ), ':' ), 1 );
        fclose( $probe );
        $command = array( ...expTestBarePhpCommand(), '-S', '127.0.0.1:' . $port, '-t', __DIR__ . '/fixtures/rssimport' );
        self::$server = ezpLoopbackServer::start( $command );
        if ( !is_resource( self::$server ) )
            return;
        for ( $i = 0; $i < 100; $i++ )
        {
            $socket = @fsockopen( '127.0.0.1', $port, $errno, $errstr, 0.1 );
            if ( $socket )
            {
                fclose( $socket );
                self::$base = 'http://127.0.0.1:' . $port;
                return;
            }
            usleep( 50000 );
        }
    }

    public static function tearDownAfterClass(): void
    {
        ezpLoopbackServer::stop( self::$server );
        self::$server = null;
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        if ( self::$unavailable !== null )
            $this->markTestSkipped( self::$unavailable );
        if ( self::$base === null )
            $this->markTestSkipped( 'needs a loopback web server' );
        $admin = eZUser::fetchByName( 'admin' );
        if ( !$admin instanceof eZUser )
            $this->markTestSkipped( 'needs the admin user' );
        if ( !eZContentClass::fetchByIdentifier( 'folder' ) )
            $this->markTestSkipped( 'needs the folder class' );
        eZUser::setCurrentlyLoggedInUser( $admin, $admin->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        $this->engineKey = 'eZSearchPlugin_' . $GLOBALS['eZCurrentAccess']['name'];
        $this->engineBackup = isset( $GLOBALS[$this->engineKey] ) ? array( $GLOBALS[$this->engineKey] ) : null;
    }

    protected function tearDown(): void
    {
        if ( $this->inTransaction )
        {
            eZDB::instance()->rollback();
            $this->inTransaction = false;
        }
        foreach ( array_reverse( $this->settings ) as $s )
        {
            list( $file, $block, $name, $had, $old ) = $s;
            $ini = eZINI::instance( $file );
            if ( $had )
                $ini->setVariable( $block, $name, $old );
            else
                $ini->removeSetting( $block, $name );
        }
        $this->settings = array();
        if ( $this->engineKey !== null )
        {
            if ( $this->engineBackup === null )
                unset( $GLOBALS[$this->engineKey] );
            else
                $GLOBALS[$this->engineKey] = $this->engineBackup[0];
        }
        eZContentObject::clearCache();
        parent::tearDown();
    }

    private function setting( $file, $block, $name, $value )
    {
        $ini = eZINI::instance( $file );
        $had = $ini->hasVariable( $block, $name );
        $this->settings[] = array( $file, $block, $name, $had, $had ? $ini->variable( $block, $name ) : null );
        $ini->setVariable( $block, $name, $value );
    }

    private function begin()
    {
        eZDB::instance()->begin();
        $this->inTransaction = true;
        $this->setting( 'site.ini', 'SearchSettings', 'DelayedIndexing', 'enabled' );
        $engine = new class extends eZSearchEngine {
            public function addObject( $contentObject, $commit = true )
            {
                return true;
            }
            public function needRemoveWithUpdate()
            {
                return false;
            }
            public function commit()
            {
            }
        };
        $GLOBALS[$this->engineKey] = $engine;
    }

    /** @return eZCLI recording output, warnings and errors */
    private function recordingCli()
    {
        return new class extends eZCLI {
            public $warnings = array();
            public $lines = array();
            public function output( $string = false, $addEOL = true )
            {
                $this->lines[] = (string)$string;
            }
            public function warning( $string = false, $addEOL = true )
            {
                $this->warnings[] = (string)$string;
            }
            public function error( $string = false, $addEOL = true )
            {
                $this->lines[] = (string)$string;
            }
        };
    }

    private function createImport( $name, $classID, array $classAttributes )
    {
        $import = eZRSSImport::create();
        $import->setAttribute( 'name', $name );
        $import->setAttribute( 'url', self::$base . '/feed.xml' );
        $import->setAttribute( 'status', eZRSSImport::STATUS_VALID );
        $import->setAttribute( 'destination_node_id', 2 );
        $import->setAttribute( 'class_id', $classID );
        $import->setImportDescription( array( 'rss_version' => '2.0', 'object_attributes' => array(),
                                              'class_attributes' => $classAttributes ) );
        $import->store();
        return $import;
    }

    public function testAnImportWithARemovedClassIsSkipped()
    {
        $this->begin();
        $db = eZDB::instance();
        // no foreign feed is fetched
        $db->query( 'UPDATE ezrss_import SET active = 0' );

        $folder = eZContentClass::fetchByIdentifier( 'folder' );
        $nameAttribute = $folder->fetchAttributeByIdentifier( 'name' );
        $suffix = getmypid();
        $first = $this->createImport( "Removed class $suffix", 2147483000, array() );
        $second = $this->createImport( "Folder class $suffix", (int)$folder->attribute( 'id' ),
            array( (int)$nameAttribute->attribute( 'id' ) => 'item - elements - title' ) );
        $db->query( 'UPDATE ezrss_import SET active = 1 WHERE id IN ( '
            . (int)$first->attribute( 'id' ) . ', ' . (int)$second->attribute( 'id' ) . ' )' );

        $cli = $this->recordingCli();
        $part = \Exponential\Cronjob\Kernel\Rssimport::create( 'cronjobs/rssimport.php' );
        $part->run( array( 'cli' => $cli, 'script' => eZScript::instance(), 'isQuiet' => true ) );

        $warnings = array_values( array_filter( $cli->warnings, static function ( $w ) use ( $suffix ) {
            return strpos( $w, "Removed class $suffix" ) !== false;
        } ) );
        $this->assertCount( 1, $warnings );
        $this->assertStringContainsString( 'does not exist', $warnings[0] );
        $count = function ( $import ) use ( $db ) {
            $rows = $db->arrayQuery( "SELECT COUNT(*) AS c FROM ezcontentobject WHERE remote_id LIKE 'RSSImport_"
                . (int)$import->attribute( 'id' ) . "\\_%'" );
            return (int)$rows[0]['c'];
        };
        $this->assertSame( 0, $count( $first ) );
        $this->assertSame( 1, $count( $second ) );
    }

    public function testAnItemWithoutLinkAndGuidIsSkippedWithoutWarning()
    {
        $this->begin();
        class_exists( '\\Exponential\\Cronjob\\Kernel\\Rssimport' ); // declares importRSSItem()
        $import = $this->createImport( 'No identifier ' . getmypid(), 0, array() );
        $document = new DOMDocument( '1.0', 'utf-8' );
        $document->loadXML( '<rss version="2.0"><channel><title>c</title><item><title>No id</title></item></channel></rss>' );
        $channel = $document->getElementsByTagName( 'channel' )->item( 0 );
        $item = $document->getElementsByTagName( 'item' )->item( 0 );

        $phpWarnings = array();
        set_error_handler( static function ( $no, $message ) use ( &$phpWarnings ) {
            $phpWarnings[] = $message;
            return true;
        } );
        $cli = $this->recordingCli();
        try
        {
            $result = importRSSItem( $item, $import, $cli, $channel );
        }
        finally
        {
            restore_error_handler();
        }

        $this->assertSame( 0, $result );
        $this->assertSame( array(), $phpWarnings );
        $this->assertCount( 1, array_filter( $cli->lines, static function ( $l ) {
            return strpos( $l, 'no unique identifier' ) !== false;
        } ) );
    }
}
