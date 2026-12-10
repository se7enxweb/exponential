<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expai.draft with fakes for the request port and the content reader. D:add-workflow-integrations/5
 */
use PHPUnit\Framework\TestCase;

class expWorkflowExpAiDraftActionTest extends TestCase
{
    private function port(): object
    {
        return new class implements expWorkflowExpAiRequestPort {
            public $calls = array();
            public function request( $alias, array $request, array $options )
            {
                $this->calls[] = array( $alias, $request, $options );
                return 'ai-job-1';
            }
        };
    }

    private function reader( array $texts, string $first = 'body' ): expWorkflowDraftReader
    {
        return new class( $texts, $first ) implements expWorkflowDraftReader {
            private array $texts;
            private string $first;
            public function __construct( array $texts, string $first ) { $this->texts = $texts; $this->first = $first; }
            public function text( expWorkflowInstance $instance, $attribute ) { return $this->texts[$attribute] ?? null; }
            public function firstXmlTextAttribute( expWorkflowInstance $instance, $exclude ) { return $this->first; }
        };
    }

    private function instance(): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'inst-1';
        $i->objectId = 42;
        $i->version = 3;
        $i->language = 'ger-DE';
        return $i;
    }

    public function testDraftFromTheIntro(): void
    {
        $port = $this->port();
        $action = new expWorkflowExpAiDraftAction( $port, $this->reader( array( 'intro' => 'Write about bees' ) ) );
        $result = $action->run( $this->instance(), array( 'prompt_attribute' => 'intro', 'max_tokens' => 500, '_job_uuid' => 'job-9', '_user' => 14 ) );
        $this->assertSame( array( 'follow' => 'ai-job-1' ), $result );
        list( $alias, $request, $options ) = $port->calls[0];
        $this->assertSame( 'default', $alias );
        $last = end( $request['messages'] );
        $this->assertSame( array( 'user', 'Write about bees' ), array( $last['role'], $last['content'] ) );
        $this->assertSame( 500, $request['max_tokens'] );
        $this->assertSame( 'expworkflow_draft', $options['apply'] );
        $this->assertSame( 'workflow.draft', $options['purpose'] );
        $this->assertSame( array( 'instance' => 'inst-1', 'object' => 42, 'version' => 3, 'language' => 'ger-DE', 'target_attribute' => 'body' ),
            $options['apply_params'] );
        $this->assertSame( array( 42 ), $options['objects'] );
        $this->assertSame( 'expwf-draft:job-9', $options['idempotency_key'] );
        $this->assertSame( 14, $options['user_id'] );
    }

    public function testLiteralPromptAndExplicitTarget(): void
    {
        $port = $this->port();
        $action = new expWorkflowExpAiDraftAction( $port, $this->reader( array() ) );
        $action->run( $this->instance(), array( 'prompt' => 'Hello', 'target_attribute' => 'text', 'alias' => 'fast', '_job_uuid' => 'j' ) );
        $this->assertSame( 'fast', $port->calls[0][0] );
        $this->assertSame( 'text', $port->calls[0][2]['apply_params']['target_attribute'] );
        $this->assertNull( $port->calls[0][2]['user_id'] );
    }

    public function testEmptyPromptIsPermanent(): void
    {
        $action = new expWorkflowExpAiDraftAction( $this->port(), $this->reader( array( 'intro' => '  ' ) ) );
        try
        {
            $action->run( $this->instance(), array( 'prompt_attribute' => 'intro' ) );
            $this->fail( 'expected exception' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'expai_no_prompt', $e->errorClass );
        }
    }

    public function testMissingJobUuidIsPermanent(): void
    {
        $port = $this->port();
        $action = new expWorkflowExpAiDraftAction( $port, $this->reader( array( 'intro' => 'x' ) ) );
        try
        {
            $action->run( $this->instance(), array( 'prompt_attribute' => 'intro' ) );
            $this->fail( 'expected exception' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'expai_no_job', $e->errorClass );
        }
        $this->assertSame( array(), $port->calls );
    }

    public function testNoTargetIsPermanent(): void
    {
        $port = $this->port();
        $action = new expWorkflowExpAiDraftAction( $port, $this->reader( array( 'intro' => 'x' ), '' ) );
        try
        {
            $action->run( $this->instance(), array( 'prompt_attribute' => 'intro', '_job_uuid' => 'j' ) );
            $this->fail( 'expected exception' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'expai_no_target', $e->errorClass );
        }
        $this->assertSame( array(), $port->calls );
    }

    public function testValidateNeedsAPrompt(): void
    {
        if ( !class_exists( 'expAiQueue', false ) )
            eval( 'class expAiQueue { public static function available() { return true; } }' );
        $action = new expWorkflowExpAiDraftAction();
        $this->assertSame( 'expai_no_prompt', $action->validate( array(), array() ) );
        $this->assertSame( 'expai_no_prompt', $action->validate( array( 'prompt' => ' ' ), array() ) );
        $this->assertNull( $action->validate( array( 'prompt_attribute' => 'intro' ), array() ) );
        $this->assertNull( $action->validate( array( 'prompt' => 'Hi' ), array() ) );
    }
}
