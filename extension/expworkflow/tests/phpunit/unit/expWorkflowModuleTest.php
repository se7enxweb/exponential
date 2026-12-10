<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowModuleTest extends TestCase
{
    private function loadModule(): array
    {
        $FunctionList = array();
        $ViewList = array();
        include dirname( __DIR__, 3 ) . '/modules/expworkflow/module.php';
        return $FunctionList;
    }

    public function testModuleDefinesTransitionStartAndDesign(): void
    {
        $functions = $this->loadModule();
        $this->assertSame( array( 'cancel', 'dashboard', 'design', 'hooks', 'start', 'transition' ), $this->sorted( array_keys( $functions ) ) );
        $this->assertSame( array( 'Class', 'Section', 'Subtree', 'Workflow' ), $this->sorted( array_keys( $functions['cancel'] ) ) );
        $this->assertSame( $functions['start'], $functions['cancel'], 'cancel has the same value lists as start' );
        $this->assertSame( array( 'Class', 'Section', 'Subtree', 'Workflow' ), $this->sorted( array_keys( $functions['dashboard'] ) ) );
        $this->assertSame( array( 'Class', 'Section', 'Subtree', 'Transition', 'Workflow' ), $this->sorted( array_keys( $functions['transition'] ) ) );
        $this->assertSame( array( 'Class', 'Section', 'Subtree', 'Workflow' ), $this->sorted( array_keys( $functions['start'] ) ) );
    }

    public function testDesignViewsBelongToTheDesignFunction(): void
    {
        $functions = $this->loadModule();
        $this->assertSame( array(), $functions['design'] );
        $ViewList = array();
        $FunctionList = array();
        include dirname( __DIR__, 3 ) . '/modules/expworkflow/module.php';
        $this->assertSame( array( 'approve', 'callback', 'dashboard', 'edit', 'hooks', 'hooksedit', 'hookslog', 'hookstest', 'list', 'overview', 'revieweredit' ), $this->sorted( array_keys( $ViewList ) ) );
        $this->assertArrayNotHasKey( 'functions', $ViewList['revieweredit'], 'the reviewer edit has no policy of its own' );
        $this->assertSame( array( 'InstanceUuid' ), $ViewList['revieweredit']['params'] );
        $this->assertSame( array( 'dashboard' ), $ViewList['dashboard']['functions'] );
        $this->assertSame( 'ezsetupnavigationpart', $ViewList['dashboard']['default_navigation_part'] );
        $this->assertFileExists( dirname( __DIR__, 3 ) . '/modules/expworkflow/dashboard.php' );
        foreach ( array( 'hooks', 'hooksedit', 'hookslog', 'hookstest' ) as $name )
        {
            $this->assertSame( array( 'hooks' ), $ViewList[$name]['functions'], $name );
            $this->assertSame( 'ezsetupnavigationpart', $ViewList[$name]['default_navigation_part'], $name );
            $this->assertSame( $name . '.php', $ViewList[$name]['script'], $name );
            $this->assertFileExists( dirname( __DIR__, 3 ) . '/modules/expworkflow/' . $name . '.php', $name );
        }
        unset( $ViewList['approve'], $ViewList['callback'], $ViewList['revieweredit'], $ViewList['dashboard'], $ViewList['hooks'], $ViewList['hooksedit'], $ViewList['hookslog'], $ViewList['hookstest'] );
        foreach ( $ViewList as $name => $view )
        {
            $this->assertSame( array( 'design' ), $view['functions'], $name );
            $this->assertSame( 'ezsetupnavigationpart', $view['default_navigation_part'], $name );
            $this->assertFileExists( dirname( __DIR__, 3 ) . '/modules/expworkflow/' . $view['script'], $name );
        }
    }

    /** The page of a mail approval link: no policy, the signed token is the permission. D:add-workflow-mail-approval-links/7 */
    public function testApproveViewIsPublicAndTakesTheToken(): void
    {
        $ViewList = array();
        $FunctionList = array();
        include dirname( __DIR__, 3 ) . '/modules/expworkflow/module.php';
        $this->assertArrayNotHasKey( 'functions', $ViewList['approve'] );
        $this->assertSame( array( 'Token' ), $ViewList['approve']['params'] );
        $this->assertSame( 'approve.php', $ViewList['approve']['script'] );
        $this->assertFileExists( dirname( __DIR__, 3 ) . '/modules/expworkflow/approve.php' );
        $ini = (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/site.ini.append.php' );
        $this->assertStringContainsString( 'AnonymousAccessList[]=expworkflow/approve', $ini );
        $this->assertStringContainsString( 'PolicyOmitList[]=expworkflow/approve', $ini );
    }

    /** The endpoint of an external system's callback: no policy, no function, the uuid is the only parameter. D:add-workflow-inbound-callbacks/6 */
    public function testCallbackViewIsPublicAndTakesTheInstanceUuid(): void
    {
        $ViewList = array();
        $FunctionList = array();
        include dirname( __DIR__, 3 ) . '/modules/expworkflow/module.php';
        $this->assertArrayNotHasKey( 'functions', $ViewList['callback'] );
        $this->assertSame( array( 'InstanceUuid' ), $ViewList['callback']['params'] );
        $this->assertSame( 'callback.php', $ViewList['callback']['script'] );
        $this->assertFileExists( dirname( __DIR__, 3 ) . '/modules/expworkflow/callback.php' );
        $ini = (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/site.ini.append.php' );
        $this->assertStringContainsString( 'AnonymousAccessList[]=expworkflow/callback', $ini );
        $this->assertStringContainsString( 'PolicyOmitList[]=expworkflow/callback', $ini );
        $this->assertStringContainsString( 'expworkflow/callback', (string) file_get_contents( dirname( __DIR__, 3 ) . '/modules/expworkflow/module.php' ), 'the doc block names the view' );
    }

    /** Debug off and session released before anything is read; ends with cleanExit(). D:add-workflow-inbound-callbacks/6 */
    public function testCallbackViewWiring(): void
    {
        $code = preg_replace( '#/\*.*?\*/|//[^\n]*#s', '', (string) file_get_contents( dirname( __DIR__, 3 ) . '/modules/expworkflow/callback.php' ) );
        $this->assertMatchesRegularExpression( "/debug-enabled' => false.*releaseSession\(\).*->serve\(.*cleanExit\(/s", $code );
        $this->assertStringNotContainsString( 'eZUser::', $code );
        $this->assertStringNotContainsString( 'Allow', $code, 'no Allow header: a refusal must not differ' );
    }

    /** Scenario: headers of the answers. D:add-workflow-inbound-callbacks/6 */
    public function testCallbackPageHeaders(): void
    {
        foreach ( array( 200, 401, 404, 409, 500 ) as $status )
        {
            $headers = expWorkflowCallbackPage::headers( $status );
            $this->assertSame( 'no-store', $headers['Cache-Control'] );
            $this->assertSame( 'application/json', $headers['Content-Type'] );
            $this->assertSame( 'nosniff', $headers['X-Content-Type-Options'] );
            $this->assertArrayNotHasKey( 'Retry-After', $headers );
            $this->assertArrayNotHasKey( 'Allow', $headers );
        }
        $this->assertSame( '60', expWorkflowCallbackPage::headers( 429 )['Retry-After'] );
    }

    public function testCallbackPageReadsOnlyTheSignedHeaders(): void
    {
        $headers = expWorkflowCallbackPage::requestHeaders( array( 'HTTP_X_EXPWORKFLOW_TIMESTAMP' => '17', 'HTTP_X_EXPWORKFLOW_SIGNATURE' => 'sha256=ab',
            'HTTP_COOKIE' => 'x', 'HTTP_X_EXPWORKFLOW_REQUEST_ID' => 'r-1' ) );
        $this->assertSame( array( 'x-expworkflow-timestamp' => '17', 'x-expworkflow-signature' => 'sha256=ab', 'x-expworkflow-request-id' => 'r-1' ), $headers );
    }

    /** The client address is the client's: only address characters stay, and not many. D:add-workflow-inbound-callbacks/9 */
    public function testCleanAddressBeforeTheLog(): void
    {
        $this->assertSame( '203.0.113.7', expWorkflowKernelCallbackPorts::cleanAddress( '203.0.113.7' ) );
        $this->assertSame( '2001:db8::1', expWorkflowKernelCallbackPorts::cleanAddress( '2001:db8::1' ) );
        $this->assertDoesNotMatchRegularExpression( '/[\r\n ]/', expWorkflowKernelCallbackPorts::cleanAddress( "1.2.3.4\r\nstatus=200 reason=x" ) );
        $this->assertLessThanOrEqual( 45, strlen( expWorkflowKernelCallbackPorts::cleanAddress( str_repeat( '1', 500 ) ) ) );
    }

    /** A port that throws gives the fixed 500; the log gets the class, never the message. D:add-workflow-inbound-callbacks/6 */
    public function testPortFailureGivesAFixedAnswer(): void
    {
        $ports = new class implements expWorkflowCallbackPorts {
            public $logged = array();
            public function enabled() { throw new RuntimeException( 'secret detail' ); }
            public function tokenKey() { return null; }
            public function clockSkew() { return 300; }
            public function maxBodyBytes() { return 10; }
            public function allowAddress( $address ) { return true; }
            public function instanceFailuresExceeded( $uuid ) { return false; }
            public function recordInstanceFailure( $uuid ) {}
            public function instance( $uuid ) { return null; }
            public function definition( expWorkflowInstance $instance ) { return null; }
            public function hook( $name ) { return null; }
            public function secret( $ref ) { return null; }
            public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, array $options ) { throw new LogicException(); }
            public function log( $status, $reason, $address, $instanceUuid ) {}
            public function logError( $address, Throwable $e ) { $this->logged[] = get_class( $e ); }
        };
        $answer = ( new expWorkflowCallbackPage( $ports ) )->respond( 'POST', '203.0.113.7', array(), '{}', 'abc', 1000 );
        $this->assertSame( 500, $answer['status'] );
        $this->assertSame( '{"error":"server_error"}', $answer['body'] );
        $this->assertStringNotContainsString( 'secret detail', $answer['body'] );
        $this->assertSame( array( 'RuntimeException' ), $ports->logged );
    }

    /** A port read before the service (body limit) that throws also gives the fixed 500. D:add-workflow-inbound-callbacks/6 */
    public function testFailureWhileReadingTheRequestGivesAFixedAnswer(): void
    {
        $ports = new class implements expWorkflowCallbackPorts {
            public $logged = array();
            public function enabled() { return true; }
            public function tokenKey() { return null; }
            public function clockSkew() { return 300; }
            public function maxBodyBytes() { throw new RuntimeException( 'secret detail' ); }
            public function allowAddress( $address ) { return true; }
            public function instanceFailuresExceeded( $uuid ) { return false; }
            public function recordInstanceFailure( $uuid ) {}
            public function instance( $uuid ) { return null; }
            public function definition( expWorkflowInstance $instance ) { return null; }
            public function hook( $name ) { return null; }
            public function secret( $ref ) { return null; }
            public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, array $options ) { throw new LogicException(); }
            public function log( $status, $reason, $address, $instanceUuid ) {}
            public function logError( $address, Throwable $e ) { $this->logged[] = get_class( $e ); }
        };
        $answer = ( new expWorkflowCallbackPage( $ports ) )->serve( array( 'REMOTE_ADDR' => '203.0.113.7', 'REQUEST_METHOD' => 'POST' ), 'abc', 1000 );
        $this->assertSame( 500, $answer['status'] );
        $this->assertSame( '{"error":"server_error"}', $answer['body'] );
        $this->assertSame( array( 'RuntimeException' ), $ports->logged );
    }

    /** The view reads nothing itself: the page's serve() does, inside its guard. D:add-workflow-inbound-callbacks/6 */
    public function testCallbackViewDelegatesReadingToThePage(): void
    {
        $code = preg_replace( '#/\*.*?\*/|//[^\n]*#s', '', (string) file_get_contents( dirname( __DIR__, 3 ) . '/modules/expworkflow/callback.php' ) );
        $this->assertStringContainsString( '->serve(', $code );
        $this->assertStringNotContainsString( 'maxBodyBytes', $code );
        $this->assertStringNotContainsString( 'readBody', $code );
    }

    /** The view hands the request to the page before anything else; the page releases the session first. D:add-workflow-mail-approval-links/6 */
    public function testApproveViewReleasesTheSessionFirst(): void
    {
        $view = (string) file_get_contents( dirname( __DIR__, 3 ) . '/modules/expworkflow/approve.php' );
        $code = preg_replace( '#/\*.*?\*/|//[^\n]*#s', '', $view );
        $this->assertSame( 1, preg_match( '/\$answer\s*=\s*\(\s*new expWorkflowMailLinkPage\(\s*\)\s*\)->respond\(/', $code ) );
        $this->assertStringNotContainsString( 'eZUser::', $code, 'the view reads nothing of the session user' );
        $page = (string) file_get_contents( dirname( __DIR__, 3 ) . '/classes/expworkflowmaillinkpage.php' );
        $this->assertSame( 1, preg_match( '/function respond\([^)]*\)\s*\{\s*(?:\/\/[^\n]*\s*)*\$formToken = self::formToken\(\);\s*self::releaseSession\(\);/', $page ),
            'only the form token is read before the release' );
    }

    /** Scenario: Approve from the mail (the answer's headers). D:add-workflow-mail-approval-links/7 */
    public function testApprovePageHeaders(): void
    {
        $headers = expWorkflowMailLinkPage::headers( 200 );
        $this->assertSame( 'no-store', $headers['Cache-Control'] );
        $this->assertSame( 'no-referrer', $headers['Referrer-Policy'] );
        $this->assertSame( 'noindex', $headers['X-Robots-Tag'] );
        $this->assertArrayNotHasKey( 'Set-Cookie', $headers );
        $this->assertArrayNotHasKey( 'Retry-After', $headers );
        $this->assertSame( '60', expWorkflowMailLinkPage::headers( 429 )['Retry-After'] );
    }

    /** No script, no inline style, no foreign stylesheet, no framing. D:add-workflow-mail-approval-links/7 */
    public function testApprovePageContentSecurityPolicy(): void
    {
        $headers = expWorkflowMailLinkPage::headers( 200 );
        $this->assertSame( "default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
            $headers['Content-Security-Policy'] ?? null );
        $this->assertSame( 'DENY', $headers['X-Frame-Options'] ?? null );
        $this->assertSame( $headers['Content-Security-Policy'], expWorkflowMailLinkPage::headers( 429 )['Content-Security-Policy'] );
        foreach ( expWorkflowMailLinkPage::STYLESHEETS as $path )
            $this->assertStringNotContainsString( '//', $path, 'stylesheets are same-origin paths' );
        $dir = dirname( __DIR__, 3 ) . '/design/admin4/templates/expworkflow/';
        foreach ( array( 'approve.tpl', 'approve_pagelayout.tpl' ) as $file )
        {
            $tpl = preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $dir . $file ) );
            $this->assertDoesNotMatchRegularExpression( '/<script|<style|\sstyle=|\son[a-z]+=/i', $tpl, $file );
        }
    }

    /** The token never reaches a request log: the view masks the path before the request ends. D:add-workflow-mail-approval-links/11 */
    public function testApproveViewMasksTheTokenInTheRequestUri(): void
    {
        $saved = $_SERVER['REQUEST_URI'] ?? null;
        $_SERVER['REQUEST_URI'] = '/expworkflow/approve/eyJhIjoxfQ.c2ln';
        expWorkflowMailLinkPage::maskRequestUri();
        $this->assertSame( '/expworkflow/approve/***', $_SERVER['REQUEST_URI'] );
        if ( $saved === null )
            unset( $_SERVER['REQUEST_URI'] );
        else
            $_SERVER['REQUEST_URI'] = $saved;
        $code = preg_replace( '#/\*.*?\*/|//[^\n]*#s', '', (string) file_get_contents( dirname( __DIR__, 3 ) . '/modules/expworkflow/approve.php' ) );
        $this->assertSame( 1, preg_match( '/expWorkflowMailLinkPage::maskRequestUri\(\s*\);.*eZExecution::cleanExit\(/s', $code ),
            'masked before the request ends' );
    }

    /** The rate limit counts the client behind a trusted proxy, not the proxy. D:add-workflow-mail-approval-links/8 */
    public function testRateLimitUsesTheClientAddress(): void
    {
        $this->assertSame( '203.0.113.7', expWorkflowMailLinkPage::clientAddress( '203.0.113.7', '10.0.0.1' ) );
        $this->assertSame( '10.0.0.1', expWorkflowMailLinkPage::clientAddress( '', '10.0.0.1' ) );
        $this->assertSame( '10.0.0.1', expWorkflowMailLinkPage::clientAddress( null, '10.0.0.1' ) );
        $this->assertSame( '', expWorkflowMailLinkPage::clientAddress( null, null ) );
        $root = dirname( __DIR__, 3 );
        $view = preg_replace( '#/\*.*?\*/|//[^\n]*#s', '', (string) file_get_contents( $root . '/modules/expworkflow/approve.php' ) );
        $this->assertStringContainsString( 'expWorkflowMailLinkPage::requestAddress()', $view );
        $this->assertStringNotContainsString( 'REMOTE_ADDR', $view );
        $page = (string) file_get_contents( $root . '/classes/expworkflowmaillinkpage.php' );
        $this->assertStringContainsString( 'eZSys::clientIP()', $page );
        $ports = (string) file_get_contents( $root . '/classes/expworkflowkernelmaillinkports.php' );
        $this->assertStringContainsString( 'expWorkflowMailLinkPage::requestAddress()', $ports, 'an empty address falls back to the client address' );
    }

    /** Own page layout without the admin menu; the form has no token field of its own. D:add-workflow-mail-approval-links/7, /8 */
    public function testApproveTemplates(): void
    {
        $dir = dirname( __DIR__, 3 ) . '/design/admin4/templates/expworkflow/';
        $page = preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $dir . 'approve.tpl' ) );
        $layout = preg_replace( '/\{\*.*?\*\}/s', '', (string) file_get_contents( $dir . 'approve_pagelayout.tpl' ) );
        $this->assertStringContainsString( 'name="Comment"', $page );
        $this->assertStringContainsString( 'name="ConfirmButton"', $page );
        $this->assertSame( 1, preg_match_all( '/<input[^>]+type="hidden"/', $page ), 'only the ezformtoken field, and only when set' );
        $this->assertStringContainsString( '$form_token', $page );
        $this->assertStringNotContainsString( 'Token', preg_replace( '/form_token|ConfirmButton/', '', $page ) );
        foreach ( array( $page, $layout ) as $source )
        {
            $this->assertSame( 0, preg_match( '/<script\b|\sstyle\s*=|<style\b/i', $source ) );
            $this->assertStringNotContainsString( 'leftmenu', $source );
            $this->assertStringNotContainsString( 'page_header', $source );
        }
        $this->assertStringContainsString( '$module_result.content', $layout );
        $this->assertSame( 1, preg_match( '/\.expwf-approve\s*\{/', (string) file_get_contents( dirname( __DIR__, 3 ) . '/design/admin4/stylesheets/expworkflow.css' ) ) );
    }

    public function testHooksFunctionHasNoLimitations(): void
    {
        $this->assertSame( array(), $this->loadModule()['hooks'] );
    }

    public function testHooksEditAndTestRequirePost(): void
    {
        foreach ( array( 'hooksedit', 'hookstest' ) as $name )
        {
            $code = file_get_contents( dirname( __DIR__, 3 ) . '/modules/expworkflow/' . $name . '.php' );
            $this->assertMatchesRegularExpression( "/REQUEST_METHOD.*===?\\s*'POST'|!==\\s*'POST'/", $code, $name );
            $this->assertStringContainsString( "'hooks'", $code, $name );
        }
    }

    public function testValueListsPointAtExistingMethods(): void
    {
        foreach ( $this->loadModule() as $limitations )
            foreach ( array( 'Workflow', 'Transition' ) as $name )
                if ( isset( $limitations[$name] ) )
                    $this->assertTrue( method_exists( $limitations[$name]['class'], $limitations[$name]['function'] ), $name );
    }

    public function testModuleIniListsTheModule(): void
    {
        $ini = file_get_contents( dirname( __DIR__, 3 ) . '/settings/module.ini.append.php' );
        $this->assertStringContainsString( 'ModuleList[]=expworkflow', $ini );
        $this->assertStringContainsString( 'ExtensionRepositories[]=expworkflow', $ini );
    }

    public function testPolicyValueLists(): void
    {
        $rows = array( array( 'identifier' => 'a', 'name' => 'A' ), array( 'identifier' => 'a', 'name' => 'A' ), array( 'identifier' => 'b', 'name' => 'B' ) );
        $this->assertSame( array( array( 'id' => 'a', 'name' => 'A (a)' ), array( 'id' => 'b', 'name' => 'B (b)' ) ),
            expWorkflowPolicy::workflowValues( $rows ) );
        $json = json_encode( array( 'identifier' => 'a', 'transitions' => array( array( 'id' => 'approve', 'label' => 'Approve' ), array( 'id' => 'back' ) ) ) );
        $this->assertSame( array( array( 'id' => 'a/approve', 'name' => 'a: Approve' ), array( 'id' => 'a/back', 'name' => 'a: back' ) ),
            expWorkflowPolicy::transitionValues( array( 'a' => $json, 'bad' => 'not json' ) ) );
    }

    private function sorted( array $a ): array
    {
        sort( $a );
        return $a;
    }
}
