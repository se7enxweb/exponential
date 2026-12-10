<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expai.translation.check with a fake translation port. D:add-workflow-integrations/7
 */
use PHPUnit\Framework\TestCase;

class expWorkflowTranslationCheckActionTest extends TestCase
{
    private function port( $published = 3, array $active = array(), array $failing = array() ): object
    {
        return new class( $published, $active, $failing ) implements expWorkflowTranslationPort {
            public $approved = array();
            private $published;
            private array $active;
            private array $failing;
            public function __construct( $published, array $active, array $failing ) { $this->published = $published; $this->active = $active; $this->failing = $failing; }
            public function publishedVersion( $objectId ) { return $this->published; }
            public function targetLanguages( $objectId ) { return array( 'eng-GB', 'fre-FR' ); }
            public function hasActiveJob( $objectId, $language, $toVersion ) { return in_array( $language, $this->active, true ); }
            public function approve( $objectId, $language, $mode, array $options )
            {
                if ( in_array( $language, $this->failing, true ) )
                    throw new RuntimeException( "no service for $language" );
                $this->approved[] = array( $language, $mode, $options );
            }
        };
    }

    private function instance(): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->objectId = 42;
        $i->version = 3;
        return $i;
    }

    public function testApprovedSourceQueuesEveryTargetLanguage(): void
    {
        $port = $this->port();
        $result = ( new expWorkflowTranslationCheckAction( $port ) )->run( $this->instance(), array( 'mode' => 'full', '_user' => 7 ) );
        $this->assertSame( expQueueResult::DONE, $result->outcome );
        $this->assertSame( array( array( 'eng-GB', 'full', array( 'user_id' => 7 ) ), array( 'fre-FR', 'full', array( 'user_id' => 7 ) ) ), $port->approved );
    }

    public function testDefersBeforePublishing(): void
    {
        $port = $this->port( 2 );
        $result = ( new expWorkflowTranslationCheckAction( $port ) )->run( $this->instance(), array() );
        $this->assertSame( expQueueResult::DEFER, $result->outcome );
        $this->assertSame( 60, $result->seconds );
        $this->assertSame( array(), $port->approved );
    }

    public function testActiveJobIsNotQueuedTwice(): void
    {
        $port = $this->port( 3, array( 'eng-GB' ) );
        $result = ( new expWorkflowTranslationCheckAction( $port ) )->run( $this->instance(), array() );
        $this->assertSame( expQueueResult::DONE, $result->outcome );
        $this->assertSame( array( 'fre-FR' ), array_column( $port->approved, 0 ) );
    }

    public function testOneFailingLanguageDoesNotFailTheJob(): void
    {
        $port = $this->port( 3, array(), array( 'eng-GB' ) );
        $result = ( new expWorkflowTranslationCheckAction( $port ) )->run( $this->instance(), array() );
        $this->assertSame( expQueueResult::DONE, $result->outcome );
        $this->assertSame( array( 'fre-FR' ), array_column( $port->approved, 0 ) );
        $this->assertArrayHasKey( 'eng-GB', $result->data['failed'] );
    }

    public function testAllLanguagesFailingFailsTheJob(): void
    {
        $port = $this->port( 3, array(), array( 'eng-GB', 'fre-FR' ) );
        $result = ( new expWorkflowTranslationCheckAction( $port ) )->run( $this->instance(), array() );
        $this->assertSame( expQueueResult::FAIL, $result->outcome );
    }

    public function testExplicitLanguagesOverrideTheDefault(): void
    {
        $port = $this->port();
        ( new expWorkflowTranslationCheckAction( $port ) )->run( $this->instance(), array( 'languages' => array( 'esl-ES' ) ) );
        $this->assertSame( array( 'esl-ES' ), array_column( $port->approved, 0 ) );
    }

    public function testNewerPublishedVersionDoesNotDeferForever(): void
    {
        $port = $this->port( 5 );
        $result = ( new expWorkflowTranslationCheckAction( $port ) )->run( $this->instance(), array() );
        $this->assertSame( expQueueResult::DONE, $result->outcome );
        $this->assertSame( array(), $port->approved );
    }

    private function realPort( array $state, bool $active ): expWorkflowExpAiTranslationPort
    {
        return new class( $state, $active ) extends expWorkflowExpAiTranslationPort {
            private array $s;
            private bool $a;
            public function __construct( array $s, bool $a ) { $this->s = $s; $this->a = $a; }
            protected function state( $objectId, $language ) { return $this->s; }
            protected function jobActive( $uuid ) { return $this->a && $uuid !== ''; }
        };
    }

    public function testRealPortActiveJobNeedsSameVersionAndLiveJob(): void
    {
        $state = array( 'to_version' => 3, 'job_uuid' => 'j1', 'state' => 'queued' );
        $this->assertTrue( $this->realPort( $state, true )->hasActiveJob( 42, 'eng-GB', 3 ) );
        $this->assertFalse( $this->realPort( $state, true )->hasActiveJob( 42, 'eng-GB', 4 ) );
        $this->assertFalse( $this->realPort( $state, false )->hasActiveJob( 42, 'eng-GB', 3 ) );
        $this->assertFalse( $this->realPort( array(), true )->hasActiveJob( 42, 'eng-GB', 3 ) );
    }

    private function joinDefinition( bool $withJoin ): expWorkflowDefinition
    {
        $transitions = array( array( 'id' => 'approve', 'from' => 'wait', 'to' => 'done', 'by' => 'person' ) );
        if ( $withJoin )
            $transitions[] = array( 'id' => 'joined', 'from' => 'wait', 'to' => 'done', 'by' => 'join', 'languages' => array( 'fre-FR' ) );
        return new expWorkflowDefinition( array( 'identifier' => 'j', 'name' => 'J', 'start' => 'wait',
            'stages' => array( array( 'id' => 'wait', 'kind' => 'published' ), array( 'id' => 'done', 'kind' => 'closed' ) ),
            'transitions' => $transitions ) );
    }

    /** Scenario: One list for the round. D:add-workflow-translation-join/6 */
    public function testJoinLanguagesAreTheDefaultOnAStageWithAJoin(): void
    {
        $port = $this->port();
        $definition = $this->joinDefinition( true );
        $instance = $this->instance();
        $instance->stage = 'wait';
        ( new expWorkflowTranslationCheckAction( $port, static function () use ( $definition ) { return $definition; } ) )->run( $instance, array() );
        $this->assertSame( array( 'fre-FR' ), array_column( $port->approved, 0 ) );
    }

    public function testExplicitLanguagesBeatTheJoinLanguages(): void
    {
        $port = $this->port();
        $definition = $this->joinDefinition( true );
        $instance = $this->instance();
        $instance->stage = 'wait';
        ( new expWorkflowTranslationCheckAction( $port, static function () use ( $definition ) { return $definition; } ) )->run( $instance, array( 'languages' => array( 'esl-ES' ) ) );
        $this->assertSame( array( 'esl-ES' ), array_column( $port->approved, 0 ) );
    }

    public function testStageWithoutJoinKeepsTheObjectLanguages(): void
    {
        $port = $this->port();
        $definition = $this->joinDefinition( false );
        $instance = $this->instance();
        $instance->stage = 'wait';
        ( new expWorkflowTranslationCheckAction( $port, static function () use ( $definition ) { return $definition; } ) )->run( $instance, array() );
        $this->assertSame( array( 'eng-GB', 'fre-FR' ), array_column( $port->approved, 0 ) );
    }
}
