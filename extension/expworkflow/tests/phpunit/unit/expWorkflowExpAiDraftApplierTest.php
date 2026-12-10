<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

declare( strict_types=1 );

use PHPUnit\Framework\TestCase;

/**
 * The applier's decisions without the kernel: the kernel calls are replaced in a subclass.
 * D:add-workflow-integrations/5
 */
class expWorkflowExpAiDraftApplierTest extends TestCase
{
    private function applierThrowing( Throwable $e )
    {
        return new class( $e ) extends expWorkflowExpAiDraftApplier
        {
            private Throwable $e;
            public function __construct( Throwable $e ) { $this->e = $e; }
            protected function isDraft( $objectId, $version ) { return true; }
            protected function write( $objectId, $language, $target, $html, array $options ) { throw $this->e; }
        };
    }

    private function expectFailure( callable $call, string $class ): void
    {
        try
        {
            $call();
            $this->fail( 'expected a permanent failure' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( $class, $e->errorClass );
        }
    }

    private function applier( bool $draft, array $result = array( 'version' => 3, 'written' => array( 'body' ), 'errors' => array(), 'skipped' => array() ) )
    {
        return new class( $draft, $result ) extends expWorkflowExpAiDraftApplier
        {
            public $written = array();
            private bool $draft;
            private array $result;
            public function __construct( bool $draft, array $result ) { $this->draft = $draft; $this->result = $result; }
            protected function isDraft( $objectId, $version ) { return $this->draft; }
            protected function write( $objectId, $language, $target, $html, array $options )
            {
                $this->written[] = array( $objectId, $language, $target, $html, $options );
                return $this->result;
            }
        };
    }

    private function go( $applier, array $answer = array( 'text' => 'Hello' ), array $params = array() )
    {
        $job = new expQueueJob();
        $job->uuid = 'job-1';
        $stub = new class extends expQueueContext { public function __construct() {} public function heartbeat( $seconds = null ) { return true; } };
        $context = $stub;
        $params += array( 'object' => 7, 'version' => 3, 'language' => 'eng-GB', 'target_attribute' => 'body' );
        return $applier->apply( $job, $answer, $params, $context );
    }

    public function testWritesIntoTheInstancesVersion(): void
    {
        $applier = $this->applier( true );
        $this->go( $applier, array( 'text' => "One\n\nTwo <b>" ) );
        $this->assertSame( array( 7, 'eng-GB', 'body', '<p>One</p><p>Two &lt;b&gt;</p>' ), array_slice( $applier->written[0], 0, 4 ) );
        $this->assertSame( array( 'workflow', 'job-1', 3 ), array( $applier->written[0][4]['source'], $applier->written[0][4]['job_uuid'], $applier->written[0][4]['reuse_version'] ) );
    }

    public function testNoLongerADraftIsPermanent(): void
    {
        $applier = $this->applier( false );
        try
        {
            $this->go( $applier );
            $this->fail( 'expected a permanent failure' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'draft_gone', $e->errorClass );
        }
        $this->assertSame( array(), $applier->written );
    }

    public function testMissingParamsAndEmptyAnswerArePermanent(): void
    {
        foreach ( array( array( array( 'text' => 'x' ), array( 'target_attribute' => '' ), 'params' ), array( array( 'text' => ' ' ), array(), 'answer' ) ) as $case )
        {
            try
            {
                $this->go( $this->applier( true ), $case[0], $case[1] );
                $this->fail( 'expected a permanent failure' );
            }
            catch ( expQueuePermanentException $e )
            {
                $this->assertSame( $case[2], $e->errorClass );
            }
        }
    }

    public function testToHtmlKeepsMarkup(): void
    {
        $this->assertSame( '<p>a</p>', expWorkflowExpAiDraftApplier::toHtml( '<p>a</p>' ) );
        $this->assertSame( "<p>a<br>\nb</p>", expWorkflowExpAiDraftApplier::toHtml( "a\nb" ) );
    }

    public function testModelProviderAndSummaryArePassed(): void
    {
        $applier = $this->applier( true );
        $this->go( $applier, array( 'text' => 'x', 'model' => 'm1', 'provider' => 'p1' ) );
        $o = $applier->written[0][4];
        $this->assertSame( array( 'm1', 'p1', 'Workflow draft into body' ), array( $o['model'], $o['provider'], $o['prompt_summary'] ) );
    }

    public function testVersionMismatchIsPermanent(): void
    {
        $applier = $this->applier( true, array( 'version' => 4, 'written' => array( 'body' ), 'errors' => array(), 'skipped' => array() ) );
        $this->expectFailure( fn() => $this->go( $applier ), 'draft_gone' );
    }

    public function testAttributeNotWrittenIsPermanent(): void
    {
        $applier = $this->applier( true, array( 'version' => 3, 'written' => array(), 'errors' => array( 'body' => 'no such attribute' ), 'skipped' => array() ) );
        try
        {
            $this->go( $applier );
            $this->fail( 'expected a permanent failure' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'write', $e->errorClass );
            $this->assertStringContainsString( 'no such attribute', $e->getMessage() );
        }
    }

    public function testExpAiExceptionIsMappedToPermanent(): void
    {
        if ( !class_exists( 'expAiException' ) )
            eval( 'class expAiException extends Exception {}' );
        $applier = $this->applierThrowing( new expAiException( 'You may not edit object 7' ) );
        $this->expectFailure( fn() => $this->go( $applier ), 'write' );
    }

    public function testMissingObjectPathIsPermanent(): void
    {
        $applier = $this->applierThrowing( new expQueuePermanentException( 'object 7 does not exist', 'draft_gone' ) );
        $this->expectFailure( fn() => $this->go( $applier ), 'draft_gone' );
    }
}
