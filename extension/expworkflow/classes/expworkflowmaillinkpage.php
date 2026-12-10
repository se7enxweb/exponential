<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The page of expworkflow/approve/<token>: releases the session, asks expWorkflowMailLinkService and renders its
 * answer with an own small page layout. GET shows and writes nothing, POST with the button decides.
 * D:add-workflow-mail-approval-links/6, /7, /8
 */
class expWorkflowMailLinkPage
{
    const TEMPLATE = 'extension/expworkflow/design/admin4/templates/expworkflow/approve.tpl';
    const PAGELAYOUT = 'extension/expworkflow/design/admin4/templates/expworkflow/approve_pagelayout.tpl';
    const STYLESHEETS = array( 'design/admin4/stylesheets/components.css', 'extension/expworkflow/design/admin4/stylesheets/expworkflow.css' );
    const BUTTON = 'ConfirmButton';

    /** @var expWorkflowKernelMailLinkPorts */
    protected $ports;

    public function __construct( ?expWorkflowKernelMailLinkPorts $ports = null )
    {
        $this->ports = $ports ?: new expWorkflowKernelMailLinkPorts();
    }

    /**
     * The token is in the path: kept by no cache, sent to no other site, indexed by nobody. D:add-workflow-mail-approval-links/7
     * @return array name => value
     */
    public static function headers( $status )
    {
        $headers = array( 'Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer',
                          'X-Robots-Tag' => 'noindex', 'X-Content-Type-Options' => 'nosniff',
                          // The page has no script and no inline style; its stylesheets are same-origin.
                          'Content-Security-Policy' => "default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
                          'X-Frame-Options' => 'DENY' );
        if ( (int) $status === 429 )
            $headers['Retry-After'] = '60';
        return $headers;
    }

    /**
     * The client address for the rate limit: behind a trusted proxy the client, not the proxy. D:add-workflow-mail-approval-links/8
     * @return string
     */
    public static function requestAddress()
    {
        return self::clientAddress( class_exists( 'eZSys' ) ? eZSys::clientIP() : null, $_SERVER['REMOTE_ADDR'] ?? null );
    }

    /**
     * @param string|null $resolved eZSys::clientIP()
     * @param string|null $remote REMOTE_ADDR, used when nothing was resolved
     * @return string
     */
    public static function clientAddress( $resolved, $remote )
    {
        return is_string( $resolved ) && $resolved !== '' ? $resolved : ( is_string( $remote ) ? $remote : '' );
    }

    /** The request log reads the path at the end of the request; the token must not be in it. D:add-workflow-mail-approval-links/11 */
    public static function maskRequestUri()
    {
        $_SERVER['REQUEST_URI'] = '/expworkflow/approve/***';
    }

    /**
     * @param string $method the request method
     * @param string $token the view parameter
     * @param string $address the client address, for the rate limit only
     * @param array $post the posted fields
     * @return array `status`, `headers`, `body`
     */
    public function respond( $method, $token, $address, array $post )
    {
        // The visitor's own form token is read before the release; nothing else of the session is.
        $formToken = self::formToken();
        self::releaseSession();
        $token = is_string( $token ) ? $token : '';
        $comment = isset( $post['Comment'] ) && is_string( $post['Comment'] ) ? $post['Comment'] : '';
        $service = new expWorkflowMailLinkService( $this->ports );
        $answer = strtoupper( (string) $method ) === 'POST' && isset( $post[self::BUTTON] )
            ? $service->decide( $token, (string) $address, $comment )
            : $service->show( $token, (string) $address );
        return array( 'status' => (int) $answer['status'], 'headers' => self::headers( $answer['status'] ),
                      'body' => $this->render( $answer, $token, $answer['outcome'] === 'confirm' ? $comment : '', $formToken ) );
    }

    /**
     * Closes the session before anything else, so the link never uses or changes a signed-in session in the same
     * browser; nothing later in the request may open one again (no cookie is sent). D:add-workflow-mail-approval-links/6
     */
    public static function releaseSession()
    {
        if ( eZSession::hasStarted() )
            eZSession::stop();
        elseif ( session_status() === PHP_SESSION_ACTIVE )
            session_write_close();
        $GLOBALS['eZSiteBasics']['session-required'] = false;
        // What stays in memory after the close would be the signed-in user's data; the page reads none of it.
        $_SESSION = array();
    }

    /**
     * The ezformtoken field the kernel's check asks for on the POST, only when it would ask: a started session of a
     * registered user. It is the visitor's own token, not a link token. D:add-workflow-mail-approval-links/7
     * @return array|null `name`, `value`
     */
    protected static function formToken()
    {
        if ( !class_exists( 'ezxFormToken' ) || !ezxFormToken::isEnabled() || !eZSession::hasStarted() || !eZUser::isCurrentUserRegistered() )
            return null;
        // The field every check accepts, also with a custom field name.
        return array( 'name' => ezxFormToken::FORM_FIELD, 'value' => (string) ezxFormToken::getToken() );
    }

    protected function render( array $answer, $token, $comment, $formToken )
    {
        $tpl = eZTemplate::factory();
        $tpl->setVariable( 'answer', $answer );
        $tpl->setVariable( 'message', $answer['message'] === '' ? '' : (string) $this->ports->text( $answer['message'], $answer['args'] ) );
        // The engine's refusals are sentences of this context, like in the tab.
        $tpl->setVariable( 'error', $answer['error'] === '' ? '' : ezpI18n::tr( 'extension/expworkflow/error', $answer['error'] ) );
        $tpl->setVariable( 'page', $answer['page'] );
        $tpl->setVariable( 'comment', (string) $comment );
        $tpl->setVariable( 'form_token', $formToken ?: false );
        $action = '/expworkflow/approve/' . rawurlencode( $token );
        eZURI::transformURI( $action, false, null, false );
        $tpl->setVariable( 'action', $action );
        // Read from the extension, not through the design: the link's host may run any siteaccess and design.
        $root = eZSys::rootDir() . '/';
        $content = (string) $tpl->fetch( $root . self::TEMPLATE );
        $www = rtrim( (string) eZSys::wwwDir(), '/' ) . '/';
        $tpl->setVariable( 'stylesheets', array_map( static function ( $path ) use ( $www ) { return $www . $path; }, self::STYLESHEETS ) );
        $tpl->setVariable( 'language', eZLocale::instance()->httpLocaleCode() );
        $tpl->setVariable( 'title', ezpI18n::tr( 'extension/expworkflow', 'mail_link_title' ) );
        $tpl->setVariable( 'module_result', array( 'content' => $content ) );
        return (string) $tpl->fetch( $root . self::PAGELAYOUT );
    }
}
