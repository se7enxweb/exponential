<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowfakenewsletterport.php';

/**
 * Validation and parameter fields. D:add-workflow-newsletter-send-action/3
 */
class expWorkflowNewsletterSendActionTest extends TestCase
{
    /** @var expWorkflowFakeNewsletterPort */
    protected $port;

    protected function setUp(): void
    {
        $this->port = new expWorkflowFakeNewsletterPort();
        $this->port->lists = array( 5 );
        $this->port->editions = array( 21 => 5, 22 => 6 );
        $this->port->segments = array( 31 => 5, 32 => 6 );
    }

    protected function action( bool $available = true ): expWorkflowNewsletterSendAction
    {
        return new expWorkflowNewsletterSendAction( $this->port, function () use ( $available ) { return $available; } );
    }

    protected function valid( array $over = array() ): array
    {
        return $over + array( 'list' => 5, 'source' => 'template', 'template' => 21 );
    }

    public function testValidParams(): void
    {
        self::assertNull( $this->action()->validate( $this->valid(), array() ) );
    }

    public function testUnavailableComesFirst(): void
    {
        self::assertSame( 'newsletter_unavailable', $this->action( false )->validate( array(), array() ) );
    }

    public function testListMissing(): void
    {
        self::assertSame( 'newsletter_list_missing', $this->action()->validate( array(), array() ) );
        self::assertSame( 'newsletter_list_missing', $this->action()->validate( $this->valid( array( 'list' => 0 ) ), array() ) );
        self::assertSame( 'newsletter_list_missing', $this->action()->validate( $this->valid( array( 'list' => -3 ) ), array() ) );
        self::assertSame( 'newsletter_list_missing', $this->action()->validate( $this->valid( array( 'list' => 'x' ) ), array() ) );
        self::assertSame( 'newsletter_list_missing', $this->action()->validate( $this->valid( array( 'list' => 99 ) ), array() ) );
    }

    public function testStringListIdAccepted(): void
    {
        self::assertNull( $this->action()->validate( $this->valid( array( 'list' => '5' ) ), array() ) );
    }

    public function testSourceInvalid(): void
    {
        self::assertSame( 'newsletter_source_invalid', $this->action()->validate( $this->valid( array( 'source' => 'other' ) ), array() ) );
    }

    public function testEmptySourceMeansTemplate(): void
    {
        self::assertNull( $this->action()->validate( array( 'list' => 5, 'template' => 21 ), array() ) );
        self::assertSame( 'newsletter_template_missing', $this->action()->validate( array( 'list' => 5 ), array() ) );
        self::assertSame( 'newsletter_template_missing', $this->action()->validate( array( 'list' => 5, 'source' => '', 'template' => 22 ), array() ) );
    }

    public function testTemplateOfAnotherList(): void
    {
        self::assertSame( 'newsletter_template_missing', $this->action()->validate( $this->valid( array( 'template' => 22 ) ), array() ) );
    }

    public function testContentSourceNeedsNoTemplate(): void
    {
        self::assertNull( $this->action()->validate( array( 'list' => 5, 'source' => 'content' ), array() ) );
    }

    public function testSegment(): void
    {
        self::assertNull( $this->action()->validate( $this->valid( array( 'segment' => 31 ) ), array() ) );
        self::assertSame( 'newsletter_segment_missing', $this->action()->validate( $this->valid( array( 'segment' => 32 ) ), array() ) );
        self::assertNull( $this->action()->validate( $this->valid( array( 'segment' => '' ) ), array() ) );
    }

    public static function delays(): array
    {
        return array(
            array( 0, true ), array( 10080, true ), array( '15', true ), array( '', true ), array( null, true ),
            array( 10081, false ), array( -1, false ), array( 'abc', false ), array( '1.5', false ), array( 1.5, false ),
        );
    }

    #[DataProvider( 'delays' )]
    public function testDelay( $delay, bool $ok ): void
    {
        $got = $this->action()->validate( $this->valid( array( 'delay_minutes' => $delay ) ), array() );
        self::assertSame( $ok ? null : 'newsletter_delay_invalid', $got );
    }

    public function testOrder(): void
    {
        $params = array( 'list' => 5, 'source' => 'x', 'segment' => 32, 'delay_minutes' => 'abc' );
        self::assertSame( 'newsletter_source_invalid', $this->action()->validate( $params, array() ) );
        $params['source'] = 'template';
        self::assertSame( 'newsletter_template_missing', $this->action()->validate( $params, array() ) );
        $params['source'] = 'content';
        self::assertSame( 'newsletter_segment_missing', $this->action()->validate( $params, array() ) );
        $params['segment'] = 31;
        self::assertSame( 'newsletter_delay_invalid', $this->action()->validate( $params, array() ) );
    }

    public function testWithoutPortAndAdapterUnavailable(): void
    {
        if ( class_exists( 'expWorkflowCjwNewsletterPort' ) )
            self::markTestSkipped( 'adapter exists' );
        $action = new expWorkflowNewsletterSendAction( null, function () { return true; } );
        self::assertSame( 'newsletter_unavailable', $action->validate( $this->valid(), array() ) );
    }

    public function testParameterFields(): void
    {
        $fields = $this->action()->parameterFields();
        $names = array_column( $fields, 'name' );
        self::assertSame( array( 'list', 'source', 'template', 'add_content', 'segment', 'delay_minutes' ), $names );
        $by = array_column( $fields, null, 'name' );
        self::assertSame( 'radio', $by['source']['type'] );
        self::assertSame( array( 'template', 'content' ), $by['source']['options'] );
        self::assertSame( 'checkbox', $by['add_content']['type'] );
        self::assertSame( array( 'yes' ), $by['add_content']['options'] );
    }

    public function testOutwardFlags(): void
    {
        $a = $this->action();
        self::assertTrue( $a->isOutward() );
        self::assertFalse( $a->isJob() );
        self::assertTrue( $a->sendsMail() );
        self::assertFalse( $a->repeatSafe() );
        self::assertSame( 'Send a newsletter', $a->label() );
        self::assertInstanceOf( expWorkflowOutwardAction::class, $a );
    }

    protected function outward( int $now = 1000 ): expWorkflowNewsletterSendAction
    {
        return new expWorkflowNewsletterSendAction( $this->port, function () { return true; }, function () use ( $now ) { return $now; },
            function ( $instance, $params ) { return 'Breaking, stage Live'; }, function () { return 14; } );
    }

    protected function instance(): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->id = 7;
        $i->objectId = 41;
        $i->version = 3;
        $i->stage = 'live';
        return $i;
    }

    protected function sends(): array
    {
        return array_values( array_filter( $this->port->calls, function ( $c ) { return $c[0] === 'send'; } ) );
    }

    public function testRecipientsIsTheList(): void
    {
        self::assertSame( array( 'list:5' ), $this->outward()->recipients( $this->instance(), $this->valid() ) );
    }

    public function testDeliverFromTemplateWithArticle(): void
    {
        $r = $this->outward()->deliver( $this->instance(), $this->valid( array( 'add_content' => 'yes', 'segment' => '31' ) ), 'list:5', expWorkflowDeliveryMode::live() );
        self::assertTrue( $r->isDelivered() );
        self::assertSame( 'send 11 of edition 21', $r->message() );
        $sends = $this->sends();
        self::assertCount( 1, $sends );
        self::assertSame( array(
            'list' => 5, 'source' => 'template', 'template' => 21, 'content_object' => 41, 'content_version' => 3,
            'add_content' => true, 'segment' => 31, 'scheduled' => 0, 'user' => 14, 'approval_label' => 'Breaking, stage Live',
        ), $sends[0][1][0] );
    }

    public function testDeliverContentSourceUsesInstanceVersion(): void
    {
        $this->outward()->deliver( $this->instance(), array( 'list' => 5, 'source' => 'content' ), 'list:5', expWorkflowDeliveryMode::live() );
        $req = $this->sends()[0][1][0];
        self::assertSame( 'content', $req['source'] );
        self::assertSame( 41, $req['content_object'] );
        self::assertSame( 3, $req['content_version'] );
        self::assertFalse( $req['add_content'] );
    }

    public function testDelayAndExplicitUser(): void
    {
        $this->outward( 1000 )->deliver( $this->instance(), $this->valid( array( 'delay_minutes' => '30', '_user' => 9 ) ), 'list:5', expWorkflowDeliveryMode::live() );
        $req = $this->sends()[0][1][0];
        self::assertSame( 1000 + 1800, $req['scheduled'] );
        self::assertSame( 9, $req['user'] );
    }

    public function testZeroDelayIsNow(): void
    {
        $this->outward()->deliver( $this->instance(), $this->valid( array( 'delay_minutes' => 0 ) ), 'list:5', expWorkflowDeliveryMode::live() );
        self::assertSame( 0, $this->sends()[0][1][0]['scheduled'] );
    }

    public function testRetryableErrorIsRethrown(): void
    {
        $this->port->throwOnSend = new expQueueRetryableException( 'not published', 60, 'newsletter_version_unpublished' );
        $this->expectException( expQueueRetryableException::class );
        $this->outward()->deliver( $this->instance(), array( 'list' => 5, 'source' => 'content' ), 'list:5', expWorkflowDeliveryMode::live() );
    }

    public function testPermanentErrorIsFailedDelivery(): void
    {
        $this->port->throwOnSend = new expQueuePermanentException( 'the template is gone', 'newsletter_template_missing' );
        $r = $this->outward()->deliver( $this->instance(), $this->valid(), 'list:5', expWorkflowDeliveryMode::live() );
        self::assertFalse( $r->isDelivered() );
        self::assertSame( 'the template is gone', $r->message() );
    }

    public function testRecipientOfAnotherListIsRefused(): void
    {
        $r = $this->outward()->deliver( $this->instance(), $this->valid(), 'list:6', expWorkflowDeliveryMode::live() );
        self::assertFalse( $r->isDelivered() );
        self::assertSame( array(), $this->sends() );
        $r = $this->outward()->deliver( $this->instance(), $this->valid(), 'user:3', expWorkflowDeliveryMode::live() );
        self::assertFalse( $r->isDelivered() );
        self::assertSame( array(), $this->sends() );
    }

    public function testTestModeSendsOnlyTestMailOfTemplate(): void
    {
        $r = $this->outward()->deliver( $this->instance(), $this->valid(), 'user:8', expWorkflowDeliveryMode::test() );
        self::assertTrue( $r->isDelivered() );
        self::assertSame( array(), $this->sends() );
        $mails = array_values( array_filter( $this->port->calls, function ( $c ) { return $c[0] === 'testMail'; } ) );
        self::assertSame( array( 21, 8 ), $mails[0][1] );
    }

    public function testTestModeContentSourceMailsTheInstanceObject(): void
    {
        $this->outward()->deliver( $this->instance(), array( 'list' => 5, 'source' => 'content' ), 'user:8', expWorkflowDeliveryMode::test() );
        $mails = array_values( array_filter( $this->port->calls, function ( $c ) { return $c[0] === 'testMail'; } ) );
        self::assertSame( array( 41, 8 ), $mails[0][1] );
    }

    public function testTestModeFailedTestMail(): void
    {
        $this->port->testMailResult = false;
        $r = $this->outward()->deliver( $this->instance(), $this->valid(), 'user:8', expWorkflowDeliveryMode::test() );
        self::assertFalse( $r->isDelivered() );
    }

    public function testTestModeWithListRecipientSendsNothing(): void
    {
        $r = $this->outward()->deliver( $this->instance(), $this->valid(), 'list:5', expWorkflowDeliveryMode::test() );
        self::assertTrue( $r->isDelivered() );
        self::assertSame( array(), $this->sends() );
        self::assertSame( array(), array_filter( $this->port->calls, function ( $c ) { return $c[0] === 'testMail'; } ) );
    }

    public function testPreviewDescribesWithScheduled(): void
    {
        $this->port->describeResult = array( 'list' => 'News', 'template' => 'Breaking' );
        $p = $this->outward( 500 )->preview( $this->instance(), $this->valid( array( 'delay_minutes' => 1 ) ), 'list:5' );
        self::assertSame( array( 'scheduled' => 560, 'list' => 'News', 'template' => 'Breaking' ), $p );
        self::assertSame( array(), $this->sends() );
    }

    public function testRunIsNeverTheOutwardPath(): void
    {
        try
        {
            $this->outward()->run( $this->instance(), $this->valid() );
            self::fail( 'run() must throw' );
        }
        catch ( expQueuePermanentException $e )
        {
            self::assertSame( 'not_outward_path', $e->errorClass );
        }
    }

    public function testAddContentFromEditorArray(): void
    {
        $this->outward()->deliver( $this->instance(), $this->valid( array( 'add_content' => array( 'yes' ) ) ), 'list:5', expWorkflowDeliveryMode::live() );
        self::assertTrue( $this->sends()[0][1][0]['add_content'] );
        $this->port->calls = array();
        $this->outward()->deliver( $this->instance(), $this->valid( array( 'add_content' => array() ) ), 'list:5', expWorkflowDeliveryMode::live() );
        self::assertFalse( $this->sends()[0][1][0]['add_content'] );
    }

    public function testInvalidParamsAreNotSent(): void
    {
        foreach ( array( array( 'list' => 0 ), array( 'delay_minutes' => 'abc' ), array( 'delay_minutes' => 99999 ), array( 'segment' => 'x' ) ) as $over )
        {
            $r = $this->outward()->deliver( $this->instance(), $this->valid( $over ), 'list:' . ( $over['list'] ?? 5 ), expWorkflowDeliveryMode::live() );
            self::assertFalse( $r->isDelivered() );
        }
        self::assertSame( array(), $this->sends() );
    }
}
