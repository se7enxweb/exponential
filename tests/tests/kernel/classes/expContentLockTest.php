<?php
/**
 * Content edit locks (expContentLock, doc/eng-us/features/6.0/content-edit-locks.md). Needs no database: a small
 * in-memory table answers the statements the class sends.
 *
 *  CL-01 the table is in the kernel schema, every engine's schema, the update SQL and an upgrade step
 *  CL-02 decide() and warning(): free, mine, locked; broken and expired notes of the holder
 *  CL-03 acquire(): one holder per object and language; a second user is answered locked with the holder
 *  CL-04 acquire() and extend() extend one's own lock, extend() takes none; release() removes only one's own
 *  CL-05 forceRelease() breaks the lock, the holder is told at the next acquire, another user may take it
 *  CL-06 removeExpired() removes ended locks and broken notes, keeps the others; a missing table answers null
 *  CL-07 off by default: no lock operation listed, the settings, the policy function, the edit view and the cronjob
 *  CL-08 the lock operations of the set editorial when locks are on
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expContentLockTest extends PHPUnit\Framework\TestCase
{
    const NOW = 1800000000;

    private static function root()
    {
        return dirname( __DIR__, 4 );
    }

    /**
     * An in-memory ezcontentobject_lock answering the statements of expContentLock.
     *
     * @param array|null $rows null: the table is not there
     * @return eZDBInterface
     */
    private static function memoryDb( $rows = array() )
    {
        return new class( $rows ) extends eZDBInterface
        {
            public $rows;
            public $statements = array();
            public function __construct( $rows ) { $this->rows = $rows; }
            function escapeString( $str ) { return str_replace( "'", "''", (string)$str ); }
            function errorMessage() { return ''; }
            private function matches( $row, $where )
            {
                foreach ( preg_split( '/ AND /', $where ) as $condition )
                {
                    if ( !preg_match( "/^(\w+) (=|<) '?([^']*)'?$/", trim( $condition ), $m ) )
                        throw new RuntimeException( 'unexpected condition ' . $condition );
                    if ( $m[2] === '=' && (string)$row[$m[1]] !== $m[3] )
                        return false;
                    if ( $m[2] === '<' && !( (int)$row[$m[1]] < (int)$m[3] ) )
                        return false;
                }
                return true;
            }
            function arrayQuery( $sql, $params = array(), $server = false )
            {
                $this->statements[] = $sql;
                if ( $this->rows === null )
                    return false;
                if ( preg_match( '/^SELECT contentobject_id, language_code, user_id, acquired, expires, broken_by FROM ezcontentobject_lock WHERE (.+)$/', $sql, $m ) )
                    return array_values( array_filter( $this->rows, function ( $row ) use ( $m ) { return $this->matches( $row, $m[1] ); } ) );
                if ( preg_match( '/^SELECT COUNT\(\*\) AS n FROM ezcontentobject_lock WHERE (.+)$/', $sql, $m ) )
                    return array( array( 'n' => count( array_filter( $this->rows, function ( $row ) use ( $m ) { return $this->matches( $row, $m[1] ); } ) ) ) );
                return false;
            }
            function query( $sql, $server = false )
            {
                $this->statements[] = $sql;
                if ( $this->rows === null )
                    return false;
                if ( preg_match( '/^DELETE FROM ezcontentobject_lock WHERE (.+)$/', $sql, $m ) )
                {
                    $this->rows = array_values( array_filter( $this->rows, function ( $row ) use ( $m ) { return !$this->matches( $row, $m[1] ); } ) );
                    return true;
                }
                if ( preg_match( '/^UPDATE ezcontentobject_lock SET (.+?) WHERE (.+)$/', $sql, $m ) )
                {
                    foreach ( $this->rows as &$row )
                        if ( $this->matches( $row, $m[2] ) )
                            foreach ( explode( ', ', $m[1] ) as $set )
                            {
                                list( $field, $value ) = explode( ' = ', $set );
                                $row[$field] = (int)$value;
                            }
                    unset( $row );
                    return true;
                }
                if ( preg_match( "/^INSERT INTO ezcontentobject_lock \( contentobject_id, language_code, user_id, acquired, expires, broken_by \) VALUES \( (\d+), '([^']*)', (\d+), (\d+), (\d+), 0 \)$/", $sql, $m ) )
                {
                    foreach ( $this->rows as $row )
                        if ( (int)$row['contentobject_id'] === (int)$m[1] && $row['language_code'] === $m[2] )
                            return false; // the primary key
                    $this->rows[] = array( 'contentobject_id' => (int)$m[1], 'language_code' => $m[2], 'user_id' => (int)$m[3], 'acquired' => (int)$m[4],
                                           'expires' => (int)$m[5], 'broken_by' => 0 );
                    return true;
                }
                return false;
            }
        };
    }

    /** CL-01 */
    public function testTheTableIsEverywhere()
    {
        $root = self::root();
        $schema = eZDbSchema::read( $root . '/share/db_schema.dba' );
        $this->assertArrayHasKey( 'ezcontentobject_lock', $schema );
        $table = $schema['ezcontentobject_lock'];
        $this->assertSame( array( 'acquired', 'broken_by', 'contentobject_id', 'expires', 'language_code', 'user_id' ), array_keys( $table['fields'] ) );
        $this->assertSame( array( 'contentobject_id', 'language_code' ), $table['indexes']['PRIMARY']['fields'] );
        foreach ( array( 'kernel/sql/mysql/kernel_schema.sql', 'kernel/sql/postgresql/kernel_schema.sql', 'kernel/sql/sqlite/schema.sql',
                         'kernel/sql/duckdb/kernel_schema.sql', 'kernel/sql/monetdb/kernel_schema.sql', 'kernel/sql/db2/kernel_schema.sql',
                         'kernel/sql/informix/kernel_schema.sql',
                         'update/database/mysql/6.0/dbupdate-6.0.0-6.0.15.sql', 'update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql',
                         'update/database/sqlite/6.0/dbupdate-6.0.0-6.0.15.sql' ) as $file )
            $this->assertMatchesRegularExpression( '/CREATE TABLE (IF NOT EXISTS )?["`]?ezcontentobject_lock["`]?/i', (string)file_get_contents( "$root/$file" ), $file );
        $step = new expUpgradeStepContentLockTable();
        $this->assertSame( '6.0.15-content-lock-table', $step->id() );
        $this->assertSame( array( 'ezcontentobject_lock' ), $step->tables() );
        $this->assertStringContainsString( 'StepList[]=expUpgradeStepContentLockTable', (string)file_get_contents( "$root/settings/upgrade.ini" ) );
    }

    /** CL-02 */
    public function testDecideAndWarning()
    {
        $row = array( 'user_id' => 14, 'expires' => self::NOW + 10, 'broken_by' => 0 );
        $this->assertSame( expContentLock::FREE, expContentLock::decide( null, 14, self::NOW ) );
        $this->assertSame( expContentLock::MINE, expContentLock::decide( $row, 14, self::NOW ) );
        $this->assertSame( expContentLock::LOCKED, expContentLock::decide( $row, 15, self::NOW ) );
        $this->assertSame( expContentLock::FREE, expContentLock::decide( array( 'expires' => self::NOW ) + $row, 15, self::NOW ), 'it ends at expires' );
        $this->assertSame( expContentLock::FREE, expContentLock::decide( array( 'expires' => 0, 'broken_by' => 99 ) + $row, 15, self::NOW ) );

        $this->assertNull( expContentLock::warning( null, 14, self::NOW ) );
        $this->assertNull( expContentLock::warning( $row, 14, self::NOW ), 'a lock that holds needs no word' );
        $this->assertNull( expContentLock::warning( array( 'expires' => 0, 'broken_by' => 99 ) + $row, 15, self::NOW ), 'only its holder is told' );
        $this->assertSame( 'broken', expContentLock::warning( array( 'expires' => 0, 'broken_by' => 99 ) + $row, 14, self::NOW ) );
        $this->assertSame( 'expired', expContentLock::warning( array( 'expires' => self::NOW - 1 ) + $row, 14, self::NOW ) );
    }

    /** CL-03 */
    public function testOneHolderPerObjectAndLanguage()
    {
        $db = self::memoryDb();
        $a = expContentLock::acquire( 57, 'eng-GB', 14, self::NOW, $db );
        $this->assertSame( 'acquired', $a['status'] );
        $this->assertSame( 14, $a['lock']['user_id'] );
        $this->assertSame( self::NOW + expContentLock::timeout(), $a['lock']['expires'] );
        $this->assertNull( $a['warning'] );

        $b = expContentLock::acquire( 57, 'eng-GB', 15, self::NOW + 5, $db );
        $this->assertSame( 'locked', $b['status'], 'a second editor is answered locked' );
        $this->assertSame( 14, $b['lock']['user_id'], 'with the holder' );
        $this->assertSame( 14, expContentLock::holderOf( 57, 'eng-GB', self::NOW + 5, $db )['user_id'], 'A keeps the lock' );

        $this->assertSame( 'acquired', expContentLock::acquire( 57, 'ger-DE', 15, self::NOW + 5, $db )['status'], 'another language is another lock' );
        $this->assertSame( 'acquired', expContentLock::acquire( 58, 'eng-GB', 15, self::NOW + 5, $db )['status'], 'another object too' );

        // once it ended, anyone takes it
        $c = expContentLock::acquire( 57, 'eng-GB', 15, self::NOW + expContentLock::timeout() + 1, $db );
        $this->assertSame( 'acquired', $c['status'] );
        $this->assertSame( 15, expContentLock::holderOf( 57, 'eng-GB', self::NOW + expContentLock::timeout() + 1, $db )['user_id'] );
        $this->assertCount( 3, $db->rows );
    }

    /** CL-04 */
    public function testExtendAndRelease()
    {
        $db = self::memoryDb();
        expContentLock::acquire( 57, 'eng-GB', 14, self::NOW, $db );
        $later = expContentLock::acquire( 57, 'eng-GB', 14, self::NOW + 600, $db );
        $this->assertSame( 'extended', $later['status'] );
        $this->assertSame( self::NOW, $later['lock']['acquired'], 'acquired stays' );
        $this->assertSame( self::NOW + 600 + expContentLock::timeout(), expContentLock::row( 57, 'eng-GB', $db )['expires'] );

        // a store outside the edit page (the autosave) extends only a lock the user holds
        $this->assertTrue( expContentLock::extend( 57, 'eng-GB', 14, self::NOW + 650, $db ) );
        $this->assertSame( self::NOW + 650 + expContentLock::timeout(), expContentLock::row( 57, 'eng-GB', $db )['expires'] );
        $this->assertFalse( expContentLock::extend( 57, 'eng-GB', 15, self::NOW + 650, $db ), 'not the lock of another' );
        $this->assertFalse( expContentLock::extend( 59, 'eng-GB', 15, self::NOW + 650, $db ), 'and it takes none' );
        $this->assertNull( expContentLock::row( 59, 'eng-GB', $db ) );

        $this->assertFalse( expContentLock::release( 57, 'eng-GB', 15, self::NOW + 700, $db ), 'nobody gives back the lock of another' );
        $this->assertNotNull( expContentLock::holderOf( 57, 'eng-GB', self::NOW + 700, $db ) );
        $this->assertTrue( expContentLock::release( 57, 'eng-GB', 14, self::NOW + 700, $db ) );
        $this->assertNull( expContentLock::row( 57, 'eng-GB', $db ) );
        $this->assertFalse( expContentLock::release( 57, 'eng-GB', 14, self::NOW + 700, $db ), 'nothing left' );
    }

    /** CL-05 */
    public function testForceRelease()
    {
        // the audit record of a break names the object: fetching it starts the kernel, which sets its exception handler
        $handler = set_exception_handler( null );
        restore_exception_handler();
        try
        {
            $this->breakAndTakeOver();
        }
        finally
        {
            for ( $i = 0; $i < 5; $i++ )
            {
                $current = set_exception_handler( null );
                restore_exception_handler();
                if ( $current === $handler )
                    break;
                restore_exception_handler();
            }
        }
    }

    private function breakAndTakeOver()
    {
        $db = self::memoryDb();
        $this->assertNull( expContentLock::forceRelease( 57, 'eng-GB', 1, self::NOW, $db ), 'nothing to break' );
        expContentLock::acquire( 57, 'eng-GB', 14, self::NOW, $db );
        $broken = expContentLock::forceRelease( 57, 'eng-GB', 1, self::NOW + 10, $db );
        $this->assertSame( 14, $broken['user_id'] );
        $this->assertNull( expContentLock::holderOf( 57, 'eng-GB', self::NOW + 10, $db ), 'broken: nobody holds it' );
        $note = expContentLock::row( 57, 'eng-GB', $db );
        $this->assertSame( 1, $note['broken_by'], 'the note for its holder' );
        $this->assertSame( 0, $note['expires'] );

        // the holder stores again: told, and holds it again while nobody else took it
        $again = expContentLock::acquire( 57, 'eng-GB', 14, self::NOW + 20, $db );
        $this->assertSame( 'acquired', $again['status'] );
        $this->assertSame( 'broken', $again['warning'] );
        $this->assertSame( 0, expContentLock::row( 57, 'eng-GB', $db )['broken_by'] );

        // broken again and taken by the administrator: the holder finds it locked
        expContentLock::forceRelease( 57, 'eng-GB', 1, self::NOW + 30, $db );
        $this->assertSame( 'acquired', expContentLock::acquire( 57, 'eng-GB', 1, self::NOW + 31, $db )['status'] );
        $locked = expContentLock::acquire( 57, 'eng-GB', 14, self::NOW + 40, $db );
        $this->assertSame( 'locked', $locked['status'] );
        $this->assertSame( 1, $locked['lock']['user_id'] );
    }

    /** CL-06 */
    public function testRemoveExpired()
    {
        $db = self::memoryDb( array(
            array( 'contentobject_id' => 1, 'language_code' => 'eng-GB', 'user_id' => 14, 'acquired' => 0, 'expires' => self::NOW - 1, 'broken_by' => 0 ),
            array( 'contentobject_id' => 2, 'language_code' => 'eng-GB', 'user_id' => 14, 'acquired' => 0, 'expires' => 0, 'broken_by' => 1 ),
            array( 'contentobject_id' => 3, 'language_code' => 'eng-GB', 'user_id' => 14, 'acquired' => 0, 'expires' => self::NOW + 1, 'broken_by' => 0 ),
        ) );
        $this->assertSame( 2, expContentLock::removeExpired( self::NOW, $db ) );
        $this->assertSame( array( 3 ), array_column( $db->rows, 'contentobject_id' ) );
        $this->assertSame( 0, expContentLock::removeExpired( self::NOW, $db ) );
        $this->assertNull( expContentLock::removeExpired( self::NOW, self::memoryDb( null ) ), 'no table' );
    }

    /** CL-07 */
    public function testOffByDefaultAndWiredIn()
    {
        $root = self::root();
        $this->assertFalse( expContentLock::isEnabled(), 'content.ini [EditLockSettings] Enabled=false' );
        $this->assertSame( 1800, expContentLock::timeout() );
        $ids = array_column( ( new expApiEditorialOperations() )->operations(), 'id' );
        $this->assertSame( array(), preg_grep( '/^editorial\.lock\./', $ids ), 'no lock operation is listed' );

        $content = (string)file_get_contents( "$root/settings/content.ini" );
        $this->assertStringContainsString( "[EditLockSettings]", $content );
        $this->assertStringContainsString( "AdditionalTemplates[]=content/edit/lock_notice.tpl", $content );
        $this->assertStringContainsString( "\$FunctionList['unlock'] = array();", (string)file_get_contents( "$root/kernel/content/module.php" ) );
        $this->assertArrayHasKey( 'content/unlock', expRolePolicySentence::functionActions() );

        $edit = (string)file_get_contents( "$root/kernel/private/classes/views/content/edit.php" );
        $this->assertStringContainsString( '$this->editLock(', $edit );
        $this->assertStringContainsString( "design:content/edit_locked.tpl", $edit );
        $this->assertSame( 2, substr_count( $edit, 'expContentLock::release(' ), 'publishing and discarding give the lock back' );
        $this->assertStringContainsString( 'expContentLock::extend(', (string)file_get_contents( "$root/kernel/classes/ezcontentobject.php" ), 'storeInput() extends' );
        $this->assertStringContainsString( 'expContentLock::removeExpired()', (string)file_get_contents( "$root/kernel/private/classes/cronjobs/unlock.php" ) );
        foreach ( array( 'standard', 'admin4' ) as $design )
            foreach ( array( 'content/edit_locked.tpl', 'content/edit/lock_notice.tpl' ) as $template )
            {
                $tpl = (string)file_get_contents( "$root/design/$design/templates/$template" );
                $this->assertNotSame( '', $tpl, "$design $template" );
                $this->assertStringNotContainsString( 'style=', $tpl );
            }
        $this->assertArrayHasKey( 'content.object.lock.break', expAuditTaxonomy::catalogue() );
    }

    /** CL-08 */
    public function testTheLockOperations()
    {
        $operations = expApiEditorialOperations::lockOperations();
        $byId = array_column( $operations, null, 'id' );
        $this->assertSame( array( 'editorial.lock.get', 'editorial.lock.acquire', 'editorial.lock.release', 'editorial.lock.forceRelease' ), array_keys( $byId ) );
        $this->assertSame( array( 'content', 'versionread' ), $byId['editorial.lock.get']['policy'] );
        $this->assertArrayNotHasKey( 'kind', $byId['editorial.lock.get'] );
        foreach ( array( 'editorial.lock.acquire', 'editorial.lock.release', 'editorial.lock.forceRelease' ) as $id )
        {
            $this->assertSame( 'mutation', $byId[$id]['kind'], $id );
            $this->assertSame( array( 'content', 'edit' ), $byId[$id]['policy'], $id );
        }
        $this->assertSame( array( 'locked' ), $byId['editorial.lock.acquire']['problems'][409] );
        foreach ( $operations as $operation )
            $this->assertTrue( $operation['internal'], $operation['id'] );

        // the set with them is a valid catalogue
        $provider = new class extends expApiEditorialOperations {
            public function operations() { return array_merge( parent::operations(), self::lockOperations() ); }
        };
        $catalogue = new expApiOperationCatalogue( array( $provider ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( 'editorialLockForceRelease', $catalogue->operation( 'editorial.lock.forceRelease' )['name'] );

        // the answer names the holder by id and name only
        $free = expApiEditorialOperations::lockShape( 57, 'eng-GB', null, 14 );
        $this->assertFalse( $free['held'] );
        $this->assertNull( $free['userId'] );
        $this->assertSame( array( 'objectId', 'language', 'held', 'userId', 'userName', 'acquired', 'expires', 'mine' ), array_keys( $free ) );
    }
}

?>
