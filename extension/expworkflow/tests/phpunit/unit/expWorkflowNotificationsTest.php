<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/**
 * expWorkflowNotifications without the kernel service: a recording sender replaces it, never the real service.
 * D:add-notification-channels/14
 */
class expWorkflowNotificationsTest extends TestCase
{
    private const TYPE_FILES = array(
        'expWorkflowTaskWaitingType' => 'expworkflowtaskwaitingtype',
        'expWorkflowRegistrationWaitingType' => 'expworkflowregistrationwaitingtype',
        'expWorkflowTimerExpiredType' => 'expworkflowtimerexpiredtype',
        'expWorkflowRequestRefusedType' => 'expworkflowrequestrefusedtype',
    );
    private const KNOWN_NAME = 'Zorro Quirinus';
    private const KNOWN_ADDRESS = 'zorro.quirinus@example.invalid';

    /** @var array[] */
    private $calls = array();

    protected function setUp(): void
    {
        $this->calls = array();
    }

    protected function tearDown(): void
    {
        expWorkflowNotifications::setInstanceForTest( null );
    }

    private function emitter( bool $available = true, bool $fail = false, ?bool $switch = false ): expWorkflowNotifications
    {
        return new expWorkflowNotifications( function ( $type, $recipients, $data, $options ) use ( $fail )
        {
            $this->calls[] = compact( 'type', 'recipients', 'data', 'options' );
            if ( $fail )
                throw new RuntimeException( 'boom' );
        }, $available, $switch );
    }

    private function instance( string $operation = 'publish' ): expWorkflowInstance
    {
        $instance = new expWorkflowInstance();
        $instance->id = 7;
        $instance->objectId = 55;
        $instance->operation = $operation;
        return $instance;
    }

    public function testUnavailableReturnsAtOnce(): void
    {
        $emitter = $this->emitter( false );
        self::assertFalse( $emitter->available() );
        $emitter->taskOpened( $this->instance(), array( 3, 4 ), 9 );
        $emitter->timerExpired( $this->instance(), array( 3 ), 1 );
        $emitter->gateRefused( 'delete', array( 55 ), 3, 2 );
        $emitter->submitted( $this->instance(), $this->reviewDefinition(), null, 3 );
        self::assertSame( array(), $this->calls );
    }

    public function testInstanceCanBeReplaced(): void
    {
        $emitter = $this->emitter();
        expWorkflowNotifications::setInstanceForTest( $emitter );
        self::assertSame( $emitter, expWorkflowNotifications::instance() );
        expWorkflowNotifications::setInstanceForTest( null );
        self::assertNotSame( $emitter, expWorkflowNotifications::instance() );
    }

    public function testTaskOpenedEmitsOncePerItemWithReference(): void
    {
        $this->emitter()->taskOpened( $this->instance(), array( 3, 4, 3, 0 ), 9 );
        self::assertCount( 1, $this->calls );
        $call = $this->calls[0];
        self::assertSame( 'workflow.task_waiting', $call['type'] );
        self::assertSame( array( 3, 4 ), $call['recipients'] );
        self::assertSame( 'task:9', $call['options']['eventKey'] );
        self::assertSame( 'instance:7', $call['options']['reference'] );
        self::assertSame( 55, $call['options']['contentObjectId'] );
        self::assertSame( 'expworkflow', $call['options']['source'] );
        self::assertSame( 2, $call['data']['count'] );
    }

    public function testRegistrationHasNoContentObject(): void
    {
        $this->emitter()->taskOpened( $this->instance( 'register' ), array( 3 ), 9 );
        self::assertSame( 'workflow.registration_waiting', $this->calls[0]['type'] );
        self::assertSame( 0, $this->calls[0]['options']['contentObjectId'] );
        self::assertSame( 0, $this->calls[0]['data']['object'] );
    }

    public function testTimerAndGateEvents(): void
    {
        $emitter = $this->emitter();
        $emitter->timerExpired( $this->instance(), array( 3 ), 12 );
        $emitter->gateRefused( 'delete', array( 55, 56 ), 3, 2 );
        self::assertSame( 'workflow.timer_expired', $this->calls[0]['type'] );
        self::assertSame( 'timer:12', $this->calls[0]['options']['eventKey'] );
        self::assertSame( 'workflow.request_refused', $this->calls[1]['type'] );
        self::assertSame( array( 3 ), $this->calls[1]['recipients'] );
        self::assertSame( 'refused:2', $this->calls[1]['options']['eventKey'] );
        self::assertSame( 55, $this->calls[1]['options']['contentObjectId'] );
    }

    public function testNoRecipientsEmitsNothing(): void
    {
        $this->emitter()->taskOpened( $this->instance(), array(), 9 );
        self::assertSame( array(), $this->calls );
    }

    public function testOutwardFlagFollowsSwitch(): void
    {
        $this->emitter( true, false, true )->taskOpened( $this->instance(), array( 3 ), 9 );
        $this->emitter( true, false, false )->taskOpened( $this->instance(), array( 3 ), 9 );
        self::assertTrue( $this->calls[0]['options']['outward'] );
        self::assertFalse( $this->calls[1]['options']['outward'] );
    }

    public function testBulkScopeTurnsGuardAndFlagOff(): void
    {
        expWorkflowBulk::during( 'test scope', function ()
        {
            self::assertFalse( expWorkflowNotifications::outwardAllowed( true, array(), array(), array() ) );
            $this->emitter( true, false, true )->taskOpened( $this->instance(), array( 3 ), 9 );
        } );
        self::assertFalse( $this->calls[0]['options']['outward'] );
        self::assertTrue( expWorkflowNotifications::outwardAllowed( true, array(), array(), array() ) );
    }

    public function testFailureIsSwallowed(): void
    {
        $this->emitter( true, true )->taskOpened( $this->instance(), array( 3 ), 9 );
        $this->emitter( true, true )->gateRefused( 'delete', array( 1 ), 3, 2 );
        self::assertCount( 2, $this->calls );
    }

    /** @return array[] switch, argv, scripts, allowed */
    public static function guardTable(): array
    {
        return array(
            'switch off' => array( false, array( 'index.php' ), array(), false ),
            'switch off, bulk script' => array( false, array( '/x/ezpm.php' ), array( 'ezpm.php' ), false ),
            'switch on, web' => array( true, array(), array( 'ezpm.php' ), true ),
            'switch on, other cli script' => array( true, array( '/x/runcronjobs.php' ), array( 'ezpm.php' ), true ),
            'switch on, bulk script' => array( true, array( '/x/ezpm.php' ), array( 'ezpm.php' ), false ),
            'switch on, no list' => array( true, array( '/x/ezpm.php' ), array(), true ),
        );
    }

    /**
     * @dataProvider guardTable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'guardTable' )]
    public function testGuardTruthTable( bool $switch, array $argv, array $scripts, bool $allowed ): void
    {
        self::assertSame( $allowed, expWorkflowNotifications::outwardAllowed( $switch, $argv, $scripts, array() ) );
    }

    public function testGuardWithoutKernelIsOff(): void
    {
        if ( class_exists( 'eZINI', false ) )
            self::markTestSkipped( 'a kernel is loaded' );
        self::assertFalse( expWorkflowNotifications::outwardAllowed() );
    }

    private function loadTypes(): void
    {
        if ( !class_exists( 'expUserNotificationBaseType' ) || !class_exists( 'ezpI18n' ) )
            self::markTestSkipped( 'the kernel notification base type is missing' );
        foreach ( self::TYPE_FILES as $class => $file )
        {
            if ( !class_exists( $class, false ) )
                require_once dirname( __DIR__, 3 ) . '/classes/notifications/' . $file . '.php';
        }
    }

    public function testTypesExtendTheBaseType(): void
    {
        $this->loadTypes();
        foreach ( array_keys( self::TYPE_FILES ) as $class )
        {
            self::assertInstanceOf( 'expUserNotificationBaseType', new $class() );
            self::assertNotSame( '', ( new $class() )->label() );
        }
    }

    /** M1: the feed and the mail drop a path without the leading slash, so every type must give a local path. */
    public function testEveryTypeGivesAPathTheFeedKeeps(): void
    {
        if ( !class_exists( 'expUserNotificationFeed' ) || !class_exists( 'expUserNotificationView' ) )
            self::markTestSkipped( 'the kernel notification classes are missing' );
        $this->loadTypes();
        $view = ( new ReflectionClass( 'expUserNotificationView' ) )->newInstanceWithoutConstructor();
        foreach ( array_keys( self::TYPE_FILES ) as $class )
        {
            $url = ( new $class() )->url( null, $view );
            self::assertSame( '/expworkflow/dashboard', $url, $class );
            self::assertSame( $url, expUserNotificationFeed::localURL( $url ), $class . ': the feed keeps the link' );
        }
    }

    /** The event as the kernel hands it to outwardText(). */
    private function kernelEvent( string $type, array $recipients, array $data ): array
    {
        if ( !class_exists( 'expUserNotificationMessage' ) || !class_exists( 'expUserNotificationOutward' ) )
            self::markTestSkipped( 'the kernel notification classes are missing' );
        $message = new expUserNotificationMessage( $type, $recipients, $data, array( 'source' => 'expworkflow', 'reference' => 'instance:7' ), array( 'chat' ) );
        $event = expUserNotificationOutward::event( $message );
        $event['adminUrl'] = 'https://admin.example.invalid/';
        return $event;
    }

    public function testOutwardTextsNameNobody(): void
    {
        $this->loadTypes();
        $data = array( 'instance' => 7, 'count' => 2, 'process' => 4, 'object' => 55, 'objects' => array( 55, 56 ),
                       'operation' => 'delete', 'name' => self::KNOWN_NAME, 'login' => 'zorro', 'title' => self::KNOWN_NAME,
                       'email' => self::KNOWN_ADDRESS );
        foreach ( array( 'expWorkflowTaskWaitingType' => 'workflow.task_waiting', 'expWorkflowRegistrationWaitingType' => 'workflow.registration_waiting',
                         'expWorkflowTimerExpiredType' => 'workflow.timer_expired', 'expWorkflowRequestRefusedType' => 'workflow.request_refused' ) as $class => $type )
        {
            $text = ( new $class() )->outwardText( $this->kernelEvent( $type, array( 3, 4 ), $data ) );
            self::assertNotSame( '', $text, $class );
            foreach ( array( self::KNOWN_NAME, 'zorro', self::KNOWN_ADDRESS ) as $secret )
                self::assertStringNotContainsString( $secret, $text, $class );
            self::assertStringContainsString( 'https://admin.example.invalid/expworkflow/dashboard', $text, $class );
            self::assertStringNotContainsString( '//expworkflow', $text, $class );
        }
    }

    public function testWaitingTextCarriesCountAndInstance(): void
    {
        $this->loadTypes();
        $text = ( new expWorkflowTaskWaitingType() )->outwardText( $this->kernelEvent( 'workflow.task_waiting', array( 3, 4 ), array( 'instance' => 7, 'count' => 5 ) ) );
        self::assertStringContainsString( 'waits for 2 people', $text );
        self::assertStringContainsString( 'instance 7', $text );
    }

    public function testRefusedTextCarriesProcessAndObjectCount(): void
    {
        $this->loadTypes();
        $text = ( new expWorkflowRequestRefusedType() )->outwardText( $this->kernelEvent( 'workflow.request_refused', array( 3 ), array( 'process' => 4, 'count' => 2 ) ) );
        self::assertStringContainsString( 'process 4', $text );
        self::assertStringContainsString( '2 objects', $text );
    }

    public function testEmitterPutsInstanceAndCountIntoData(): void
    {
        $emitter = $this->emitter();
        $emitter->taskOpened( $this->instance(), array( 3, 4 ), 9 );
        $emitter->gateRefused( 'delete', array( 55, 56 ), 3, 2 );
        self::assertSame( 7, $this->calls[0]['data']['instance'] );
        self::assertSame( 2, $this->calls[1]['data']['process'] );
        self::assertSame( 2, $this->calls[1]['data']['count'] );
    }

    private function reviewDefinition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_submit', 'name' => 'Submit', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'In review', 'kind' => 'waiting' ),
            ),
            'transitions' => array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ) ),
        ) );
    }

    /** Scenario: Article sent into review (emitter side): one event for the author, who is notified although he is the actor. D:fix-workflow-browser-findings/5 */
    public function testSubmittedEmitsOneNoticeForTheActor(): void
    {
        $instance = $this->instance();
        $instance->stage = 'review';
        $instance->modified = 1000;
        $this->emitter()->submitted( $instance, $this->reviewDefinition(), null, 3 );
        self::assertCount( 1, $this->calls );
        $call = $this->calls[0];
        self::assertSame( 'workflow.submitted', $call['type'] );
        self::assertSame( array( 3 ), $call['recipients'] );
        self::assertTrue( $call['options']['notifyActor'] );
        self::assertSame( 'submitted:7:review:1000', $call['options']['eventKey'] );
        self::assertSame( 'instance:7', $call['options']['reference'] );
        self::assertSame( 55, $call['options']['contentObjectId'] );
        self::assertSame( 7, $call['data']['instance'] );
        self::assertSame( 55, $call['data']['object'] );
        self::assertSame( 'In review', $call['data']['stage'] );
    }

    /** Scenario: a second submit of the same stage gets its own key (draft, review, draft, review). */
    public function testSecondSubmitGetsAnotherEventKey(): void
    {
        $instance = $this->instance();
        $instance->stage = 'review';
        $instance->modified = 1000;
        $this->emitter()->submitted( $instance, $this->reviewDefinition(), null, 3 );
        $instance->modified = 1007;
        $this->emitter()->submitted( $instance, $this->reviewDefinition(), null, 3 );
        self::assertCount( 2, $this->calls );
        self::assertNotSame( $this->calls[0]['options']['eventKey'], $this->calls[1]['options']['eventKey'] );
    }

    public function testSubmittedWithoutUserOrWithFailingSenderDoesNotThrow(): void
    {
        $instance = $this->instance();
        $instance->stage = 'review';
        $this->emitter()->submitted( $instance, $this->reviewDefinition(), null, 0 );
        self::assertSame( array(), $this->calls );
        $this->emitter( true, true )->submitted( $instance, $this->reviewDefinition(), null, 3 );
        self::assertCount( 1, $this->calls );
    }

    private function submittedType(): expWorkflowSubmittedType
    {
        $this->loadTypes();
        require_once dirname( __DIR__, 3 ) . '/classes/notifications/expworkflowsubmittedtype.php';
        return new expWorkflowSubmittedType();
    }

    public function testSubmittedTypeNamesContentAndStageAndLinksToTheTab(): void
    {
        $type = $this->submittedType();
        self::assertInstanceOf( 'expUserNotificationBaseType', $type );
        $view = new expUserNotificationView( 3, static function () { return 'readable'; }, static function () { return 'Workflow test article'; } );
        $notification = new class( array( 'instance' => 7, 'object' => 55, 'stage' => 'In review', 'node' => 88 ) ) {
            private $data;
            public function __construct( $data ) { $this->data = $data; }
            public function dataArray() { return $this->data; }
        };
        $text = $type->text( $notification, $view );
        self::assertStringContainsString( 'Workflow test article', $text );
        self::assertStringContainsString( 'In review', $text );
        self::assertSame( '/content/view/full/88#workflow', $type->url( $notification, $view ) );
        $none = new class { public function dataArray() { return array( 'instance' => 7, 'object' => 55, 'stage' => 'In review' ); } };
        self::assertSame( '', $type->url( $none, $view ) );
    }

    public function testSubmittedTypeIsRegisteredForTheBrowserChannelOnly(): void
    {
        $ini = file_get_contents( dirname( __DIR__, 3 ) . '/settings/usernotification.ini.append.php' );
        self::assertStringContainsString( 'List[]=workflow.submitted', $ini );
        self::assertStringContainsString( "[Type_workflow.submitted]\nClass=expWorkflowSubmittedType", $ini );
        self::assertMatchesRegularExpression( '/^Channels\[workflow\.submitted\]=browser$/m', $ini );
    }
}
