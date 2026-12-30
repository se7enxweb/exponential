<?php
/**
 * eZContentLanguage::fetchList() and a read that finds no language. The list is cached in a file without an
 * expiry; a request before the database was ready stored an empty list there, and from then on every page
 * missed the content that is not always available, until somebody cleared the cache.
 *
 *  EL-01 - A failed read and an empty result are not stored
 *  EL-02 - An empty list stored earlier is read again from the database
 *  EL-03 - A list with languages is stored and served from the file
 *
 * @copyright Copyright CJW Network and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class eZContentLanguageEmptyListCacheTestDatabase extends eZNullDB
{
    public $rows;
    public $reads = 0;

    function __construct( $rows ) { $this->rows = $rows; }

    function isConnected() { return true; }

    function arrayQuery( $sql, $params = array(), $server = false )
    {
        $this->reads++;
        // the rows are languages; ezsite_data has no row here
        return $this->rows && strpos( $sql, 'ezsite_data' ) !== false ? array() : $this->rows;
    }
}

class eZContentLanguageEmptyListCacheTest extends PHPUnit\Framework\TestCase
{
    private const GLOBALS_KEYS = array( 'eZContentLanguageList', 'eZContentLanguageMask', 'eZContentLanguagePrioritizedLanguages' );

    private const ENGLISH = array( array( 'id' => 2, 'name' => 'English', 'locale' => 'eng-GB', 'disabled' => 0 ) );

    private $saved = array();
    private $savedFile = false;
    private $previousDB;
    private $path;

    protected function setUp(): void
    {
        $this->path = eZSys::cacheDirectory() . '/ezcontentlanguage_cache.php';
        $this->savedFile = is_file( $this->path ) ? file_get_contents( $this->path ) : false;
        foreach ( self::GLOBALS_KEYS as $key )
            $this->saved[$key] = $GLOBALS[$key] ?? null;
        $this->previousDB = $GLOBALS['eZDBGlobalInstance'] ?? null;
        $this->forget();
        $this->store( false );
    }

    protected function tearDown(): void
    {
        $this->store( $this->savedFile );
        $this->forget();
        foreach ( $this->saved as $key => $value )
        {
            if ( $value !== null )
                $GLOBALS[$key] = $value;
        }
        if ( $this->previousDB !== null )
            eZDB::setInstance( $this->previousDB );
        else
            unset( $GLOBALS['eZDBGlobalInstance'] );
    }

    private function forget()
    {
        foreach ( self::GLOBALS_KEYS as $key )
            unset( $GLOBALS[$key] );
    }

    private function store( $contents )
    {
        if ( $contents !== false )
            eZFile::create( basename( $this->path ), dirname( $this->path ), $contents );
        elseif ( is_file( $this->path ) )
            unlink( $this->path );
        clearstatcache();
    }

    private function database( $rows )
    {
        $db = new eZContentLanguageEmptyListCacheTestDatabase( $rows );
        eZDB::setInstance( $db );
        return $db;
    }

    /** @dataProvider provideReadsWithoutLanguage */
    #[PHPUnit\Framework\Attributes\DataProvider( 'provideReadsWithoutLanguage' )]
    public function testAReadWithoutLanguageIsNotStored( $rows )
    {
        $this->database( $rows );
        self::assertSame( array(), eZContentLanguage::fetchList() );
        clearstatcache();
        self::assertFileDoesNotExist( $this->path );

        // The next request, with the database ready
        $this->forget();
        $this->database( self::ENGLISH );
        self::assertSame( array( 2 ), array_keys( eZContentLanguage::fetchList() ) );
    }

    public static function provideReadsWithoutLanguage()
    {
        return array( 'failed read' => array( false ), 'empty table' => array( array() ) );
    }

    /** @dataProvider provideStoredEmptyLists */
    #[PHPUnit\Framework\Attributes\DataProvider( 'provideStoredEmptyLists' )]
    public function testAStoredEmptyListIsReadAgain( $contents )
    {
        $this->store( $contents );
        $this->database( self::ENGLISH );
        self::assertSame( array( 2 ), array_keys( eZContentLanguage::fetchList() ) );
        self::assertSame( 3, $GLOBALS['eZContentLanguageMask'] );
    }

    public static function provideStoredEmptyLists()
    {
        return array( 'null' => array( 'N;' ), 'empty array' => array( 'a:0:{}' ) );
    }

    public function testAListWithLanguagesIsServedFromTheFile()
    {
        $db = $this->database( self::ENGLISH );
        eZContentLanguage::fetchList();
        $reads = $db->reads;
        $this->forget();
        clearstatcache();
        self::assertSame( array( 2 ), array_keys( eZContentLanguage::fetchList() ) );
        self::assertSame( 2, $reads, 'the languages, and whether extra languages are switched on' );
        self::assertSame( $reads, $db->reads, 'nothing is read when the file is there' );
    }
}
