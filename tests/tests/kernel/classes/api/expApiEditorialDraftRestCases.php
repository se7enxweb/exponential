<?php
/**
 * The cases of the REST operations that write into a draft of the set editorial, shared by the test on SQLite
 * (expApiEditorialDraftRestSqliteTest, a database file of its own) and the one on the database of the run
 * (expApiEditorialDraftRestDatabaseTest: MySQL and PostgreSQL in CI): editorial.drafts.update writes into the same
 * version and answers the new ETag, If-Match refuses a stale draft with 412, editorial.drafts.publish refuses with 409
 * when another version than expectedVersion is published now. The user is the administrator (14) or the anonymous user
 * (10) of the clean data.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

trait expApiEditorialDraftRestCases
{
    /** @return eZDB the database the cases run on */
    abstract protected function database();

    /** @var expApiOperationCall|null the call of the last operation */
    protected $lastCall;

    /** @var array|null the PHP session before the test: active, and eZSession's started flag */
    protected $sessionBefore;

    /** Notes the PHP session before the test (setUp()), so leaveSession() can end the one the test started. */
    protected function noteSession()
    {
        $started = new ReflectionProperty( 'eZSession', 'hasStarted' );
        $this->sessionBefore = array( session_status() === PHP_SESSION_ACTIVE, $started->getValue() );
    }

    /**
     * Ends a PHP session the operations started (a sign-in of the test user starts one), without writing it: a later
     * test of the same process may not be able to name its own session otherwise (tearDown()).
     */
    protected function leaveSession()
    {
        if ( $this->sessionBefore === null )
            return;
        if ( !$this->sessionBefore[0] && session_status() === PHP_SESSION_ACTIVE )
            session_abort();
        ( new ReflectionProperty( 'eZSession', 'hasStarted' ) )->setValue( null, $this->sessionBefore[1] );
        $this->sessionBefore = null;
    }

    /**
     * Runs an operation of the set editorial as the REST layer does, as a user.
     *
     * @param string $id
     * @param array $input
     * @param int $userId
     * @param string|null $ifMatch
     * @return array the answer
     */
    protected function operation( $id, array $input, $userId = 14, $ifMatch = null )
    {
        $user = eZUser::fetch( (int)$userId );
        $this->assertInstanceOf( 'eZUser', $user );
        eZUser::setCurrentlyLoggedInUser( $user, (int)$userId, eZUser::NO_SESSION_REGENERATE );
        eZContentObject::clearCache();
        $catalogue = new expApiOperationCatalogue( array( new expApiEditorialOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $call = new expApiOperationCall( $catalogue->operation( $id ), $user, null, false, expApiOperationCall::TRANSPORT_REST, '' );
        $call->bearer = true;
        $call->ifMatch = $ifMatch;
        // the writer of the GraphQL API with the classes of this database, not a catalogue cached for another one
        $classes = expGraphQLClassCatalogue::filtered( expGraphQLClassCatalogue::fromDatabase()->classes(), array() );
        $call->context = new expGraphQLContext( $user, expGraphQLContext::AUTH_TOKEN, new expGraphQLRepository( $classes, array() ) );
        $this->lastCall = $call;
        return $catalogue->run( $id, $input, $call );
    }

    /**
     * @return array( int $status, string $code ) of the problem an operation answers
     */
    protected function problemOf( $id, array $input, $userId = 14, $ifMatch = null )
    {
        try
        {
            $this->operation( $id, $input, $userId, $ifMatch );
        }
        catch ( expApiProblem $problem )
        {
            return array( $problem->status, $problem->problemCode );
        }
        $this->fail( "$id was not refused" );
    }

    /** @return int a folder object of the clean data below the root */
    protected function folderObject()
    {
        $row = $this->database()->arrayQuery( "SELECT t.contentobject_id FROM ezcontentobject_tree t, ezcontentobject o, ezcontentclass c
                                               WHERE t.contentobject_id = o.id AND o.contentclass_id = c.id AND c.identifier = 'folder' AND c.version = 0
                                                 AND t.node_id = t.main_node_id AND t.depth >= 2 ORDER BY t.node_id", array( 'limit' => 1 ) );
        $this->assertNotEmpty( $row, 'the clean data has a folder below the root' );
        return (int)$row[0]['contentobject_id'];
    }

    /** @return int[] version => status */
    protected function versionsOf( $objectId )
    {
        $versions = array();
        foreach ( $this->database()->arrayQuery( 'SELECT version, status FROM ezcontentobject_version WHERE contentobject_id = ' . (int)$objectId . ' ORDER BY version' ) as $row )
            $versions[(int)$row['version']] = (int)$row['status'];
        return $versions;
    }

    /** @return string the name field of a version, as stored */
    protected function nameOf( $objectId, $version )
    {
        $rows = $this->database()->arrayQuery( "SELECT data_text FROM ezcontentobject_attribute a, ezcontentclass_attribute c
                                                WHERE a.contentclassattribute_id = c.id AND c.identifier = 'name' AND c.version = 0
                                                  AND a.contentobject_id = " . (int)$objectId . ' AND a.version = ' . (int)$version );
        return $rows ? (string)$rows[0]['data_text'] : '';
    }

    protected static function nameField( $value )
    {
        return array( array( 'identifier' => 'name', 'value' => $value ) );
    }

    public function testADraftIsUpdatedInPlaceAndAnswersItsETag()
    {
        $objectId = $this->folderObject();
        $draft = $this->operation( 'editorial.drafts.create', array( 'objectId' => $objectId ) );
        $this->assertSame( 'draft', $draft['status'] );
        $created = $this->lastCall->etag;
        $this->assertMatchesRegularExpression( '/^"[0-9a-f]{32}"$/', (string)$created, 'a strong ETag' );
        $count = count( $this->versionsOf( $objectId ) );

        $answer = $this->operation( 'editorial.drafts.update', array( 'objectId' => $objectId, 'version' => $draft['version'], 'fields' => self::nameField( 'First save' ) ),
                                    14, $created );
        $this->assertSame( array( $objectId, $draft['version'], 'draft', true ), array( $answer['objectId'], $answer['version'], $answer['status'], $answer['mine'] ) );
        $this->assertSame( 'First save', $this->nameOf( $objectId, $draft['version'] ) );
        $this->assertSame( $count, count( $this->versionsOf( $objectId ) ), 'no new version' );
        $first = $this->lastCall->etag;
        $this->assertNotSame( $created, $first, 'the change is a new ETag' );

        $read = $this->operation( 'editorial.version', array( 'objectId' => $objectId, 'version' => $draft['version'] ) );
        $this->assertSame( $first, $this->lastCall->etag, 'editorial.version answers the ETag the update answered' );
        $this->assertSame( $draft['version'], $read['version'] );

        // two saves in one second still differ: the ETag covers the field values
        $this->operation( 'editorial.drafts.update', array( 'objectId' => $objectId, 'version' => $draft['version'], 'fields' => self::nameField( 'Second save' ) ), 14, $first );
        $this->assertNotSame( $first, $this->lastCall->etag );
        $this->assertSame( 'Second save', $this->nameOf( $objectId, $draft['version'] ) );

        // without If-Match the change is not checked; * names any state
        $this->operation( 'editorial.drafts.update', array( 'objectId' => $objectId, 'version' => $draft['version'], 'fields' => self::nameField( 'Third save' ) ) );
        $this->operation( 'editorial.drafts.update', array( 'objectId' => $objectId, 'version' => $draft['version'], 'fields' => self::nameField( 'Fourth save' ) ), 14, '*' );
        $this->assertSame( 'Fourth save', $this->nameOf( $objectId, $draft['version'] ) );
    }

    public function testAStaleIfMatchIsRefusedAndNothingIsWritten()
    {
        $objectId = $this->folderObject();
        $draft = $this->operation( 'editorial.drafts.create', array( 'objectId' => $objectId ) );
        $stale = $this->lastCall->etag;
        $this->operation( 'editorial.drafts.update', array( 'objectId' => $objectId, 'version' => $draft['version'], 'fields' => self::nameField( 'Theirs' ) ) );
        $this->assertSame( array( 412, 'conflict' ),
                           $this->problemOf( 'editorial.drafts.update', array( 'objectId' => $objectId, 'version' => $draft['version'], 'fields' => self::nameField( 'Mine' ) ), 14, $stale ) );
        $this->assertSame( 'Theirs', $this->nameOf( $objectId, $draft['version'] ), 'the other save stays' );
        $this->assertSame( array( 412, 'conflict' ),
                           $this->problemOf( 'editorial.drafts.publish', array( 'objectId' => $objectId, 'version' => $draft['version'] ), 14, $stale ) );
        $this->assertSame( eZContentObjectVersion::STATUS_DRAFT, $this->versionsOf( $objectId )[$draft['version']], 'nothing was published' );
    }

    public function testTheRulesAndTheProblemsOfAnUpdate()
    {
        $objectId = $this->folderObject();
        $draft = $this->operation( 'editorial.drafts.create', array( 'objectId' => $objectId ) );
        $current = (int)eZContentObject::fetch( $objectId )->attribute( 'current_version' );
        $update = function ( $version, $fields ) use ( $objectId ) {
            return array( 'objectId' => $objectId, 'version' => $version, 'fields' => $fields );
        };
        $this->assertSame( array( 401, 'unauthorized' ), $this->problemOf( 'editorial.drafts.update', $update( $draft['version'], self::nameField( 'x' ) ), 10 ),
                           'the anonymous user has no content/edit' );
        $this->assertSame( array( 409, 'not_a_draft' ), $this->problemOf( 'editorial.drafts.update', $update( $current, self::nameField( 'x' ) ) ) );
        $this->assertSame( 404, $this->problemOf( 'editorial.drafts.update', $update( 999, self::nameField( 'x' ) ) )[0] );
        $this->assertSame( array( 422, 'invalid' ), $this->problemOf( 'editorial.drafts.update', $update( $draft['version'], array() ) ), 'at least one field' );
        $this->assertSame( array( 400, 'bad_request' ),
                           $this->problemOf( 'editorial.drafts.update', $update( $draft['version'], array( array( 'identifier' => 'no_such_field', 'value' => 'x' ) ) ) ),
                           'a field the class does not have, as createContent answers it' );
        $this->assertSame( array( 400, 'bad_request' ),
                           $this->problemOf( 'editorial.drafts.update', $update( $draft['version'], self::nameField( 'x' ) ) + array( 'language' => 'nor-NO' ) ),
                           'a language the draft has no translation in' );
        $this->assertNotSame( 'x', $this->nameOf( $objectId, $draft['version'] ), 'nothing refused was written' );
    }

    public function testAPublishOverAnotherOneIsAConflict()
    {
        $objectId = $this->folderObject();
        $current = (int)eZContentObject::fetch( $objectId )->attribute( 'current_version' );
        $mine = $this->operation( 'editorial.drafts.create', array( 'objectId' => $objectId ) );
        $this->operation( 'editorial.drafts.update', array( 'objectId' => $objectId, 'version' => $mine['version'], 'fields' => self::nameField( 'Mine' ) ) );
        $theirs = $this->operation( 'editorial.drafts.create', array( 'objectId' => $objectId ) );
        $this->operation( 'editorial.drafts.update', array( 'objectId' => $objectId, 'version' => $theirs['version'], 'fields' => self::nameField( 'Theirs' ) ) );

        $answer = $this->operation( 'editorial.drafts.publish', array( 'objectId' => $objectId, 'version' => $theirs['version'], 'expectedVersion' => $current ) );
        $this->assertSame( 'published', $answer['status'], 'the version published is the one expected' );
        try
        {
            $this->operation( 'editorial.drafts.publish', array( 'objectId' => $objectId, 'version' => $mine['version'], 'expectedVersion' => $current ) );
            $this->fail( 'another version was published in between' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( array( 409, 'conflict' ), array( $problem->status, $problem->problemCode ) );
            $this->assertSame( $theirs['version'], $problem->document()['currentVersion'], 'the problem names the version published now' );
        }
        $this->assertSame( eZContentObjectVersion::STATUS_DRAFT, $this->versionsOf( $objectId )[$mine['version']], 'nothing was published' );
        $answer = $this->operation( 'editorial.drafts.publish', array( 'objectId' => $objectId, 'version' => $mine['version'], 'expectedVersion' => $theirs['version'] ) );
        $this->assertSame( 'published', $answer['status'], 'with the version published now it goes' );
        eZContentObject::clearCache();
        $this->assertSame( $mine['version'], (int)eZContentObject::fetch( $objectId )->attribute( 'current_version' ) );
    }
}

?>
