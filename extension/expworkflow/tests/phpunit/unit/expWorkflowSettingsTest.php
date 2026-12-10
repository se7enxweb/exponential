<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** Reads the shipped settings files as text: no kernel, no INI cache. */
class expWorkflowSettingsTest extends TestCase
{
    private function section( string $file, string $name ): array
    {
        $text = file_get_contents( dirname( __DIR__, 3 ) . '/settings/' . $file );
        self::assertNotFalse( $text );
        self::assertMatchesRegularExpression( '/^\[' . preg_quote( $name, '/' ) . '\]\R((?:(?!\[).*\R)*)/m', $text, "$file has [$name]" );
        preg_match( '/^\[' . preg_quote( $name, '/' ) . '\]\R((?:(?!\[).*\R)*)/m', $text, $m );
        $values = array();
        foreach ( preg_split( '/\R/', $m[1] ) as $line )
        {
            if ( strpos( $line, '=' ) !== false && $line[0] !== '#' )
            {
                list( $k, $v ) = explode( '=', $line, 2 );
                $values[$k] = $v;
            }
        }
        return $values;
    }

    public static function jobTypes(): array
    {
        return array(
            'action' => array( 'expworkflow.action', 'expWorkflowActionHandler' ),
            'watch' => array( 'expworkflow.watch', 'expWorkflowWatchHandler' ),
            'timer' => array( 'expworkflow.timer', 'expWorkflowTimerHandler' ),
            'check' => array( 'expworkflow.check', 'expWorkflowCheckHandler' ),
            'webhook' => array( 'expworkflow.webhook', 'expWorkflowWebhookHandler' ),
            'join' => array( 'expworkflow.join', 'expWorkflowJoinHandler' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'jobTypes' )]
    public function testJobTypeSection( string $type, string $handler ): void
    {
        $values = $this->section( 'expqueue.ini.append.php', 'JobType_' . $type );
        self::assertSame( $handler, $values['Handler'] ?? null );
        self::assertSame( 'editorial', $values['Class'] ?? null );
        self::assertNotSame( '', $values['Description'] ?? '' );
    }

    public function testBothStateListenersAreRegistered(): void
    {
        $text = file_get_contents( dirname( __DIR__, 3 ) . '/settings/site.ini.append.php' );
        self::assertStringContainsString( 'Listeners[]=content/state/assign@expWorkflowDriftListener::onStateAssign', $text );
        self::assertStringContainsString( 'Listeners[]=content/state/assign@expWorkflowStateTriggerListener::onStateAssign', $text );
    }

    public function testWebhookJobTypeRetrySettings(): void
    {
        $values = $this->section( 'expqueue.ini.append.php', 'JobType_expworkflow.webhook' );
        self::assertSame( '6', $values['MaxAttempts'] ?? null );
        self::assertSame( '60', $values['RetryBase'] ?? null );
        self::assertSame( '3600', $values['MaxBackoff'] ?? null );
        self::assertSame( '30', $values['Timeout'] ?? null );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'jobTypes' )]
    public function testHandlerClassExists( string $type, string $handler ): void
    {
        self::assertFileExists( dirname( __DIR__, 3 ) . '/classes/' . strtolower( $handler ) . '.php' );
    }
    public function testCronPart(): void
    {
        self::assertSame( array( 'expworkflow' ), array_values( array_filter( $this->listValues( 'cronjob.ini.append.php', 'CronjobSettings' ) ) ) );
        self::assertSame( array( 'expworkflow.php' ), array_values( $this->listValues( 'cronjob.ini.append.php', 'CronjobPart-expworkflow' ) ) );
        self::assertFileExists( dirname( __DIR__, 3 ) . '/cronjobs/expworkflow.php' );
    }

    public function testRuntimeKeys(): void
    {
        $values = $this->section( 'expworkflow.ini.append.php', 'Runtime' );
        self::assertSame( '30', $values['WatchInterval'] ?? null );
        self::assertSame( '200', $values['CronSweepLimit'] ?? null );
        self::assertSame( '300', $values['SweepGrace'] ?? null );
        self::assertSame( '5', $values['SweepMaxAttempts'] ?? null );
    }

    private function listValues( string $file, string $name ): array
    {
        $text = (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/' . $file );
        preg_match( '/^\[' . preg_quote( $name, '/' ) . '\]\R((?:(?!\[).*\R)*)/m', $text, $m );
        self::assertNotEmpty( $m, "$file has [$name]" );
        $out = array();
        foreach ( preg_split( '/\R/', $m[1] ) as $line )
        {
            if ( preg_match( '/^[A-Za-z]+\[\]=(.*)$/', $line, $x ) )
                $out[] = $x[1];
        }
        return $out;
    }

    public function testCronRunReturnsNullWithoutExpqueue(): void
    {
        require_once dirname( __DIR__, 3 ) . '/cronjobs/expworkflow.php';
        $queue = new expWorkflowArrayQueue();
        $queue->available = false;
        self::assertNull( expWorkflowCronRun( new stdClass(), $queue ) );
    }

    public function testMenuLinksOfTheDesigner(): void
    {
        $menu = $this->section( 'menu.ini.append.php', 'Leftmenu_setup' );
        $core = file_get_contents( dirname( __DIR__, 5 ) . '/settings/design.ini' );
        foreach ( array( 'expworkflow_list' => array( 'expworkflow/list', 'diagram-3' ), 'expworkflow_overview' => array( 'expworkflow/overview', 'eye' ) ) as $key => $want )
        {
            self::assertSame( $want[0], $menu["Links[$key]"] ?? null, $key );
            self::assertNotSame( '', $menu["LinkNames[$key]"] ?? '' );
            self::assertNotSame( '', $menu["LinkDescriptions[$key]"] ?? '' );
            self::assertSame( 'expworkflow/design', $menu["PolicyList_{$key}[]"] ?? null, $key );
            self::assertSame( $want[1], $menu["LinkIcons[$key]"] ?? null, $key );
            self::assertStringContainsString( "\nIconList[]=" . $want[1] . "\n", $core, 'icon in IconList' );
        }
        self::assertSame( 'expworkflow/dashboard', $menu['Links[expworkflow_dashboard]'] ?? null );
        self::assertSame( 'expworkflow/dashboard', $menu['PolicyList_expworkflow_dashboard[]'] ?? null );
        self::assertSame( 'journal-check', $menu['LinkIcons[expworkflow_dashboard]'] ?? null );
        self::assertStringContainsString( "\nIconList[]=journal-check\n", $core );
        $text = file_get_contents( dirname( __DIR__, 3 ) . '/settings/menu.ini.append.php' );
        self::assertStringContainsString( "GroupLinks_workflow[]=expworkflow_dashboard\n", $text );
        self::assertStringContainsString( "GroupLinks_workflow[]=expworkflow_list\n", $text );
        self::assertStringContainsString( "GroupLinks_workflow[]=expworkflow_overview\n", $text );
    }

    public function testWebhookMenuLink(): void
    {
        $menu = $this->section( 'menu.ini.append.php', 'Leftmenu_setup' );
        $core = file_get_contents( dirname( __DIR__, 5 ) . '/settings/design.ini' );
        self::assertSame( 'expworkflow/hooks', $menu['Links[expworkflow_hooks]'] ?? null );
        self::assertSame( 'Webhooks', $menu['LinkNames[expworkflow_hooks]'] ?? null );
        self::assertSame( 'expworkflow/hooks', $menu['PolicyList_expworkflow_hooks[]'] ?? null );
        self::assertNotSame( '', $menu['LinkDescriptions[expworkflow_hooks]'] ?? '' );
        $icon = $menu['LinkIcons[expworkflow_hooks]'] ?? '';
        self::assertNotSame( '', $icon );
        self::assertStringContainsString( "\nIconList[]=" . $icon . "\n", $core, 'icon in IconList' );
        $text = file_get_contents( dirname( __DIR__, 3 ) . '/settings/menu.ini.append.php' );
        self::assertStringContainsString( "GroupLinks_workflow[]=expworkflow_hooks\n", $text );
    }

    public function testContentTab(): void
    {
        self::assertContains( 'expworkflow', $this->listValues( 'admininterface.ini.append.php', 'WindowControlsSettings' ) );
        $values = $this->section( 'admininterface.ini.append.php', 'AdditionalTab_expworkflow' );
        self::assertSame( 'ezcontentnavigationpart', $values['NavigationPartName'] ?? null );
        self::assertSame( 'expworkflow_header.tpl', $values['HeaderTemplate'] ?? null );
        self::assertSame( 'expworkflow.tpl', $values['Template'] ?? null );
        self::assertNotSame( '', $values['Title'] ?? '' );
    }

    public function testReviewerCandidateLimit(): void
    {
        self::assertSame( '50', $this->section( 'expworkflow.ini.append.php', 'ContentTab' )['ReviewerCandidateLimit'] ?? null );
    }

    public function testOverviewWarnAfter(): void
    {
        self::assertSame( '3600', $this->section( 'expworkflow.ini.append.php', 'Overview' )['WatcherWarnAfter'] ?? null );
    }

    public function testWebhookSettings(): void
    {
        $values = $this->section( 'expworkflow.ini.append.php', 'Webhook' );
        foreach ( $values as $key => $value )
        {
            if ( strpos( $key, 'Secrets[' ) === 0 )
                self::assertSame( '', trim( $value ), 'no secret ships in the INI' );
        }
        self::assertSame( '10', $values['Timeout'] ?? null );
        self::assertSame( 'disabled', $values['AllowLoopbackHttp'] ?? null );
        self::assertSame( '30', $values['KeepDeliveryDays'] ?? null );
    }

    /** D:fix-workflow-security-hardening/1 */
    public function testWebhookSecretEnvPrefixDefault(): void
    {
        self::assertSame( 'EXPWF_', $this->section( 'expworkflow.ini.append.php', 'Webhook' )['SecretEnvPrefix'] ?? null );
    }

    /** D:add-workflow-mail-approval-links/11 */
    public function testMailApprovalSettings(): void
    {
        $values = $this->section( 'expworkflow.ini.append.php', 'MailApproval' );
        self::assertSame( '', trim( $values['LinkKeyRef'] ?? 'x' ), 'no key ships in the INI' );
        self::assertSame( '', trim( $values['BaseURL'] ?? 'x' ) );
        self::assertSame( '72', $values['LinkLifetime'] ?? null );
        self::assertSame( '20', $values['MaxRequestsPerMinute'] ?? null );

        $site = (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/site.ini.append.php' );
        foreach ( array( 'SiteAccessSettings' => 'AnonymousAccessList', 'RoleSettings' => 'PolicyOmitList' ) as $name => $list )
        {
            preg_match( '/^\[' . $name . '\]\R((?:(?!\[).*\R)*)/m', $site, $sec );
            self::assertNotEmpty( $sec, "[$name] present" );
            preg_match_all( '/^' . $list . '\[\]=(.*)$/m', $sec[1], $m );
            self::assertContains( 'expworkflow/approve', array_map( 'trim', $m[1] ), "$list names the view in [$name]" );
            self::assertNotContains( 'expworkflow', array_map( 'trim', $m[1] ), "$list never names the whole module" );
        }
    }

    /** D:add-workflow-inbound-callbacks/12 */
    public function testCallbackSettings(): void
    {
        $values = $this->section( 'expworkflow.ini.append.php', 'Callback' );
        self::assertSame( 'disabled', trim( $values['Enabled'] ?? '' ), 'ships switched off' );
        self::assertSame( '', trim( $values['TokenKeyRef'] ?? 'x' ), 'no key ships in the INI' );
        self::assertSame( '', trim( $values['BaseURL'] ?? 'x' ) );
        self::assertSame( '300', $values['ClockSkew'] ?? null );
        self::assertSame( '16384', $values['MaxBodyBytes'] ?? null );
        self::assertSame( '30', $values['MaxRequestsPerMinute'] ?? null );
        self::assertSame( '10', $values['MaxFailuresPerInstance'] ?? null );
        self::assertSame( '500', $values['FailurePruneOneIn'] ?? null, 'the in-request prune of the failure counters is documented' );
        self::assertStringContainsString( '`FailurePruneOneIn`', (string) file_get_contents( dirname( __DIR__, 3 ) . '/doc/index.md' ) );

        $site = (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/site.ini.append.php' );
        foreach ( array( 'SiteAccessSettings' => 'AnonymousAccessList', 'RoleSettings' => 'PolicyOmitList' ) as $name => $list )
        {
            preg_match( '/^\[' . $name . '\]\R((?:(?!\[).*\R)*)/m', $site, $sec );
            self::assertNotEmpty( $sec, "[$name] present" );
            preg_match_all( '/^' . $list . '\[\]=(.*)$/m', $sec[1], $m );
            $entries = array_map( 'trim', $m[1] );
            self::assertContains( 'expworkflow/callback', $entries, "$list names the callback view in [$name]" );
            self::assertNotContains( 'expworkflow', $entries, "$list never names the whole module" );
        }
    }

    /** The link page stays open while a passkey or a password change is required. D:add-workflow-mail-approval-links/11 */
    public function testMailApprovalViewIsExemptFromTheAccountGates(): void
    {
        $site = (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/site.ini.append.php' );
        foreach ( array( 'PasskeySettings', 'PasswordChangeRequiredSettings' ) as $name )
        {
            preg_match( '/^\[' . $name . '\]\R((?:(?!\[).*\R)*)/m', $site, $sec );
            self::assertNotEmpty( $sec, "[$name] present" );
            preg_match_all( '/^ExemptViews\[\]=(.*)$/m', $sec[1], $m );
            self::assertSame( array( 'expworkflow/approve' ), array_map( 'trim', $m[1] ), "[$name] ExemptViews names only the view" );
            self::assertDoesNotMatchRegularExpression( '/^ExemptViews\[\]\s*$/m', $sec[1], "[$name] keeps the kernel's list" );
        }
    }

    /** A reset of Appliers[] in expai's own settings drops the applier of expai.draft when expworkflow is activated after expai. */
    public function testExpAiSettingsDoNotResetTheAppliers(): void
    {
        $file = dirname( __DIR__, 4 ) . '/expai/settings/expai.ini.append.php';
        if ( !is_file( $file ) )
            self::markTestSkipped( 'expai is not installed next to expworkflow' );
        self::assertDoesNotMatchRegularExpression( '/^Appliers\[\]\s*$/m', (string) file_get_contents( $file ) );
        self::assertStringContainsString( 'Appliers[expworkflow_draft]=expWorkflowExpAiDraftApplier',
            (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/expai.ini.append.php' ) );
    }
}
