<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenarios of specs/workflow/definitions: first save, save with errors, publish replaces, invalid cannot be
 * published, published is immutable; plus one published version over two connections. D:add-workflow-definitions/4
 *
 * @group database
 */
class expWorkflowDefinitionStoreTest extends expWorkflowDatabaseTestCase
{
    /** @var expWorkflowDefinitionStore */
    private $store;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZDB::instance()->query( 'DELETE FROM expwf_definition' );
        $this->store = new expWorkflowDefinitionStore( eZDB::instance(), new expWorkflowArrayEnvironment() );
    }

    private function definition( $title = 'News article', $start = 'draft' ): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'news_article',
            'name' => $title,
            'start' => $start,
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'published', 'by' => 'person', 'submit' => true ),
            ),
        ) );
    }

    public function testFirstSaveIsDraftVersionOne(): void
    {
        list( $version, $findings ) = $this->store->save( $this->definition() );
        self::assertSame( 1, $version );
        self::assertSame( array(), $findings );
        $row = $this->store->fetch( 'news_article', 1 );
        self::assertSame( 'draft', $row['status'] );
        self::assertNull( $this->store->fetch( 'news_article' ), 'no published version yet' );
        list( $second ) = $this->store->save( $this->definition( 'Other' ) );
        self::assertSame( 2, $second );
    }

    public function testSaveWithErrorsStoresDraftAndReturnsFindings(): void
    {
        list( $version, $findings ) = $this->store->save( $this->definition( 'News', 'nowhere' ) );
        self::assertSame( 1, $version );
        self::assertSame( array( 'start_missing' ), array_map( static function ( $f ) { return $f->key; }, $findings ) );
        self::assertSame( 'draft', $this->store->fetch( 'news_article', 1 )['status'] );
    }

    public function testPublishReplacesPublishedVersion(): void
    {
        $this->store->save( $this->definition() );
        self::assertSame( array(), $this->store->publish( 'news_article', 1 ) );
        $this->store->save( $this->definition( 'Second' ) );
        self::assertSame( array(), $this->store->publish( 'news_article', 2 ) );
        self::assertSame( 'archived', $this->store->fetch( 'news_article', 1 )['status'] );
        self::assertSame( 2, (int) $this->store->fetch( 'news_article' )['def_version'] );
    }

    public function testInvalidVersionCannotBePublished(): void
    {
        $this->store->save( $this->definition() );
        $this->store->publish( 'news_article', 1 );
        $this->store->save( $this->definition( 'Broken', 'nowhere' ) );
        $findings = $this->store->publish( 'news_article', 2 );
        self::assertNotSame( array(), $findings );
        self::assertSame( 'draft', $this->store->fetch( 'news_article', 2 )['status'] );
        self::assertSame( 1, (int) $this->store->fetch( 'news_article' )['def_version'] );
    }

    public function testPublishedVersionIsImmutable(): void
    {
        $this->store->save( $this->definition( 'Original' ) );
        $this->store->publish( 'news_article', 1 );
        list( $version ) = $this->store->save( $this->definition( 'Changed' ) );
        self::assertSame( 2, $version );
        $row = $this->store->fetch( 'news_article', 1 );
        self::assertSame( 'published', $row['status'] );
        self::assertSame( 'Original', $row['name'] );
        self::assertSame( 'Original', json_decode( $row['body'], true )['name'] );
        self::assertSame( 'Changed', json_decode( $this->store->fetch( 'news_article', 2 )['body'], true )['name'] );
        self::assertSame( 'draft', $this->store->fetch( 'news_article', 2 )['status'] );
    }

    public function testPublishOfMissingOrNonDraftVersionThrows(): void
    {
        $this->store->save( $this->definition() );
        $this->store->publish( 'news_article', 1 );
        foreach ( array( 1, 99 ) as $version )
        {
            try
            {
                $this->store->publish( 'news_article', $version );
                self::fail( "version $version must be refused" );
            }
            catch ( InvalidArgumentException $e )
            {
                self::assertStringContainsString( 'not a draft', $e->getMessage() );
            }
        }
        self::assertSame( 'published', $this->store->fetch( 'news_article', 1 )['status'] );
    }

    public function testPublishJoinsACallersTransactionWithoutLeakingTheCounter(): void
    {
        $db = eZDB::instance();
        $this->store->save( $this->definition() );
        self::assertSame( 0, $db->transactionCounter() );
        $db->begin();
        self::assertSame( array(), $this->store->publish( 'news_article', 1 ) );
        self::assertSame( 1, $db->transactionCounter(), 'publish() neither commits nor begins when joined' );
        $db->commit();
        self::assertSame( 0, $db->transactionCounter() );
        self::assertSame( 'published', $this->store->fetch( 'news_article', 1 )['status'] );
    }

    private function instanceOn( int $definitionId, string $status = 'running' ): void
    {
        $now = time();
        eZDB::instance()->query( "INSERT INTO expwf_instance (uuid, definition_id, object_id, obj_version, language_code, stage, status, entered, created, modified) VALUES ('u-"
            . uniqid() . "', $definitionId, 1, 1, 'eng-GB', 'draft', '$status', $now, $now, $now)" );
    }

    /** Scenario: Delete a draft */
    public function testDeleteDraftRemovesADraftWithAnotherVersionBesideIt(): void
    {
        $this->store->save( $this->definition() );
        $this->store->publish( 'news_article', 1 );
        $this->store->save( $this->definition( 'Second' ) );
        self::assertTrue( $this->store->deleteDraft( 'news_article', 2 ) );
        self::assertNull( $this->store->fetch( 'news_article', 2 ) );
        self::assertSame( 'published', $this->store->fetch( 'news_article', 1 )['status'] );
        self::assertSame( 0, eZDB::instance()->transactionCounter() );
    }

    public function testDeleteDraftRefusesPublishedAndArchivedAndMissingVersions(): void
    {
        $this->store->save( $this->definition() );
        $this->store->publish( 'news_article', 1 );
        $this->store->save( $this->definition( 'Second' ) );
        self::assertFalse( $this->store->deleteDraft( 'news_article', 1 ), 'published' );
        $this->store->publish( 'news_article', 2 );
        self::assertSame( 'archived', $this->store->fetch( 'news_article', 1 )['status'] );
        self::assertFalse( $this->store->deleteDraft( 'news_article', 1 ), 'archived' );
        self::assertFalse( $this->store->deleteDraft( 'news_article', 2 ), 'published' );
        self::assertFalse( $this->store->deleteDraft( 'news_article', 99 ), 'missing' );
        self::assertFalse( $this->store->deleteDraft( 'other', 1 ), 'other identifier' );
        self::assertCount( 2, $this->store->listVersions( 'news_article' ) );
    }

    public function testDeleteDraftKeepsTheOnlyVersion(): void
    {
        $this->store->save( $this->definition() );
        self::assertFalse( $this->store->deleteDraft( 'news_article', 1 ) );
        self::assertSame( 'draft', $this->store->fetch( 'news_article', 1 )['status'] );
    }

    /** Review focus: a draft that moved instances reference stays, whatever the instance status. */
    public function testDeleteDraftRefusesADraftAnInstanceReferences(): void
    {
        $this->store->save( $this->definition() );
        $this->store->publish( 'news_article', 1 );
        $this->store->save( $this->definition( 'Second' ) );
        $this->store->save( $this->definition( 'Third' ) );
        $this->instanceOn( (int) $this->store->fetch( 'news_article', 2 )['id'] );
        $this->instanceOn( (int) $this->store->fetch( 'news_article', 3 )['id'], 'finished' );
        self::assertFalse( $this->store->deleteDraft( 'news_article', 2 ) );
        self::assertFalse( $this->store->deleteDraft( 'news_article', 3 ) );
        self::assertCount( 3, $this->store->listVersions( 'news_article' ) );
        self::assertSame( 0, eZDB::instance()->transactionCounter() );
    }

    public function testDeleteDraftJoinsACallersTransaction(): void
    {
        $db = eZDB::instance();
        $this->store->save( $this->definition() );
        $this->store->save( $this->definition( 'Second' ) );
        $db->begin();
        self::assertTrue( $this->store->deleteDraft( 'news_article', 2 ) );
        self::assertSame( 1, $db->transactionCounter() );
        $db->commit();
        self::assertNull( $this->store->fetch( 'news_article', 2 ) );
    }

    /** A move onto a draft that deleteDraft() removed after the migrator looked the target up re-pins nothing. */
    public function testMoveRefusesATargetDraftDeletedAfterTheLookup(): void
    {
        $db = eZDB::instance();
        $db->query( 'DELETE FROM expwf_instance' );
        $this->store->save( $this->definition() );
        $this->store->publish( 'news_article', 1 );
        $this->store->save( $this->definition( 'Second' ) );
        $from = (int) $this->store->fetch( 'news_article', 1 )['id'];
        $this->instanceOn( $from );
        $repository = new expWorkflowDbInstanceRepository( $db );
        $store = $this->store;
        $source = new class( $repository, $db, $store ) extends expWorkflowDbMigrationSource {
            private $store;
            public function __construct( $repository, $db, $store ) { parent::__construct( $repository, $db ); $this->store = $store; }
            public function runningInstances( $identifier )
            {
                $seen = parent::runningInstances( $identifier );
                expWorkflowDefinitionStoreTest::assertTrue( $this->store->deleteDraft( 'news_article', 2 ), 'nothing references v2 yet' );
                return $seen;
            }
        };
        $result = ( new expWorkflowMigrator( $repository, $source ) )->move( 'news_article', 2, 14 );
        self::assertSame( array(), $result['moved'] );
        self::assertSame( 'definition_gone', $result['refused'][0]['reason'] );
        $rows = $db->arrayQuery( 'SELECT definition_id FROM expwf_instance' );
        self::assertSame( array( $from ), array_map( static function ( $r ) { return (int) $r['definition_id']; }, $rows ) );
        self::assertSame( 0, $db->transactionCounter() );
    }

    /** The other order: once an instance is moved onto the draft, deleteDraft() refuses it. */
    public function testDeleteDraftRefusesTheTargetOfAMove(): void
    {
        $db = eZDB::instance();
        $this->store->save( $this->definition() );
        $this->store->publish( 'news_article', 1 );
        $this->store->save( $this->definition( 'Second' ) );
        $this->instanceOn( (int) $this->store->fetch( 'news_article', 1 )['id'] );
        $repository = new expWorkflowDbInstanceRepository( $db );
        $result = ( new expWorkflowMigrator( $repository, new expWorkflowDbMigrationSource( $repository, $db ) ) )->move( 'news_article', 2, 14 );
        self::assertCount( 1, $result['moved'] );
        self::assertFalse( $this->store->deleteDraft( 'news_article', 2 ) );
        self::assertSame( 0, $db->transactionCounter() );
    }

    public function testArchiveOnlyTouchesPublishedVersions(): void
    {
        $this->store->save( $this->definition() );
        self::assertFalse( $this->store->archive( 'news_article', 1 ), 'a draft is not archived' );
        self::assertSame( 'draft', $this->store->fetch( 'news_article', 1 )['status'] );
        $this->store->publish( 'news_article', 1 );
        self::assertTrue( $this->store->archive( 'news_article', 1 ) );
        self::assertSame( 'archived', $this->store->fetch( 'news_article', 1 )['status'] );
        self::assertNull( $this->store->fetch( 'news_article' ) );
    }

    public function testTwoPublishedRowsAreRepairedToTheHighest(): void
    {
        $this->store->save( $this->definition( 'One' ) );
        $this->store->save( $this->definition( 'Two' ) );
        eZDB::instance()->query( "UPDATE expwf_definition SET status = 'published' WHERE identifier = 'news_article'" );
        $method = new ReflectionMethod( $this->store, 'enforceSinglePublished' );
        $method->invoke( $this->store, 'news_article' );
        $published = eZDB::instance()->arrayQuery( "SELECT def_version FROM expwf_definition WHERE status = 'published'" );
        self::assertCount( 1, $published );
        self::assertSame( 2, (int) $published[0]['def_version'] );
        self::assertSame( 'archived', $this->store->fetch( 'news_article', 1 )['status'] );
    }

    /** Sequential on two connections: this is NOT a race, it shows that both connections see committed state. */
    public function testSequentialPublishesOverTwoConnectionsLeaveOnePublished(): void
    {
        $this->store->save( $this->definition( 'One' ) );
        $this->store->save( $this->definition( 'Two' ) );
        $db = eZDB::instance();
        $second = eZDB::instance( false, array(
            'server' => $db->Server, 'port' => $db->Port, 'user' => $db->User, 'password' => $db->Password,
            'database' => $db->DB, 'charset' => $db->Charset, 'socket' => $db->SocketPath,
        ), true );
        self::assertNotSame( $db, $second, 'a second connection is expected' );
        $other = new expWorkflowDefinitionStore( $second, new expWorkflowArrayEnvironment() );
        self::assertSame( array(), $this->store->publish( 'news_article', 1 ) );
        self::assertSame( array(), $other->publish( 'news_article', 2 ) );
        $published = $db->arrayQuery( "SELECT def_version FROM expwf_definition WHERE identifier = 'news_article' AND status = 'published'" );
        self::assertCount( 1, $published );
        self::assertSame( 2, (int) $published[0]['def_version'] );
    }

    private function timerDefinition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'news_article',
            'name' => 'Timed',
            'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
                array( 'id' => 'expired', 'name' => 'Expired', 'kind' => 'closed' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'published', 'by' => 'person', 'submit' => true ),
                // Into its own stage it would be an automatic_cycle (D:fix-workflow-runtime-robustness/6).
                array( 'id' => 'expire', 'from' => 'published', 'to' => 'expired', 'by' => 'timer', 'at' => array( 'attribute' => 'expiry_date' ) ),
            ),
        ) );
    }

    /** Scenarios Bound class lacks the attribute / Attribute of the wrong type (4.3): publish is refused, nothing changes. */
    public function testPublishRefusedWhenBoundClassLacksTimerAttributeOrHasWrongType(): void
    {
        foreach ( array( 'missing' => array( 'title' => 'ezstring' ), 'type' => array( 'expiry_date' => 'ezstring' ) ) as $case => $attributes )
        {
            eZDB::instance()->query( 'DELETE FROM expwf_definition' );
            $env = new expWorkflowArrayEnvironment( array( 'bound' => array( 'news_article' => array( 'article' ) ), 'attributes' => array( 'article' => $attributes ) ) );
            $store = new expWorkflowDefinitionStore( eZDB::instance(), $env );
            list( $version ) = $store->save( $this->timerDefinition() );
            $findings = $store->publish( 'news_article', $version );
            self::assertSame( array( 'timer_attribute_' . $case ), array_map( static function ( $f ) { return $f->key; }, $findings ), $case );
            self::assertSame( 'expire', $findings[0]->targetId );
            self::assertSame( 'article', $findings[0]->params['class'] );
            self::assertSame( 'draft', $store->fetch( 'news_article', $version )['status'], $case );
        }
        eZDB::instance()->query( 'DELETE FROM expwf_definition' );
        $env = new expWorkflowArrayEnvironment( array( 'bound' => array( 'news_article' => array( 'article' ) ), 'attributes' => array( 'article' => array( 'expiry_date' => 'ezdatetime' ) ) ) );
        $store = new expWorkflowDefinitionStore( eZDB::instance(), $env );
        list( $version ) = $store->save( $this->timerDefinition() );
        self::assertSame( array(), $store->publish( 'news_article', $version ) );
        self::assertSame( 'published', $store->fetch( 'news_article', $version )['status'] );
    }
}
