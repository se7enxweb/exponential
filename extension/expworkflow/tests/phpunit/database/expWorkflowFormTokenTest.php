<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The tab's fire request is a POST over ezjscore/call: ezxFormToken::input() refuses it without a token for a
 * logged-in user and accepts it with the token in X-CSRF-Token.
 *
 * ezxFormToken needs a started session; the command line marks the session as not required
 * ($GLOBALS['eZSiteBasics']['session-required'], false in a script), so eZSession::start() would not start one.
 *
 * @group database
 */
class expWorkflowFormTokenTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    private $server;
    private $post;
    private $enabled;
    private $sessionRequired;

    protected function setUp(): void
    {
        parent::setUp();
        self::assertTrue( class_exists( 'ezxFormToken' ), 'ezformtoken must be active' );
        $this->server = $_SERVER;
        $this->post = $_POST;
        $this->enabled = ezxFormToken::isEnabled();
        ezxFormToken::setIsEnabled( true );
        ezxFormToken::reset();
        $this->sessionRequired = $GLOBALS['eZSiteBasics']['session-required'] ?? null;
        $GLOBALS['eZSiteBasics']['session-required'] = true;
        eZSession::start();
        self::assertTrue( eZSession::hasStarted(), 'ezxFormToken only protects a request with a started session' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = array( 'instance' => 'x', 'transition' => 'approve' );
        unset( $_SERVER['HTTP_X_CSRF_TOKEN'] );
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_POST = $this->post;
        ezxFormToken::setIsEnabled( $this->enabled );
        ezxFormToken::reset();
        eZSession::stop();
        if ( $this->sessionRequired === null )
            unset( $GLOBALS['eZSiteBasics']['session-required'] );
        else
            $GLOBALS['eZSiteBasics']['session-required'] = $this->sessionRequired;
        parent::tearDown();
    }

    private function uri(): eZURI
    {
        return new eZURI( '/ezjscore/call' );
    }

    /** Scenario: Request without token */
    public function testFireWithoutTokenIsRefused(): void
    {
        $this->expectException( Exception::class );
        ezxFormToken::input( $this->uri() );
    }

    public function testFireWithTheTokenInTheHeaderIsAccepted(): void
    {
        $_SERVER['HTTP_X_CSRF_TOKEN'] = ezxFormToken::getToken();
        self::assertNull( ezxFormToken::input( $this->uri() ) );
    }

    public function testFireWithAWrongTokenIsRefused(): void
    {
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'wrong';
        $this->expectException( Exception::class );
        ezxFormToken::input( $this->uri() );
    }
}
