<?php
// php languages_measure.php <bootstrap> <kernel directory> [objects] [languages]: speed and query plans of the language
// filters with many objects, and one object with very many translations. EXP_LANGUAGE_TEST_DSN names the test database.
require $argv[1];
register_shutdown_function( function () { print_r( error_get_last() ); } );
$show = function ( $e ) { echo get_class( $e ), ': ', substr( $e->getMessage(), 0, 1500 ), "\n", $e->getTraceAsString(), "\n"; exit( 1 ); };
chdir( $argv[2] );
$objects = (int)( $argv[3] ?? 50000 );
$many = (int)( $argv[4] ?? 500 );
require_once 'tests/tests/kernel/classes/contentmodel/fixtures/language_test_database.php';
ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'CacheDir', 'tmp/language-measure-' . getmypid() );
eZExpiryHandler::resetForCurrentCacheDirectory();
class measureDB extends expLanguageTestDriver
{
    public $log = array();
    public $count = 0;
    function query( $sql, $server = false ) { $this->count++; return parent::query( $sql, $server ); }
    function arrayQuery( $sql, $params = array(), $server = false ) { $this->count++; return parent::arrayQuery( $sql, $params, $server ); }
}
$db = expLanguageTestDatabase::create( 'measureDB' );
set_exception_handler( $show );
eZDB::setInstance( $db );
$engine = $db->databaseName();
$db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
$GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
$insert = function ( $table, array $row ) use ( $db ) {
    $values = array();
    foreach ( $row as $value )
        $values[] = is_int( $value ) ? $value : "'" . $db->escapeString( $value ) . "'";
    $db->query( "INSERT INTO $table ( " . implode( ', ', array_keys( $row ) ) . ' ) VALUES ( ' . implode( ', ', $values ) . ' )' );
};
$say = function ( $text ) { fwrite( STDERR, $text . "\n" ); };
$codes = array();
for ( $i = 0; $i < $many; $i++ )
    $codes[] = sprintf( '%s%s%s-XX', chr( 97 + intdiv( $i, 676 ) ), chr( 97 + intdiv( $i, 26 ) % 26 ), chr( 97 + $i % 26 ) );
foreach ( array( 2 => 'eng-US', 4 => 'ger-DE' ) as $id => $code )
    $insert( 'ezcontent_language', array( 'id' => $id, 'locale' => $code, 'name' => $code, 'disabled' => 0 ) );
$insert( 'ezsite_data', array( 'name' => 'exp-extra-languages', 'value' => 'enabled' ) );
$insert( 'ezcontentclass', array( 'id' => 90, 'version' => 0, 'identifier' => 'page', 'contentobject_name' => '<title>', 'initial_language_id' => 2, 'language_mask' => 3,
                                  'serialized_name_list' => serialize( array( 'eng-US' => 'Page', 'always-available' => 'eng-US' ) ) ) );
for ( $a = 0; $a < 5; $a++ )
    $insert( 'ezcontentclass_attribute', array( 'id' => 501 + $a, 'version' => 0, 'contentclass_id' => 90, 'identifier' => $a ? "f$a" : 'title', 'data_type_string' => 'ezstring', 'placement' => $a + 1,
                                                'can_translate' => 1, 'serialized_name_list' => serialize( array( 'eng-US' => "F$a", 'always-available' => 'eng-US' ) ) ) );
eZContentLanguage::expireCache();
$start = microtime( true );
foreach ( $codes as $code )
    if ( !eZContentLanguage::addLanguage( $code, $code, true ) )
        die( "$code: " . eZContentLanguage::addLanguageError() . "\n" );
$say( sprintf( '%s: %d languages added in %.1f s', $engine, $many, microtime( true ) - $start ) );
$ids = array_map( function ( $code ) { return (int)eZContentLanguage::fetchByLocale( $code )->attribute( 'id' ); }, $codes );

// the objects: all in English, every second in German too, every third in one extra language, some in ten
$start = microtime( true );
$db->query( 'CREATE TABLE exp_measure ( n INTEGER NOT NULL )' );
for ( $i = 0; $i < 10; $i++ )
    $db->query( "INSERT INTO exp_measure ( n ) VALUES ( $i )" );
$numbers = "( SELECT a.n + 10 * b.n + 100 * c.n + 1000 * d.n + 10000 * e.n AS n FROM exp_measure a, exp_measure b, exp_measure c, exp_measure d, exp_measure e ) x WHERE x.n < $objects";
$mod = function ( $a, $b ) use ( $engine ) { return $engine === 'oracle' ? "MOD( $a, $b )" : "( $a % $b )"; };
$text = function ( $prefix, $x ) use ( $engine ) { return $engine === 'mysql' ? "CONCAT( '$prefix', $x )" : "'$prefix' || $x"; };
$second = $mod( 'x.n', 2 ) . ' = 0';
$mask = "CASE WHEN $second THEN 6 ELSE 2 END";
$db->query( "INSERT INTO ezcontentobject ( id, contentclass_id, current_version, initial_language_id, language_mask, status, section_id, owner_id, published, modified, remote_id )
             SELECT x.n + 1000, 90, 1, 2, $mask, 1, 1, 14, x.n, x.n, " . $text( 'o', 'x.n' ) . " FROM $numbers" );
$db->query( "INSERT INTO ezcontentobject_tree ( node_id, parent_node_id, contentobject_id, contentobject_version, contentobject_is_published, depth, main_node_id, path_string, priority, sort_field, sort_order, is_hidden, is_invisible, remote_id )
             SELECT x.n + 1000, " . $mod( 'x.n', 100 ) . " + 100, x.n + 1000, 1, 1, 3, x.n + 1000, " . $text( '/1/2/', 'x.n' ) . ", 0, 9, 1, 0, 0, " . $text( 'n', 'x.n' ) . " FROM $numbers" );
$sets = array( array( 'eng-US', 2, '' ), array( 'ger-DE', 4, " AND $second" ), array( $codes[0], 0, ' AND ' . $mod( 'x.n', 3 ) . ' = 0' ) );
for ( $i = 1; $i < min( 10, $many ); $i++ )
    $sets[] = array( $codes[$i], 0, ' AND ' . $mod( 'x.n', 50 ) . ' = 0' );
foreach ( $sets as $number => $set )
{
    list( $code, $bit, $where ) = $set;
    $db->query( "INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, name, language_id )
                 SELECT x.n + 1000, 1, '$code', '$code', " . $text( "$code ", $mod( '( x.n * 7919 )', 100003 ) ) . ", $bit FROM $numbers$where" );
    for ( $a = 0; $a < 5; $a++ )
        $db->query( "INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, data_type_string, data_text, sort_key_string, sort_key_int, language_code, language_id )
                     SELECT ( x.n + 1000 ) * 100 + $number * 5 + $a, 1, x.n + 1000, " . ( 501 + $a ) . ", 'ezstring', 'text', " . $text( "$code ", $mod( '( x.n * 7919 )', 100003 ) ) . ", 0, '$code', $bit FROM $numbers$where" );
    if ( !$bit )
        $db->query( 'INSERT INTO exp_content_translation ( contentobject_id, version, language_id, is_edited ) SELECT x.n + 1000, 1, ' . $ids[array_search( $code, $codes, true )] . ", 0 FROM $numbers$where" );
}
foreach ( array( 'mysql' => 'ANALYZE TABLE ', 'postgresql' => 'ANALYZE ', 'sqlite' => 'ANALYZE ' ) as $name => $sql )
    if ( $engine === $name )
        foreach ( array( 'ezcontentobject', 'ezcontentobject_tree', 'ezcontentobject_name', 'ezcontentobject_attribute', 'exp_content_translation' ) as $table )
            $name === 'mysql' ? $db->arrayQuery( $sql . $table ) : $db->query( $sql . $table );
if ( $engine === 'oracle' )
    $db->query( 'BEGIN DBMS_STATS.GATHER_SCHEMA_STATS( USER ); END;' );
$say( sprintf( '%d objects written in %.1f s', $objects, microtime( true ) - $start ) );

$queries = function () {
    $object = eZContentLanguage::languagesSQLFilter( 'ezcontentobject' );
    $name = eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' );
    $attribute = eZContentLanguage::sqlFilter( 'ezcontentobject_attribute', 'ezcontentobject' );
    $tables = 'ezcontentobject_tree, ezcontentobject, ezcontentobject_name';
    $join = 'ezcontentobject.id = ezcontentobject_tree.contentobject_id AND ezcontentobject.status = 1 AND ezcontentobject_name.contentobject_id = ezcontentobject_tree.contentobject_id
             AND ezcontentobject_name.content_version = ezcontentobject_tree.contentobject_version';
    return array(
        'folder of 500, by name' => array( "SELECT ezcontentobject_tree.node_id, ezcontentobject_name.name FROM $tables WHERE ezcontentobject_tree.parent_node_id = 107 AND $join AND $name AND $object ORDER BY ezcontentobject_name.name", 25 ),
        'folder of 500, count' => array( "SELECT COUNT( DISTINCT ezcontentobject_tree.node_id ) AS number FROM ezcontentobject_tree, ezcontentobject WHERE ezcontentobject_tree.parent_node_id = 107 AND ezcontentobject.id = ezcontentobject_tree.contentobject_id AND $object", 1 ),
        'whole tree, by name' => array( "SELECT ezcontentobject_tree.node_id, ezcontentobject_name.name FROM $tables WHERE $join AND $name AND $object ORDER BY ezcontentobject_name.name", 25 ),
        'whole tree, by field' => array( "SELECT ezcontentobject_tree.node_id FROM ezcontentobject_tree, ezcontentobject, ezcontentobject_attribute WHERE ezcontentobject.id = ezcontentobject_tree.contentobject_id AND ezcontentobject.status = 1
             AND ezcontentobject_attribute.contentobject_id = ezcontentobject.id AND ezcontentobject_attribute.version = ezcontentobject.current_version AND ezcontentobject_attribute.contentclassattribute_id = 501
             AND $attribute AND $object ORDER BY ezcontentobject_attribute.sort_key_string", 25 ),
        'whole tree, count' => array( "SELECT COUNT( DISTINCT ezcontentobject_tree.node_id ) AS number FROM ezcontentobject_tree, ezcontentobject WHERE ezcontentobject.id = ezcontentobject_tree.contentobject_id AND $object", 1 ),
    );
};
$sites = array( '2 with a bit' => array( 'ger-DE', 'eng-US' ), '2 + 1 extra' => array( $codes[0], 'ger-DE', 'eng-US' ), '2 + 5 extra' => array_merge( array_slice( $codes, 0, 5 ), array( 'ger-DE', 'eng-US' ) ),
                "2 + $many extra" => array_merge( $codes, array( 'ger-DE', 'eng-US' ) ) );
foreach ( $sites as $site => $list )
{
    eZContentLanguage::setPrioritizedLanguages( $list );
    foreach ( $queries() as $name => $query )
    {
        $times = array();
        for ( $i = 0; $i < 3; $i++ )
        {
            $start = microtime( true );
            $rows = $db->arrayQuery( $query[0], array( 'offset' => 0, 'limit' => $query[1] ) );
            $times[] = 1000 * ( microtime( true ) - $start );
            if ( $times[$i] > 20000 )
                break;
        }
        $say( sprintf( '%-10s %-16s %-24s %9.1f ms  %7d bytes of SQL  %s', $engine, $site, $name, min( $times ), strlen( $query[0] ), substr( md5( serialize( array_map( 'array_values', $rows ) ) ), 0, 6 ) ) );
        if ( $site !== '2 + 1 extra' )
            continue;
        if ( $engine === 'mysql' || $engine === 'postgresql' || $engine === 'sqlite' )
        {
            $plan = $db->arrayQuery( ( $engine === 'sqlite' ? 'EXPLAIN QUERY PLAN ' : ( $engine === 'mysql' ? 'EXPLAIN ' : 'EXPLAIN ANALYZE ' ) ) . $query[0] . " LIMIT $query[1]" );
            foreach ( $plan as $row )
                $say( '    ' . ( $engine === 'mysql' ? implode( ' | ', array_map( 'strval', $row ) ) : ( $engine === 'sqlite' ? $row['detail'] : substr( implode( '', $row ), 0, 200 ) ) ) );
        }
        else if ( $engine === 'oracle' )
        {
            $db->query( 'EXPLAIN PLAN FOR ' . $query[0] );
            foreach ( $db->arrayQuery( 'SELECT plan_table_output AS line FROM TABLE( DBMS_XPLAN.DISPLAY( NULL, NULL, \'BASIC +ROWS\' ) )' ) as $row )
                $say( '    ' . $row['line'] );
        }
    }
}

// one object with very many translations: opened, translated once more, published
eZContentLanguage::setPrioritizedLanguages( array( 'eng-US', $codes[0] ) );
$object = eZContentClass::fetch( 90 )->instantiateIn( 'eng-US', 14, 1 );
$id = (int)$object->attribute( 'id' );
$publish = function ( $version ) use ( $id ) {
    eZContentOperationCollection::copyTranslations( $id, $version );
    eZContentOperationCollection::setVersionStatus( $id, $version, eZContentObjectVersion::STATUS_PUBLISHED );
    eZContentOperationCollection::updateNontranslatableAttributes( $id, $version );
    eZContentOperationCollection::setObjectStatusPublished( $id, $version );
    eZContentObject::clearCache();
};
$publish( 1 );
// the other translations straight into the published version, as if made over the years
$last = 0;
$db->begin();
$base = $db->arrayQuery( "SELECT id, contentclassattribute_id FROM ezcontentobject_attribute WHERE contentobject_id = $id AND version = 1" );
foreach ( array_slice( $codes, 0, $many - 1 ) as $n => $code )
{
    foreach ( $base as $row )
        $insert( 'ezcontentobject_attribute', array( 'id' => 90000000 + ++$last, 'version' => 1, 'contentobject_id' => $id, 'contentclassattribute_id' => (int)$row['contentclassattribute_id'], 'data_type_string' => 'ezstring',
                                                     'data_text' => "text $n", 'sort_key_string' => '', 'sort_key_int' => 0, 'language_code' => $code, 'language_id' => 0 ) );
    $insert( 'ezcontentobject_name', array( 'contentobject_id' => $id, 'content_version' => 1, 'content_translation' => $code, 'real_translation' => $code, 'name' => "name $n", 'language_id' => 0 ) );
    $insert( 'exp_content_translation', array( 'contentobject_id' => $id, 'version' => 1, 'language_id' => $ids[$n], 'is_edited' => 0 ) );
}
$db->commit();
eZContentObject::clearCache();
$step = function ( $name, $call ) use ( $db, $say, $engine ) {
    $db->count = 0;
    $start = microtime( true );
    $result = $call();
    $say( sprintf( '%-10s %-40s %9.1f ms %6d statements %6.1f MB at most', $engine, $name, 1000 * ( microtime( true ) - $start ), $db->count, memory_get_peak_usage() / 1048576 ) );
    return $result;
};
$step( "open the object with $many languages", function () use ( $id ) { return count( eZContentObject::fetch( $id )->allLanguages() ); } );
$version = $step( 'a draft in the last language', function () use ( $id, $codes, $many ) { return (int)eZContentObject::fetch( $id )->createNewVersionIn( $codes[$many - 1], 'eng-US' )->attribute( 'version' ); } );
$step( 'publish it', function () use ( $publish, $version ) { $publish( $version ); } );
$say( 'rows of the version: ' . $db->arrayQuery( "SELECT COUNT(*) AS number FROM ezcontentobject_attribute WHERE contentobject_id = $id AND version = $version" )[0]['number'] . ' fields, '
      . $db->arrayQuery( "SELECT COUNT(*) AS number FROM exp_content_translation WHERE contentobject_id = $id AND version = $version" )[0]['number'] . ' languages without a bit' );
