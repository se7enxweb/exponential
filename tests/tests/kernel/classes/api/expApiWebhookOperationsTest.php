<?php
/**
 * The set webhooks (doc/eng-us/headless/webhooks-api.md): valid descriptors, webhook/read and webhook/manage (with
 * graphql/administrate as the upgrade path) and never public, no secret or token in an answer, the delivery log filtered newest first, the event kinds; the changes with
 * the key scope webhooks, their settings merged over the current ones, and Setup > GraphQL running the same code.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiWebhookTestUser extends eZUser
{
    public $grants;

    public function __construct( array $grants )
    {
        parent::__construct( array( 'contentobject_id' => 14 ) );
        $this->grants = $grants;
    }

    public function hasAccessTo( $module, $function = false )
    {
        $key = $module . '/' . $function;
        return array( 'accessWord' => isset( $this->grants[$key] ) ? $this->grants[$key] : 'no' );
    }

    public function isAnonymous()
    {
        return false;
    }

    public function isRegistered()
    {
        return true;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiWebhookOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiWebhookOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'webhooks.' ) === 0; } ) );
    }

    protected static function check( $id, $answer )
    {
        $catalogue = self::catalogue();
        $operation = $catalogue->operation( $id );
        return expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'webhooks.create', 'webhooks.delete', 'webhooks.deliveries', 'webhooks.eventKinds', 'webhooks.get', 'webhooks.list',
                                  'webhooks.replay', 'webhooks.secret.rotate', 'webhooks.test', 'webhooks.update' ), self::ids( $catalogue ) );
        foreach ( array( 'webhooks.create', 'webhooks.update', 'webhooks.delete', 'webhooks.secret.rotate', 'webhooks.replay' ) as $id )
        {
            $operation = $catalogue->operation( $id );
            $this->assertSame( 'mutation', $operation['kind'], $id );
            $this->assertSame( 'webhooks', $operation['scope'], "$id needs a key of the scope webhooks" );
            $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
        }
        $this->assertArrayNotHasKey( 'secret', $catalogue->operation( 'webhooks.create' )['input']['properties'], 'the API never names a secret' );
        $this->assertArrayNotHasKey( 'queryUser', $catalogue->operation( 'webhooks.update' )['input']['properties'], 'nor a user a query runs as' );
        $this->assertSame( 'mutation', $catalogue->operation( 'webhooks.test' )['kind'] );
        $this->assertContains( 'expApiWebhookOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'webhooks', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
    }

    public function testOnlyForGraphQLAdministratorsAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $admin = new expApiWebhookTestUser( array( 'graphql/administrate' => 'yes' ) );
        $this->assertCount( 10, self::ids( $catalogue->visibleTo( $admin, false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $admin, true ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiWebhookTestUser( array( 'graphql/read' => 'yes' ) ), false ) ) );
    }

    /**
     * webhook/read sees, webhook/manage changes too; graphql/administrate keeps both (the upgrade path); the page and
     * the API decide with the same functions.
     */
    public function testWebhookReadAndManageWithTheUpgradePath()
    {
        $catalogue = self::catalogue();
        $reads = array( 'webhooks.deliveries', 'webhooks.eventKinds', 'webhooks.get', 'webhooks.list' );
        $reader = new expApiWebhookTestUser( array( 'webhook/read' => 'yes' ) );
        $this->assertSame( $reads, self::ids( $catalogue->visibleTo( $reader, false ) ), 'webhook/read: the reads only' );
        $this->assertTrue( expGraphQLWebhooks::mayRead( $reader ) );
        $this->assertFalse( expGraphQLWebhooks::mayManage( $reader ) );
        $manager = new expApiWebhookTestUser( array( 'webhook/manage' => 'yes' ) );
        $this->assertCount( 10, self::ids( $catalogue->visibleTo( $manager, false ) ), 'webhook/manage includes webhook/read' );
        $this->assertTrue( expGraphQLWebhooks::mayRead( $manager ) );
        $legacy = new expApiWebhookTestUser( array( 'graphql/administrate' => 'yes' ) );
        $this->assertTrue( expGraphQLWebhooks::mayManage( $legacy ), 'graphql/administrate keeps the webhooks' );
        $this->assertFalse( expGraphQLWebhooks::mayRead( new expApiWebhookTestUser( array( 'graphql/playground' => 'yes' ) ) ), 'the playground alone does not show them' );
        foreach ( $catalogue->operations() as $id => $operation )
            if ( strpos( $id, 'webhooks.' ) === 0 )
                $this->assertSame( in_array( $id, $reads, true ) ? array( 'expGraphQLWebhooks', 'mayRead' ) : array( 'expGraphQLWebhooks', 'mayManage' ), $operation['access'], $id );
        // the module defines both functions, and the kernel lists it
        $FunctionList = array();
        include 'kernel/webhook/module.php';
        $this->assertSame( array( 'read', 'manage' ), array_keys( $FunctionList ) );
        $this->assertContains( 'webhook', eZINI::instance( 'module.ini' )->variable( 'ModuleSettings', 'ModuleList' ) );
    }

    public function testAnEndPointNeverShowsASecretOrAToken()
    {
        $endpoint = expGraphQLWebhooks::endpoint( 'front', array( 'URL' => 'https://hookuser:pw9x7q@hooks.example.com:8443/in?token=s3cr3t#x',
                                                                  'Events' => array( 'publish', 'trash' ), 'Secret' => 'front_signing', 'QueryUser' => 'admin' ) );
        $answer = expApiWebhookOperations::endpointAnswer( $endpoint, array( 'waiting' => 2, 'failed' => 1,
                                                                             'last' => array( 'result' => 'sent', 'time' => 0 ) ), true );
        $this->assertSame( 'https://hooks.example.com:8443/in', $answer['url'] );
        $json = json_encode( $answer );
        foreach ( array( 's3cr3t', 'pw9x7q', 'hookuser', 'front_signing', 'admin' ) as $hidden )
            $this->assertStringNotContainsString( $hidden, $json );
        $this->assertTrue( $answer['secretSet'] );
        $this->assertSame( array( 2, 1, 'sent' ), array( $answer['waiting'], $answer['failed'], $answer['lastResult'] ) );
        $this->assertSame( array(), self::check( 'webhooks.get', $answer ) );
        $this->assertSame( '', expApiWebhookOperations::publicUrl( 'not a url' ) );
    }

    public function testDeliveriesNewestFirstAndFiltered()
    {
        $lines = array(
            array( 'time' => 1, 'delivery' => 'd1', 'endpoint' => 'front', 'event' => 'publish', 'eventId' => 'e1', 'objectId' => 5, 'attempt' => 1, 'status' => 500, 'ms' => 30, 'result' => 'retry', 'error' => 'HTTP 500' ),
            array( 'time' => 2, 'delivery' => 'd1', 'endpoint' => 'front', 'event' => 'publish', 'eventId' => 'e1', 'objectId' => 5, 'attempt' => 2, 'status' => 200, 'ms' => 20, 'result' => 'sent', 'error' => null ),
            array( 'time' => 3, 'delivery' => 'd2', 'endpoint' => 'shop', 'event' => 'trash', 'eventId' => 'e2', 'objectId' => null, 'attempt' => 1, 'status' => 0, 'ms' => 5, 'result' => 'gave-up', 'error' => 'timeout' ),
        );
        $all = expApiWebhookOperations::filterDeliveries( $lines, null, null, 10 );
        $this->assertSame( array( 3, 2, 1 ), array_map( function ( $item ) { return strtotime( $item['time'] ); }, $all ) );
        $this->assertSame( array( 'd1' ), array_column( expApiWebhookOperations::filterDeliveries( $lines, 'front', 'retry', 10 ), 'delivery' ) );
        $this->assertCount( 1, expApiWebhookOperations::filterDeliveries( $lines, null, null, 1 ) );
        $this->assertSame( array(), self::check( 'webhooks.deliveries', array( 'items' => $all ) ) );
    }

    public function testSettingsAreMergedOverTheCurrentOnes()
    {
        $current = expGraphQLWebhooks::endpoint( 'shop', array( 'URL' => 'https://shop.example.com/in', 'Events' => array( 'publish' ), 'Secret' => 'shop_signing',
                                                                'Payload' => 'query', 'Query' => 'abc', 'QueryUser' => 'reader', 'Enabled' => 'disabled' ) );
        $settings = expApiWebhookOperations::settingsOf( array( 'events' => array( 'trash' ), 'classes' => array( 'article' ) ), $current );
        $this->assertSame( array( 'trash' ), $settings['Events'] );
        $this->assertSame( array( 'article' ), $settings['ClassList'] );
        $this->assertSame( array( 'https://shop.example.com/in', 'shop_signing', 'query', 'abc', 'reader', 'disabled' ),
                           array( $settings['URL'], $settings['Secret'], $settings['Payload'], $settings['Query'], $settings['QueryUser'], $settings['Enabled'] ),
                           'what is not named stays, the secret name and the query included' );
        $this->assertSame( 'enabled', expApiWebhookOperations::settingsOf( array( 'enabled' => true ), $current )['Enabled'] );
        $new = expApiWebhookOperations::settingsOf( array( 'url' => 'https://a.example.com/', 'delivery' => 'queue' ) );
        $this->assertSame( array( 'Payload' => 'event', 'URL' => 'https://a.example.com/', 'Delivery' => 'queue' ), $new );
        $changes = expGraphQLWebhooks::addChanges( 'shop', $settings + array( 'Enabled' => 'disabled' ) );
        $this->assertContains( 'disabled', array_column( array_filter( $changes, function ( $c ) { return $c['variable'] === 'Enabled'; } ), 'value' ) );
    }

    public function testThePageAndTheApiRunTheSameCode()
    {
        $root = __DIR__ . '/../../../../../';
        $page = file_get_contents( $root . 'kernel/private/classes/views/graphql/playground.php' );
        $this->assertStringContainsString( 'expGraphQLWebhooks::save(', $page );
        $this->assertStringContainsString( 'expGraphQLWebhooks::removeEndpoint(', $page );
        $this->assertStringNotContainsString( 'expGraphQLWebhooks::newSecret(', $page );
        $api = file_get_contents( $root . 'kernel/classes/api/sets/expapiwebhookoperations.php' );
        foreach ( array( 'expGraphQLWebhooks::save(', 'expGraphQLWebhooks::removeEndpoint(', '->rotate(', '->forgetRotation(', '->replay(', '->replayRange(' ) as $call )
            $this->assertStringContainsString( $call, $api );
        $this->assertStringContainsString( 'Scopes[webhooks]=webhook/manage,graphql/administrate', file_get_contents( $root . 'settings/rest.ini' ) );
        // the page decides with the functions the operations use
        $this->assertStringContainsString( 'expGraphQLWebhooks::mayRead( $user )', $page );
        $this->assertStringContainsString( 'expGraphQLWebhooks::mayManage( $user )', $page );
    }

    public function testEventKinds()
    {
        $kinds = expApiWebhookOperations::kindList( array( 'newsletter.unsubscribed' => 'A subscriber left.', 'form.submitted' => '' ) );
        $this->assertSame( 'publish', $kinds[0]['kind'] );
        $this->assertContains( 'clear', array_column( $kinds, 'kind' ) );
        $this->assertContains( 'ping', array_column( $kinds, 'kind' ) );
        $packages = array_values( array_filter( $kinds, function ( $k ) { return $k['origin'] === 'package'; } ) );
        $this->assertSame( array( 'form.submitted', 'newsletter.unsubscribed' ), array_column( $packages, 'kind' ) );
        $this->assertSame( array(), self::check( 'webhooks.eventKinds', array( 'items' => $kinds ) ) );
    }
}

?>
