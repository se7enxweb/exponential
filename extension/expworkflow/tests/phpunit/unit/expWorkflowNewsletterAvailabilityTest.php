<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowfakenewsletterport.php';

/**
 * D:add-workflow-newsletter-send-action/2
 */
class expWorkflowNewsletterAvailabilityTest extends TestCase
{
    protected function tearDown(): void
    {
        expWorkflowNewsletter::$active = null;
        expWorkflowNewsletter::$extensions = null;
    }

    public function testForcedFalse(): void
    {
        expWorkflowNewsletter::$active = false;
        $this->assertFalse( expWorkflowNewsletter::available() );
    }

    public function testForcedTrue(): void
    {
        expWorkflowNewsletter::$active = true;
        $this->assertTrue( expWorkflowNewsletter::available() );
    }

    public function testInactiveExtension(): void
    {
        expWorkflowNewsletter::$extensions = array( 'expworkflow' );
        $this->assertFalse( expWorkflowNewsletter::available() );
    }

    public function testActiveButClassMissing(): void
    {
        if ( class_exists( 'CjwNewsletterEditionSend', false ) )
        {
            $this->markTestSkipped( 'the newsletter class is already loaded in this process' );
        }
        expWorkflowNewsletter::$extensions = array( 'cjw_newsletter' );
        if ( class_exists( 'CjwNewsletterEditionSend' ) )
        {
            $this->markTestSkipped( 'the root autoloader can load the newsletter class' );
        }
        $this->assertFalse( expWorkflowNewsletter::available() );
    }

    #[RunInSeparateProcess]
    public function testActiveWithClassesButOldApprovalFlow(): void
    {
        $this->standIns( false );
        expWorkflowNewsletter::$extensions = array( 'cjw_newsletter' );
        $this->assertFalse( expWorkflowNewsletter::available() );
    }

    #[RunInSeparateProcess]
    public function testActiveWithEverything(): void
    {
        $this->standIns( true );
        expWorkflowNewsletter::$extensions = array( 'cjw_newsletter' );
        $this->assertTrue( expWorkflowNewsletter::available() );
    }

    public function testFakePortRecordsCalls(): void
    {
        $port = new expWorkflowFakeNewsletterPort();
        $result = $port->send( array( 'list' => 3 ) );
        $this->assertSame( 11, $result['send_id'] );
        $this->assertSame( 'send', $port->calls[0][0] );
    }

    /** Stand-ins, only in a separate process: the real classes must not be declared here. */
    private function standIns( bool $withApproval ): void
    {
        if ( !class_exists( 'CjwNewsletterEditionSend', false ) )
        {
            eval( 'class CjwNewsletterEditionSend {}' );
        }
        if ( !class_exists( 'CjwNewsletterApprovalFlow', false ) )
        {
            eval( 'class CjwNewsletterApprovalFlow {' . ( $withApproval ? ' public static function approveByWorkflow() {}' : '' ) . ' }' );
        }
    }
}
