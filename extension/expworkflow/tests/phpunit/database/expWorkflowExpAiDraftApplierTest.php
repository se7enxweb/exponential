<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowExpAiDraftApplier against the throwaway database. D:add-workflow-integrations/5
 *
 * @group database
 */
class expWorkflowExpAiDraftApplierTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expAiDiff' ) || !class_exists( 'expAiDraftLog' ) )
            self::markTestSkipped( 'expai not installed' );
        // expai need not be active: the throwaway database then lacks its tables
        list( , $errors ) = expAiSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN );
    }

    private function context()
    {
        return new class extends expQueueContext { public function __construct() {} public function heartbeat( $seconds = null ) { return true; } };
    }

    private function job()
    {
        $job = new expQueueJob();
        $job->uuid = 'expwf-applier-test-1';
        return $job;
    }

    /** A published article with an empty body, and a draft of it for the admin. */
    private function draft()
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'article', 'creator_id' => self::ADMIN,
            'attributes' => array( 'title' => 'Draft target', 'intro' => 'Intro' ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $version = $object->createNewVersion( false, true );
        $version->setAttribute( 'creator_id', self::ADMIN );
        $version->store();
        return array( $object, (int) $version->attribute( 'version' ) );
    }

    private function params( eZContentObject $object, $version )
    {
        return array( 'instance' => 'u1', 'object' => (int) $object->attribute( 'id' ), 'version' => $version,
                      'language' => $object->attribute( 'initial_language_code' ), 'target_attribute' => 'body' );
    }

    /** Scenario: the answer lands in the instance's draft. */
    public function testAnswerLandsInTheDraftAndIsLogged(): void
    {
        list( $object, $version ) = $this->draft();
        $result = ( new expWorkflowExpAiDraftApplier() )->apply( $this->job(), array( 'text' => "First paragraph\n\nSecond" ), $this->params( $object, $version ), $this->context() );
        self::assertSame( $version, $result['version'] );

        $map = eZContentObject::fetch( (int) $object->attribute( 'id' ) )->fetchDataMap( $version, $object->attribute( 'initial_language_code' ) );
        $text = (string) $map['body']->attribute( 'data_text' );
        self::assertStringContainsString( 'First paragraph', $text );
        self::assertStringContainsString( 'Second', $text );

        $rows = eZDB::instance()->arrayQuery( 'SELECT version, source, job_uuid FROM expai_draft_log WHERE contentobject_id = ' . (int) $object->attribute( 'id' ) );
        self::assertCount( 1, $rows );
        self::assertSame( 'workflow', $rows[0]['source'] );
        self::assertSame( $version, (int) $rows[0]['version'] );
        self::assertSame( 'expwf-applier-test-1', $rows[0]['job_uuid'] );
        // no extra version was opened
        self::assertCount( 2, eZContentObject::fetch( (int) $object->attribute( 'id' ) )->versions() );
    }

    /** Scenario: a published version is refused. */
    public function testPublishedVersionIsRefused(): void
    {
        list( $object ) = $this->draft();
        $published = (int) $object->attribute( 'current_version' );
        try
        {
            ( new expWorkflowExpAiDraftApplier() )->apply( $this->job(), array( 'text' => 'Late' ), $this->params( $object, $published ), $this->context() );
            self::fail( 'expected a permanent failure' );
        }
        catch ( expQueuePermanentException $e )
        {
            self::assertSame( 'draft_gone', $e->errorClass );
        }
        self::assertSame( array(), eZDB::instance()->arrayQuery( 'SELECT 1 FROM expai_draft_log WHERE contentobject_id = ' . (int) $object->attribute( 'id' ) ) );
        // the refused call opened no version beyond the draft of draft()
        self::assertCount( 2, eZContentObject::fetch( (int) $object->attribute( 'id' ) )->versions() );
    }

    /** A draft of another user is not reused: refused before any write. */
    public function testDraftOfAnotherUserIsRefused(): void
    {
        list( $object, $version ) = $this->draft();
        $other = eZUser::fetch( 10 ); // anonymous
        self::assertInstanceOf( eZUser::class, $other );
        eZUser::setCurrentlyLoggedInUser( $other, 10 );
        try
        {
            ( new expWorkflowExpAiDraftApplier() )->apply( $this->job(), array( 'text' => 'Nope' ), $this->params( $object, $version ), $this->context() );
            self::fail( 'expected a permanent failure' );
        }
        catch ( expQueuePermanentException $e )
        {
            self::assertSame( 'draft_gone', $e->errorClass );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN );
        }
        self::assertSame( array(), eZDB::instance()->arrayQuery( 'SELECT 1 FROM expai_draft_log WHERE contentobject_id = ' . (int) $object->attribute( 'id' ) ) );
        self::assertCount( 2, eZContentObject::fetch( (int) $object->attribute( 'id' ) )->versions() );
    }
}
