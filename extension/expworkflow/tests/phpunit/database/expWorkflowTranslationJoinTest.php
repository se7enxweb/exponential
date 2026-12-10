<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * A source waiting in a join stage and two translation instances on the throwaway database: children are linked
 * when the engine starts them, finishing both fires the join, a cancelled child does not count, and the sweep fires a
 * round whose job was dropped. Skipped without the exp_test account, like its siblings.
 * D:add-workflow-translation-join/4, /5
 *
 * @group database
 */
class expWorkflowTranslationJoinTest extends expWorkflowDatabaseTestCase
{
    const USER = 14;

    /** @var expWorkflowDbInstanceRepository */
    private $repo;
    /** @var expWorkflowEngine */
    private $engine;
    /** @var expWorkflowDefinition */
    private $definition;
    /** @var int */
    private $definitionId;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) )
            self::markTestSkipped( 'expqueue is not active' );
        require_once dirname( __DIR__, 3 ) . '/cronjobs/expworkflow.php';
        $db = eZDB::instance();
        list( , $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_timer', 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        foreach ( array( 'eng-GB' => 'English (United Kingdom)', 'fre-FR' => 'French', 'ger-DE' => 'German' ) as $locale => $name )
            self::assertNotFalse( eZContentLanguage::fetchByLocale( $locale ) ?: eZContentLanguage::addLanguage( $locale, $name ) );
        eZContentLanguage::expireCache();
        eZContentLanguage::clearPrioritizedLanguages();

        $this->definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_join', 'name' => 'Join', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'translations', 'kind' => 'published' ),
                array( 'id' => 'live', 'kind' => 'closed' ),
            ),
            'transitions' => array(
                array( 'id' => 'send', 'from' => 'draft', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'wait', 'from' => 'draft', 'to' => 'translations', 'by' => 'person' ),
                array( 'id' => 'joined', 'from' => 'translations', 'to' => 'live', 'by' => 'join', 'languages' => array( 'eng-GB', 'fre-FR' ) ),
            ),
        ) );
        expWorkflowStateSync::ensure( $this->definition );
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_join', 1, 'published', 'Join', '"
            . $db->escapeString( $this->definition->toJson() ) . "', " . self::USER . ', 1000, 1000)' );
        $this->definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );
        $this->repo = new expWorkflowDbInstanceRepository();
        $this->engine = new expWorkflowEngine( $this->repo, new expWorkflowKernelStageEffects() );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::USER ), self::USER );
    }

    private function object(): eZContentObject
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::USER,
            'attributes' => array( 'name' => 'Join ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        return $object;
    }

    /** The source: running in "translations" (the join stage), as the gate would have left it. */
    private function source( eZContentObject $object ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = bin2hex( random_bytes( 16 ) );
        $i->definitionId = $this->definitionId;
        $i->objectId = (int) $object->attribute( 'id' );
        $i->version = 1;
        $i->language = 'ger-DE';
        $i->stage = 'translations';
        $i->entered = $i->created = $i->modified = time() - 100;
        return $this->repo->insert( $i );
    }

    /** A translation instance, started through the engine like the gate does. */
    private function translation( eZContentObject $object, $language, $version ): expWorkflowInstance
    {
        $definition = $this->definition;
        $started = $this->engine->start(
            array( new expWorkflowBinding( array( 'definition' => 'expwf_join', 'class' => '*', 'language' => $language ) ) ),
            array( 'class' => 'folder', 'language' => $language, 'paths' => array( '/1/2/' ) ),
            function () use ( $definition ) { return array( 'id' => $this->definitionId, 'definition' => $definition ); },
            array( 'objectId' => (int) $object->attribute( 'id' ), 'version' => $version, 'language' => $language, 'userId' => self::USER,
                   'access' => array( 'accessWord' => 'yes' ),
                   'definitionById' => function () use ( $definition ) { return $definition; } ) );
        self::assertTrue( $started->ok, (string) $started->reason );
        return $this->repo->runningForVersion( (int) $object->attribute( 'id' ), $version );
    }

    private function finish( expWorkflowInstance $child ): void
    {
        $result = $this->engine->fire( $this->repo->load( $child->id ), $this->definition, 'send', 'person', array( 'gate' => true, 'userId' => self::USER ) );
        self::assertTrue( $result->ok, (string) $result->reason );
    }

    private function sourceNow( expWorkflowInstance $source ): expWorkflowInstance
    {
        return $this->repo->load( $source->id );
    }

    /** Scenario: Translator sends the English version / Last language finished */
    public function testFinishingBothTranslationsFiresTheJoin(): void
    {
        $object = $this->object();
        $source = $this->source( $object );
        $english = $this->translation( $object, 'eng-GB', 2 );
        $french = $this->translation( $object, 'fre-FR', 3 );
        self::assertSame( $source->id, (int) $english->parentId );
        self::assertSame( (int) $source->entered, (int) $english->parentEntered );
        self::assertSame( $source->id, (int) $french->parentId );

        $this->finish( $english );
        $handler = new expWorkflowJoinHandler( $this->repo, $this->engine, function () { return $this->definition; } );
        $payload = array( 'parent' => (int) $source->id, 'entered' => (int) $source->entered );
        self::assertArrayNotHasKey( 'fired', $handler->execute( $payload )->data );
        self::assertSame( 'translations', $this->sourceNow( $source )->stage, 'one language is not the round' );

        $this->finish( $french );
        // the finish queued the join job; no worker runs here, so the handler does what the job would
        self::assertSame( 'joined', $handler->execute( $payload )->data['fired'] );
        self::assertSame( 'live', $this->sourceNow( $source )->stage );
        $history = $this->repo->history( $source->id );
        self::assertSame( 'join', end( $history )->firedBy );
    }

    /** Scenario: A child is cancelled */
    public function testACancelledChildDoesNotFireTheJoin(): void
    {
        $object = $this->object();
        $source = $this->source( $object );
        $english = $this->translation( $object, 'eng-GB', 2 );
        $french = $this->translation( $object, 'fre-FR', 3 );
        $this->finish( $english );
        $cancelled = $this->repo->load( $french->id );
        $cancelled->status = 'cancelled';
        $this->repo->save( $cancelled );

        $handler = new expWorkflowJoinHandler( $this->repo, $this->engine, function () { return $this->definition; } );
        $result = $handler->execute( array( 'parent' => (int) $source->id, 'entered' => (int) $source->entered ) );
        self::assertArrayNotHasKey( 'fired', $result->data );
        self::assertSame( 'translations', $this->sourceNow( $source )->stage );
        self::assertSame( 0, expWorkflowCronRun( eZDB::instance() )['joined'] );
        self::assertSame( 'translations', $this->sourceNow( $source )->stage );
    }

    /** Scenario: Missed check: the job is gone, the sweep finds the round. */
    public function testTheSweepFiresARoundWhoseJobWasDropped(): void
    {
        $object = $this->object();
        $source = $this->source( $object );
        $english = $this->translation( $object, 'eng-GB', 2 );
        $french = $this->translation( $object, 'fre-FR', 3 );
        // No worker runs: the join jobs the finishes queue are dropped.
        $this->finish( $english );
        $this->finish( $french );
        eZDB::instance()->query( 'DELETE FROM expqueue_job' );
        self::assertTrue( $this->sourceNow( $source )->isRunning() );
        self::assertCount( 1, $this->repo->joinCandidates( 10 ) );
        $counts = expWorkflowCronRun( eZDB::instance() );
        self::assertNotNull( $counts );
        self::assertSame( 1, $counts['joined'] );
        $after = $this->sourceNow( $source );
        self::assertSame( 'live', $after->stage );
        self::assertSame( 'finished', $after->status );
        // a second run finds nothing
        self::assertSame( 0, expWorkflowCronRun( eZDB::instance() )['joined'] );
    }
}
