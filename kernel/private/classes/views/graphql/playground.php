<?php
/**
 * File containing the graphql/playground view: Setup > GraphQL. Whether the API answers in this siteaccess, its
 * end points, the library, the schema (its classes and hash), whether it and its mutations answer in each siteaccess,
 * its limits, its response cache, its persisted queries, the personal API keys with a GraphQL scope, and a
 * playground that runs a query through the session end point graphql/query, with the rights of the signed-in user.
 *
 * With the policy graphql/administrate the page also changes things (POST, the form token of the session):
 * switching the API or its mutations on or off in a siteaccess (expGraphQLSetup, the settings of exp:graphql:enable
 * and exp:graphql:disable), clearing the response cache, removing a stored persisted query, adding, testing and
 * removing a webhook (expGraphQLWebhooks, the settings of exp:graphql:webhooks; a new signing secret is shown once);
 * and it lists the keys of every user, not only the user's own. The webhooks, their recent deliveries and the state of
 * the subscriptions (open now, their limits) are shown to every user of the page.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\GraphQL
{

class Playground extends \Exponential\Runnable\ModuleView
{
    /** The query the playground starts with. */
    const EXAMPLE = "{\n  siteaccess { name languages schemaHash }\n  currentUser { name signedInBy }\n  node(urlAlias: \"/\") {\n    name\n    classIdentifier\n    children(limit: 5) {\n      totalCount\n      nodes { name classIdentifier url }\n    }\n  }\n}\n";

    public function run( array $scope )
    {
        $http = \eZHTTPTool::instance();
        $user = \eZUser::currentUser();
        $access = $user->hasAccessTo( 'graphql', 'administrate' );
        $canAdministrate = isset( $access['accessWord'] ) && $access['accessWord'] === 'yes';
        // the webhooks section: webhook/read shows it, webhook/manage changes it (graphql/administrate keeps both)
        $canReadWebhooks = \expGraphQLWebhooks::mayRead( $user );
        $canManageWebhooks = \expGraphQLWebhooks::mayManage( $user );
        $messages = array();
        $isPost = strtoupper( (string)\eZSys::serverVariable( 'REQUEST_METHOD', true ) ) === 'POST';
        if ( $isPost && ( $canAdministrate || $canManageWebhooks ) )
            $messages = self::act( $http, $canAdministrate, $canManageWebhooks );

        $enabled = \expGraphQL::isEnabled();
        $library = \expGraphQL::loadLibrary();
        $schema = array( 'hash' => '', 'classes' => 0 );
        if ( $enabled && $library )
        {
            $builder = \expGraphQLSchemaBuilder::fromSettings();
            $schema = array( 'hash' => $builder->schemaHash(), 'classes' => count( $builder->catalogue()->identifiers() ) );
        }
        $endpoint = rtrim( \eZSys::serverURL(), '/' ) . \eZSys::wwwDir() . '/api/graphql';
        $sessionEndpoint = '/graphql/query';
        \eZURI::transformURI( $sessionEndpoint );

        $persisted = array();
        foreach ( \expGraphQLPersistedQueries::fromSettings()->all() as $query )
            $persisted[] = array( 'hash' => (string)$query['hash'], 'names' => implode( ', ', (array)$query['names'] ), 'bytes' => (int)$query['bytes'],
                                  'shipped' => $query['source'] !== 'store' );
        $keys = array();
        $userLogin = (string)$user->attribute( 'login' );
        foreach ( \expGraphQLSetup::keys() as $key )
        {
            if ( $canAdministrate || $key['owner'] === $userLogin )
                $keys[] = $key;
        }

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'enabled', $enabled );
        $tpl->setVariable( 'library', $library );
        $tpl->setVariable( 'library_version', $library ? (string)\expGraphQL::libraryVersion() : '' );
        $tpl->setVariable( 'endpoint', $endpoint );
        $tpl->setVariable( 'session_endpoint', $sessionEndpoint );
        $tpl->setVariable( 'schema', $schema );
        $tpl->setVariable( 'example', self::EXAMPLE );
        $tpl->setVariable( 'can_administrate', $canAdministrate );
        $tpl->setVariable( 'can_read_webhooks', $canReadWebhooks );
        $tpl->setVariable( 'can_manage_webhooks', $canManageWebhooks );
        $tpl->setVariable( 'messages', $messages );
        // this page shows the settings of its own siteaccess (admin); the table shows every siteaccess, so the notice
        // that the API is off here says so, and names the siteaccess, when it answers elsewhere
        $states = \expGraphQLSetup::siteAccessStates();
        $tpl->setVariable( 'siteaccesses', $states );
        $tpl->setVariable( 'siteaccess', (string)\expGraphQL::currentSiteAccess() );
        $tpl->setVariable( 'answers_elsewhere', in_array( true, array_column( $states, 'enabled' ), true ) );
        $tpl->setVariable( 'mutations', \expGraphQLMutations::enabled() );
        $tpl->setVariable( 'limits', self::limits() );
        $tpl->setVariable( 'cache', \expGraphQLResponseCache::forInstallation()->stats() + array( 'enabled' => \expGraphQL::setting( 'ResponseCache', 'enabled' ) === 'enabled',
                                                                                                  'ttl' => (int)\expGraphQL::setting( 'ResponseCacheTtl', 86400 ) ) );
        $tpl->setVariable( 'persisted', $persisted );
        $tpl->setVariable( 'keys', $keys );
        $webhooks = \expGraphQLWebhooks::fromSettings();
        $tpl->setVariable( 'webhooks', $canReadWebhooks ? self::webhooks( $webhooks ) : array() );
        $tpl->setVariable( 'deliveries', $canReadWebhooks ? array_reverse( $webhooks->recent( 10 ) ) : array() );
        $choices = \expGraphQLSetup::webhookEventChoices( \expGraphQLEventKinds::forSiteAccess() );
        $tpl->setVariable( 'webhook_events', $choices['core'] );
        $tpl->setVariable( 'webhook_package_events', $choices['kinds'] );
        $tpl->setVariable( 'webhook_namespaces', $choices['namespaces'] );
        $tpl->setVariable( 'known_siteaccesses', \expIniEditor::knownSiteAccesses() );
        $subscriptions = \expGraphQLSubscriptions::fromSettings();
        $subscribeEndpoint = $endpoint . '/subscribe';
        $tpl->setVariable( 'subscriptions', array(
            'enabled' => $enabled && \expGraphQLSubscriptions::enabled(),
            'endpoint' => $subscribeEndpoint,
            'anonymous' => \expGraphQL::setting( 'AnonymousSubscriptions', 'disabled' ) === 'enabled',
            'open' => count( $subscriptions->open() ),
            'settings' => $subscriptions->settings() ) );

        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:graphql/playground.tpl' );
        $Result['path'] = array( array( 'url' => 'setup/menu', 'text' => \ezpI18n::tr( 'design/admin/graphql', 'Setup' ) ),
                                 array( 'url' => false, 'text' => \ezpI18n::tr( 'design/admin/graphql', 'GraphQL' ) ) );
        return $Result;
    }

    /**
     * The limits of the current siteaccess, as label => value rows.
     *
     * @return array[] label, value
     */
    protected static function limits()
    {
        $t = function ( $text, array $params = array() ) { return \ezpI18n::tr( 'design/admin/graphql', $text, null, $params ); };
        $window = \expGraphQL::intSetting( 'RateLimitWindow', 60 );
        $rate = function ( $n ) use ( $t, $window ) {
            return (int)$n > 0 ? $t( '%count in %seconds s', array( '%count' => (int)$n, '%seconds' => $window ) ) : $t( 'no limit' );
        };
        return array(
            array( 'label' => $t( 'Depth' ), 'value' => (string)\expGraphQL::intSetting( 'MaxDepth', 12 ) ),
            array( 'label' => $t( 'Complexity' ), 'value' => (string)\expGraphQL::intSetting( 'MaxComplexity', 1000 ) ),
            array( 'label' => $t( 'Items per list' ), 'value' => $t( '%max (default %default)', array( '%max' => \expGraphQL::intSetting( 'MaxListLimit', 100 ),
                                                                                                      '%default' => \expGraphQL::intSetting( 'DefaultListLimit', 25 ) ) ) ),
            array( 'label' => $t( 'Requests per user or key' ), 'value' => $rate( \expGraphQL::setting( 'RateLimit', 600 ) ) ),
            array( 'label' => $t( 'Requests per anonymous address' ), 'value' => $rate( \expGraphQL::setting( 'RateLimitAnonymous', 120 ) ) ),
            array( 'label' => $t( 'Introspection' ), 'value' => (string)\expGraphQL::setting( 'Introspection', 'signed-in' ) ),
            array( 'label' => $t( 'Persisted queries only' ), 'value' => (string)\expGraphQL::setting( 'PersistedQueriesOnly', 'disabled' ) ),
            array( 'label' => $t( 'Largest query' ), 'value' => $t( '%bytes bytes', array( '%bytes' => \expGraphQL::intSetting( 'MaxQueryLength', \expGraphQLServer::MAX_QUERY_BYTES ) ) ) ),
            array( 'label' => $t( 'Largest upload' ), 'value' => $t( '%bytes bytes', array( '%bytes' => \expGraphQLUpload::maxBytes() ) ) ),
        );
    }

    /**
     * The webhooks for the table of the page: their settings, whether their signing secret is set (never its value),
     * and how their deliveries go.
     *
     * @param \expGraphQLWebhooks $webhooks
     * @return array[]
     */
    protected static function webhooks( \expGraphQLWebhooks $webhooks )
    {
        $stats = $webhooks->stats();
        $list = array();
        foreach ( $webhooks->all() as $name => $endpoint )
        {
            $warnings = array();
            foreach ( $endpoint['warnings'] as $warning )
                if ( preg_match( '/^event (\S+):/', $warning, $m ) )
                    $warnings[$m[1]] = $warning;
            $list[] = array( 'name' => $name, 'url' => $endpoint['url'], 'events' => $endpoint['events'], 'siteaccesses' => $endpoint['siteAccesses'],
                             'classes' => $endpoint['classes'], 'enabled' => $endpoint['enabled'], 'problem' => $endpoint['problem'],
                             'delivery' => $endpoint['delivery'],
                             'warnings' => $warnings,
                             'secret_set' => class_exists( '\expSecrets' ) && \expSecrets::has( $endpoint['secret'] ),
                             'waiting' => isset( $stats[$name] ) ? (int)$stats[$name]['waiting'] : 0,
                             'failed' => isset( $stats[$name] ) ? (int)$stats[$name]['failed'] : 0,
                             'last' => isset( $stats[$name]['last'] ) ? $stats[$name]['last'] : null );
        }
        return $list;
    }

    /**
     * The actions of the webhooks section (webhook/manage, or graphql/administrate): add one (the signing secret made and shown once),
     * send one a test event now, remove one.
     *
     * @param \eZHTTPTool $http
     * @param callable $t
     * @param callable $first
     * @return array[]|null the messages; null when no webhook button was pressed
     */
    protected static function webhookAction( \eZHTTPTool $http, $t, $first )
    {
        $webhooks = \expGraphQLWebhooks::fromSettings();
        $all = $webhooks->all();
        if ( $http->hasPostVariable( 'AddWebhookButton' ) )
        {
            $name = trim( (string)$http->postVariable( 'WebhookName' ) );
            $siteAccess = trim( (string)$http->postVariable( 'WebhookSiteAccess' ) );
            $events = \expGraphQLSetup::webhookEventsOfForm( (array)( $http->hasPostVariable( 'WebhookEvents' ) ? $http->postVariable( 'WebhookEvents' ) : array() ) );
            $settings = array( 'URL' => trim( (string)$http->postVariable( 'WebhookURL' ) ), 'Events' => $events,
                               'SiteAccessList' => $siteAccess !== '' && in_array( $siteAccess, \expIniEditor::knownSiteAccesses(), true ) ? array( $siteAccess ) : array() );
            try
            {
                $saved = \expGraphQLWebhooks::save( $name, $settings );
            }
            catch ( \expGraphQLError $e )
            {
                return array( array( 'kind' => 'bad', 'text' => $t( 'The webhook could not be added: %error', array( '%error' => $e->getMessage() ) ) ) );
            }
            if ( $saved['state'] === 'not_written' )
                return array( array( 'kind' => 'bad', 'text' => $t( 'The webhook could not be added: %error', array( '%error' => $saved['error'] ) ) ) );
            if ( $saved['state'] === 'kept' )
                return array( array( 'kind' => 'ok', 'text' => $t( 'The webhook %name was changed; its signing secret stays.', array( '%name' => $name ) ) ) );
            if ( $saved['state'] === 'secret_not_stored' )
                return array( array( 'kind' => 'bad', 'text' => $t( 'The signing secret could not be stored (Setup > Secrets).' ) ) );
            return array( array( 'kind' => 'ok', 'text' => $t( 'The webhook %name was added. Its signing secret, shown this once: %secret', array( '%name' => $name, '%secret' => $saved['secret'] ) ) ) );
        }
        if ( $http->hasPostVariable( 'TestWebhookButton' ) )
        {
            $name = $first( 'TestWebhookButton' );
            if ( !isset( $all[$name] ) )
                return array( array( 'kind' => 'bad', 'text' => $t( 'There is no webhook %name.', array( '%name' => $name ) ) ) );
            $result = $webhooks->sendTest( $name );
            if ( $result['error'] !== null )
                return array( array( 'kind' => 'bad', 'text' => $t( 'The webhook %name did not answer: %error', array( '%name' => $name, '%error' => $result['error'] ) ) ) );
            return array( array( 'kind' => 'ok', 'text' => $t( 'The webhook %name answered %status in %ms ms.', array( '%name' => $name, '%status' => $result['status'], '%ms' => $result['ms'] ) ) ) );
        }
        if ( $http->hasPostVariable( 'RemoveWebhookButton' ) )
        {
            $name = $first( 'RemoveWebhookButton' );
            $confirmed = $http->hasPostVariable( 'ConfirmRemoveWebhook' ) ? (array)$http->postVariable( 'ConfirmRemoveWebhook' ) : array();
            if ( !isset( $all[$name] ) )
                return array( array( 'kind' => 'bad', 'text' => $t( 'There is no webhook %name.', array( '%name' => $name ) ) ) );
            if ( !isset( $confirmed[$name] ) )
                return array( array( 'kind' => 'warn', 'text' => $t( 'Tick the box beside the webhook to remove it.' ) ) );
            $error = \expGraphQLWebhooks::removeEndpoint( $all[$name] );
            if ( $error !== null )
                return array( array( 'kind' => 'bad', 'text' => $t( 'The settings could not be written: %error', array( '%error' => $error ) ) ) );
            return array( array( 'kind' => 'ok', 'text' => $t( 'The webhook %name was removed.', array( '%name' => $name ) ) ) );
        }
        return null;
    }

    /**
     * The actions of the page: the webhooks section's with webhook/manage (or graphql/administrate), the rest with
     * graphql/administrate.
     *
     * @param \eZHTTPTool $http
     * @param bool $canAdministrate graphql/administrate
     * @param bool $canManageWebhooks expGraphQLWebhooks::mayManage()
     * @return array[] the messages: kind (ok, warn, bad), text
     */
    protected static function act( \eZHTTPTool $http, $canAdministrate = true, $canManageWebhooks = true )
    {
        $t = function ( $text, array $params = array() ) { return \ezpI18n::tr( 'design/admin/graphql', $text, null, $params ); };
        $known = \expIniEditor::knownSiteAccesses();
        $first = function ( $name ) use ( $http ) {
            $keys = array_keys( (array)$http->postVariable( $name ) );
            return isset( $keys[0] ) ? (string)$keys[0] : '';
        };
        $webhookMessages = $canManageWebhooks ? self::webhookAction( $http, $t, $first ) : null;
        if ( $webhookMessages !== null )
            return $webhookMessages;
        if ( !$canAdministrate )
            return array();
        $changes = null;
        $done = '';
        foreach ( array( 'EnableButton' => array( false, true ), 'DisableButton' => array( false, false ),
                         'MutationsOnButton' => array( true, true ), 'MutationsOffButton' => array( true, false ) ) as $button => $what )
        {
            if ( !$http->hasPostVariable( $button ) )
                continue;
            $siteAccess = $first( $button );
            if ( !in_array( $siteAccess, $known, true ) )
                return array( array( 'kind' => 'bad', 'text' => $t( 'There is no siteaccess %siteaccess.', array( '%siteaccess' => $siteAccess ) ) ) );
            list( $mutationsOnly, $on ) = $what;
            if ( $mutationsOnly )
                $changes = \expGraphQLSetup::mutationChanges( array( $siteAccess ), $on );
            else if ( $on )
                $changes = \expGraphQLSetup::enableChanges( array( $siteAccess ), array(), false );
            else
                $changes = \expGraphQLSetup::disableChanges( array( $siteAccess ), false );
            $done = $mutationsOnly ? ( $on ? $t( 'The mutations are switched on in %siteaccess.', array( '%siteaccess' => $siteAccess ) )
                                           : $t( 'The mutations are switched off in %siteaccess.', array( '%siteaccess' => $siteAccess ) ) )
                                   : ( $on ? $t( 'The GraphQL API is switched on in %siteaccess.', array( '%siteaccess' => $siteAccess ) )
                                           : $t( 'The GraphQL API is switched off in %siteaccess.', array( '%siteaccess' => $siteAccess ) ) );
        }
        if ( $changes !== null )
        {
            $result = \expGraphQLSetup::apply( $changes, false );
            if ( !$result['ok'] )
            {
                $errors = array();
                foreach ( $result['files'] as $file )
                    if ( $file['error'] !== null )
                        $errors[] = $file['path'] . ': ' . $file['error'];
                return array( array( 'kind' => 'bad', 'text' => $t( 'The settings could not be written: %error', array( '%error' => implode( '; ', $errors ) ) ) ) );
            }
            return array( array( 'kind' => 'ok', 'text' => $done ) );
        }
        if ( $http->hasPostVariable( 'ClearCacheButton' ) )
        {
            $removed = \expGraphQLResponseCache::forInstallation()->clear();
            return array( array( 'kind' => 'ok', 'text' => $t( 'The response cache was cleared: %count answers removed.', array( '%count' => $removed ) ) ) );
        }
        if ( $http->hasPostVariable( 'RemovePersistedButton' ) )
        {
            $hash = $first( 'RemovePersistedButton' );
            $confirmed = $http->hasPostVariable( 'ConfirmRemovePersisted' ) ? (array)$http->postVariable( 'ConfirmRemovePersisted' ) : array();
            if ( !isset( $confirmed[$hash] ) )
                return array( array( 'kind' => 'warn', 'text' => $t( 'Tick the box beside the query to remove it.' ) ) );
            if ( !\expGraphQLPersistedQueries::isHash( $hash ) || !\expGraphQLPersistedQueries::fromSettings()->remove( $hash ) )
                return array( array( 'kind' => 'bad', 'text' => $t( 'The query could not be removed: a query shipped in a directory of PersistedQueryDirectoryList[] is removed with its file.' ) ) );
            \expGraphQLResponseCache::expireIfAvailable();
            return array( array( 'kind' => 'ok', 'text' => $t( 'The persisted query was removed.' ) ) );
        }
        return array();
    }
}

}
?>
