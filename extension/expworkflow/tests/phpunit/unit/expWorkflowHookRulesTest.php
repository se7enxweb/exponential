<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * D:add-workflow-webhooks-and-importers/4
 */
use PHPUnit\Framework\TestCase;

class expWorkflowHookRulesTest extends TestCase
{
    private function hook( array $over = array() ): array
    {
        return $over + array(
            'name' => 'crm', 'url' => 'https://example.org/hook', 'secret_ref' => 'crm',
            'events' => array( array( 'definition' => 'news_article', 'transition' => 'approve' ) ), 'payload_tpl' => '',
        );
    }

    private function lookup(): callable
    {
        return function ( $definition ) {
            if ( $definition !== 'news_article' )
                return null;
            return array(
                'published' => array( 'stages' => array( 'draft', 'published' ), 'transitions' => array( 'approve' ) ),
                'draft' => array( 'stages' => array( 'draft', 'published' ), 'transitions' => array( 'approve', 'archive' ) ),
            );
        };
    }

    private function keys( array $findings ): array
    {
        return array_map( function ( $f ) { return $f->targetId . ':' . $f->key; }, $findings );
    }

    private function errors( array $hook, $loopback = false ): array
    {
        $r = new expWorkflowHookRules( $loopback, $this->lookup() );
        return $this->keys( $r->check( $hook )['errors'] );
    }

    public function testHttpsUrlAndValidHookAreAccepted(): void
    {
        self::assertSame( array(), $this->errors( $this->hook() ) );
    }

    public function testPlainHttpOnAPublicHostIsRefused(): void
    {
        self::assertSame( array( 'url:hook_url_http' ), $this->errors( $this->hook( array( 'url' => 'http://example.org/h' ) ) ) );
    }

    public function testUserAndPasswordInTheUrlAreRefused(): void
    {
        self::assertSame( array( 'url:hook_url_credentials' ), $this->errors( $this->hook( array( 'url' => 'https://u:p@example.org/h' ) ) ) );
        self::assertSame( array( 'url:hook_url_credentials' ), $this->errors( $this->hook( array( 'url' => 'https://u@example.org/h' ) ) ) );
    }

    public function testUrlWithoutHostIsRefused(): void
    {
        foreach ( array( "https://exa\tmple.org/h", 'https:///path', 'https://', '/just/a/path', '' ) as $url )
            self::assertSame( array( 'url:hook_url_no_host' ), $this->errors( $this->hook( array( 'url' => $url ) ) ), $url );
    }

    public function testOtherSchemesAreRefused(): void
    {
        self::assertSame( array( 'url:hook_url_scheme' ), $this->errors( $this->hook( array( 'url' => 'ftp://example.org/h' ) ) ) );
    }

    public function testHttpOnLoopbackIsRefusedUnlessTheSwitchIsOn(): void
    {
        $hook = $this->hook( array( 'url' => 'http://127.0.0.1:8080/h' ) );
        self::assertSame( array( 'url:hook_url_http' ), $this->errors( $hook, false ) );
        self::assertSame( array(), $this->errors( $hook, true ) );
        self::assertSame( array(), $this->errors( $this->hook( array( 'url' => 'http://localhost/h' ) ), true ) );
        self::assertSame( array(), $this->errors( $this->hook( array( 'url' => 'http://[::1]:9/h' ) ), true ) );
    }

    public function testSwitchDoesNotOpenHttpOnOtherHosts(): void
    {
        self::assertSame( array( 'url:hook_url_http' ), $this->errors( $this->hook( array( 'url' => 'http://10.0.0.5/h' ) ), true ) );
        self::assertSame( array( 'url:hook_url_http' ), $this->errors( $this->hook( array( 'url' => 'http://127.example.org/h' ) ), true ) );
    }

    public function testEventWithUnknownDefinitionIsRefused(): void
    {
        $hook = $this->hook( array( 'events' => array( array( 'definition' => 'nope' ) ) ) );
        self::assertSame( array( 'events:hook_event_unknown_definition' ), $this->errors( $hook ) );
    }

    public function testEventIdsAreCheckedAgainstTheirOwnList(): void
    {
        $r = new expWorkflowHookRules( false, $this->lookup() );
        $res = $r->check( $this->hook( array( 'events' => array(
            array( 'definition' => 'news_article', 'stage' => 'published' ),
            array( 'definition' => 'news_article', 'transition' => 'archive' ),
            array( 'definition' => 'news_article', 'transition' => 'published' ),
        ) ) ) );
        self::assertSame( array( 'events:hook_event_unknown_id' ), $this->keys( $res['errors'] ) );
        self::assertSame( array( 'events:hook_event_only_in_draft' ), $this->keys( $res['warnings'] ) );
    }

    public function testStarAndWholeDefinitionEventsAreAccepted(): void
    {
        $hook = $this->hook( array( 'events' => '[{"definition":"*"},{"definition":"news_article"}]' ) );
        self::assertSame( array(), $this->errors( $hook ) );
    }

    public function testMalformedOrEmptyEventsAreRefused(): void
    {
        foreach ( array( 'not json', array(), array( 'x' ), array( array( 'definition' => '*', 'stage' => 's' ) ),
            array( array( 'definition' => 'news_article', 'stage' => 'a', 'transition' => 'b' ) ) ) as $events )
            self::assertSame( array( 'events:hook_events_invalid' ), $this->errors( $this->hook( array( 'events' => $events ) ) ) );
    }

    public function testSecretRefPatternAndUnresolvedWarning(): void
    {
        self::assertSame( array( 'secret_ref:hook_secret_ref_invalid' ), $this->errors( $this->hook( array( 'secret_ref' => 'bad name!' ) ) ) );
        self::assertSame( array( 'secret_ref:hook_secret_ref_invalid' ), $this->errors( $this->hook( array( 'secret_ref' => '' ) ) ) );
        self::assertSame( array( 'secret_ref:hook_secret_ref_invalid' ), $this->errors( $this->hook( array( 'secret_ref' => "crm\n" ) ) ) );
        $r = new expWorkflowHookRules( false, $this->lookup(), function ( $ref ) { return null; } );
        $res = $r->check( $this->hook( array( 'secret_ref' => 'env:CRM_SECRET' ) ) );
        self::assertSame( array(), $res['errors'] );
        self::assertSame( array( 'secret_ref:hook_secret_unresolved' ), $this->keys( $res['warnings'] ) );
    }

    /** D:fix-workflow-security-hardening/1 */
    public function testEnvSecretOutsideThePrefixIsAnError(): void
    {
        $r = new expWorkflowHookRules( false, $this->lookup(), function ( $ref ) { return null; }, 'EXPWF_' );
        $res = $r->check( $this->hook( array( 'secret_ref' => 'env:DATABASE_PASSWORD' ) ) );
        self::assertSame( array( 'secret_ref:hook_secret_env_not_allowed' ), $this->keys( $res['errors'] ) );
        self::assertSame( array( 'prefix' => 'EXPWF_' ), $res['errors'][0]->params );
        self::assertSame( array(), $res['warnings'] );
        foreach ( array( 'env:EXPWF_', 'env:expwf_crm' ) as $ref )
            self::assertSame( array( 'secret_ref:hook_secret_env_not_allowed' ),
                $this->keys( $r->check( $this->hook( array( 'secret_ref' => $ref ) ) )['errors'] ), $ref );
        $res = $r->check( $this->hook( array( 'secret_ref' => 'env:EXPWF_CRM' ) ) );
        self::assertSame( array(), $res['errors'] );
        self::assertSame( array( 'secret_ref:hook_secret_unresolved' ), $this->keys( $res['warnings'] ) );
        $off = new expWorkflowHookRules( false, $this->lookup(), null, '' );
        self::assertSame( array( 'secret_ref:hook_secret_env_not_allowed' ),
            $this->keys( $off->check( $this->hook( array( 'secret_ref' => 'env:EXPWF_CRM' ) ) )['errors'] ) );
        self::assertSame( array(), $off->check( $this->hook() )['errors'] );
    }

    /** A hook signs a payload its author chooses: it may never sign with the mail link key. D:add-workflow-mail-approval-links/5 */
    public function testSecretOfTheMailLinksIsRefused(): void
    {
        $r = new expWorkflowHookRules( false, $this->lookup(), function ( $ref ) { return 'x'; }, 'EXPWF_', array( 'mail_link', ' ' ) );
        $res = $r->check( $this->hook( array( 'secret_ref' => 'mail_link' ) ) );
        self::assertSame( array( 'secret_ref:hook_secret_reserved' ), $this->keys( $res['errors'] ) );
        self::assertSame( array(), $res['warnings'] );
        self::assertSame( array(), $r->check( $this->hook( array( 'secret_ref' => 'crm' ) ) )['errors'] );
        self::assertSame( array(), ( new expWorkflowHookRules( false, $this->lookup(), null, 'EXPWF_', array( '' ) ) )->check( $this->hook() )['errors'] );
        $edit = (string) file_get_contents( dirname( __DIR__, 3 ) . '/modules/expworkflow/hooksedit.php' );
        self::assertStringContainsString( "'MailApproval', 'LinkKeyRef'", $edit, 'the edit view passes the link key reference' );
        foreach ( array( 'eng-GB', 'ger-DE', 'untranslated' ) as $locale )
            self::assertStringContainsString( '<source>hook_secret_reserved</source>',
                (string) file_get_contents( dirname( __DIR__, 3 ) . '/translations/' . $locale . '/translation.ts' ), $locale );
        self::assertStringContainsString( '`hook_secret_reserved`', (string) file_get_contents( dirname( __DIR__, 3 ) . '/doc/index.md' ) );
    }

    /** A hook whose secret is the callback token key could mint tokens: the edit view reserves that key too. D:add-workflow-inbound-callbacks/3 */
    public function testCallbackTokenKeyIsReservedInTheEditView(): void
    {
        $r = new expWorkflowHookRules( false, $this->lookup(), function ( $ref ) { return 'x'; }, 'EXPWF_', array( 'mail_link', 'cb_key' ) );
        self::assertSame( array( 'secret_ref:hook_secret_reserved' ), $this->keys( $r->check( $this->hook( array( 'secret_ref' => 'cb_key' ) ) )['errors'] ) );
        $edit = (string) file_get_contents( dirname( __DIR__, 3 ) . '/modules/expworkflow/hooksedit.php' );
        self::assertStringContainsString( "'Callback', 'TokenKeyRef'", $edit, 'the edit view passes the callback token key reference' );
    }

    public function testTemplateProducingInvalidJsonIsRefused(): void
    {
        self::assertSame( array( 'payload_tpl:hook_template_invalid' ), $this->errors( $this->hook( array( 'payload_tpl' => '{"a": {{instance}}' ) ) ) );
        self::assertSame( array( 'payload_tpl:hook_template_invalid' ), $this->errors( $this->hook( array( 'payload_tpl' => '{"a": {{nope}}}' ) ) ) );
        self::assertSame( array( 'payload_tpl:hook_template_invalid' ), $this->errors( $this->hook( array( 'payload_tpl' => '{"a": "{{instance}}"}x' ) ) ) );
    }

    public function testValidTemplateIsAccepted(): void
    {
        $tpl = '{"id": {{instance}}, "text": "{{definition}} done", "note": {{note}}, "t": {{ time }}}';
        self::assertSame( array(), $this->errors( $this->hook( array( 'payload_tpl' => '{"id": {{instance}}, "note": {{note}}, "n": {{version}}}' ) ) ) );
        // quoted placeholder gives a JSON string inside a string: invalid, so the author is told
        self::assertSame( array( 'payload_tpl:hook_template_invalid' ), $this->errors( $this->hook( array( 'payload_tpl' => $tpl ) ) ) );
    }

    public function testCallbacksPlaceholderValidatesInATemplate(): void
    {
        self::assertSame( array(), $this->errors( $this->hook( array( 'payload_tpl' => '{"id": {{instance}}, "cb": {{callbacks}}}' ) ) ) );
    }

    public function testEveryPlaceholderOfD7IsKnown(): void
    {
        $names = array( 'instance', 'definition', 'definition_version', 'transition', 'from', 'to', 'fired_by', 'user_id',
            'object_id', 'version', 'language', 'time', 'note', 'callbacks', 'delivery' );
        self::assertSame( $names, array_keys( expWorkflowHookRules::SAMPLE_VALUES ) );
    }

    private function siteRules(): expWorkflowHookRules
    {
        $registry = new expWorkflowSiteEvents( array( 'List' => array( 'newsletter.confirmed', 'newsletter.bounced' ), 'blocks' => array() ) );
        return new expWorkflowHookRules( false, $this->lookup(), null, null, array(), $registry );
    }

    private function siteResult( array $over, ?expWorkflowHookRules $rules = null ): array
    {
        return ( $rules ?? $this->siteRules() )->check( $this->hook( $over ) );
    }

    public function testValidSiteEventIsAccepted(): void
    {
        $r = $this->siteResult( array( 'events' => array( array( 'event' => 'newsletter.confirmed', 'scope' => '7' ), array( 'event' => 'newsletter.bounced' ) ) ) );
        self::assertSame( array(), $this->keys( $r['errors'] ) );
    }

    public function testUnknownSiteEventRefused(): void
    {
        $r = $this->siteResult( array( 'events' => array( array( 'event' => 'newsletter.subscribd' ) ) ) );
        self::assertSame( array( 'events:hook_event_unknown_event' ), $this->keys( $r['errors'] ) );
        self::assertSame( 'newsletter.subscribd', $r['errors'][0]->params['event'] );
    }

    public function testNonStringEventRefused(): void
    {
        $r = $this->siteResult( array( 'events' => array( array( 'event' => 5 ), array( 'event' => null ) ) ) );
        self::assertSame( array( 'events:hook_event_unknown_event', 'events:hook_event_unknown_event' ), $this->keys( $r['errors'] ) );
    }

    public function testScopeMustBeAShortString(): void
    {
        foreach ( array( 18150, str_repeat( 'a', 101 ), '', array( 'x' ) ) as $scope )
        {
            $r = $this->siteResult( array( 'events' => array( array( 'event' => 'newsletter.confirmed', 'scope' => $scope ) ) ) );
            self::assertSame( array( 'events:hook_event_scope_invalid' ), $this->keys( $r['errors'] ), json_encode( $scope ) );
        }
        $r = $this->siteResult( array( 'events' => array( array( 'event' => 'newsletter.confirmed', 'scope' => str_repeat( 'a', 100 ) ) ) ) );
        self::assertSame( array(), $this->keys( $r['errors'] ) );
    }

    public function testEventAndDefinitionInOneEntryRefused(): void
    {
        foreach ( array( 'definition' => 'news_article', 'transition' => 'approve', 'stage' => 'published' ) as $key => $value )
        {
            $r = $this->siteResult( array( 'events' => array( array( 'event' => 'newsletter.confirmed', $key => $value ) ) ) );
            self::assertSame( array( 'events:hook_events_invalid' ), $this->keys( $r['errors'] ), $key );
        }
    }

    public function testUnknownKeyInEventEntryRefused(): void
    {
        $r = $this->siteResult( array( 'events' => array( array( 'event' => 'newsletter.confirmed', 'extra' => 'x' ) ) ) );
        self::assertSame( array( 'events:hook_events_invalid' ), $this->keys( $r['errors'] ) );
    }

    public function testTemplateWithSiteEventRefused(): void
    {
        $r = $this->siteResult( array( 'events' => array( array( 'event' => 'newsletter.confirmed' ) ), 'payload_tpl' => '{"i":{{instance}}}' ) );
        self::assertSame( array( 'payload_tpl:hook_tpl_site_event' ), $this->keys( $r['errors'] ) );
    }

    public function testTemplateWithTransitionEventsStillAllowed(): void
    {
        $r = $this->siteResult( array( 'payload_tpl' => '{"i":{{instance}}}' ) );
        self::assertSame( array(), $this->keys( $r['errors'] ) );
    }

    public function testWithoutRegistryEverySiteEventIsUnknown(): void
    {
        $rules = new expWorkflowHookRules( false, $this->lookup() );
        $r = $this->siteResult( array( 'events' => array( array( 'event' => 'newsletter.confirmed' ) ) ), $rules );
        self::assertSame( array( 'events:hook_event_unknown_event' ), $this->keys( $r['errors'] ) );
    }
}
