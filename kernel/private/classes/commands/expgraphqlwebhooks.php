<?php
/**
 * @description The webhooks of the GraphQL API: list them, add or change one (with a new signing secret), remove one, move those of settings/override into the database, give one a new signing secret (with a grace period), send a test, send deliveries again, deliver now, read the delivery log; a dry run unless --apply
 * @alias exp:graphql:webhooks
 *
 * File containing the exp:graphql:webhooks command (bin/php/expgraphqlwebhooks.php); guide: doc/eng-us/features/6.0/graphql.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expgraphqlwebhooks extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_ERRORS = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "The webhooks of the GraphQL API\n" .
                                               "Every event of the GraphQL event journal an end point asks for (publish, update, trash, delete, move,\n" .
                                               "hide, reveal, mutation) is POSTed to it as JSON, signed with HMAC-SHA-256 (X-Exponential-Signature,\n" .
                                               "X-Exponential-Timestamp), by the cronjob part graphqlwebhooks, with retries. The end points are\n" .
                                               "settings (graphql.ini [GraphQLWebhooks] EndpointList[] and a block [GraphQLWebhook_<name>] each,\n" .
                                               "written to settings/override) or rows of the table exp_webhook_endpoint (made by the API and\n" .
                                               "Setup > GraphQL; --import moves the settings ones there); the signing secret is kept in the secret\n" .
                                               "store (Setup > Secrets) and shown once, when --add makes it. Nothing is written or sent without --apply.\n" .
                                               "\n" .
                                               "./console exp:graphql:webhooks                                    the list\n" .
                                               "./console exp:graphql:webhooks --add=shop --url=https://shop.example.com/hooks/exponential \\\n" .
                                               "      --events=publish,update,trash --classes=article --siteaccess=eng --apply\n" .
                                               "./console exp:graphql:webhooks --add=search --url=https://search.example.com/hook --payload=query \\\n" .
                                               "      --query=article_for_index --as=indexer --apply\n" .
                                               "./console exp:graphql:webhooks --test=shop --apply                 send a test event now\n" .
                                               "./console exp:graphql:webhooks --deliver --apply                   what the cronjob part does, now\n" .
                                               "./console exp:graphql:webhooks --log --limit=50\n" .
                                               "./console exp:graphql:webhooks --rotate=shop --grace=86400 --apply  a new signing secret; the old one\n" .
                                               "      signs beside it for the grace period (seconds, at most 604800 = 7 days; 0 or none: gone at once)\n" .
                                               "./console exp:graphql:webhooks --replay=1764936000123456-1a2b3c4d --apply   send one delivery again\n" .
                                               "./console exp:graphql:webhooks --replay=shop --from=2026-12-01T00:00:00Z --to=2026-12-02T00:00:00Z \\\n" .
                                               "      --result=gave-up --apply                                   the deliveries of a time range (at most 7 days, 100)\n" .
                                               "A replay keeps the delivery id (receivers de-duplicate by it), goes through the outbox and never sends an\n" .
                                               "event meant for one recipient; the same rules as webhooks.replay of the API.\n" .
                                               "./console exp:graphql:webhooks --remove=shop --apply\n" .
                                               "./console exp:graphql:webhooks --import                         which end points of graphql.ini would move\n" .
                                               "./console exp:graphql:webhooks --import=shop --apply             move one into the table (all: --import --apply);\n" .
                                               "      same settings and secret name, the secret stays in the store; its block leaves settings/override\n" .
                                               "\n" .
                                               "Exit code: 0 done (or shown); 1 a file could not be written, a secret not stored, or the test was\n" .
                                               "not answered with 2xx, or a delivery could not be sent again; 2 wrong options (an unknown webhook, a URL or an\n" .
                                               "event that is not one, a delivery that is not there, a time range over 7 days).",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[list][add:][remove:][import;][test:][rotate:][grace:][replay:][from:][to:][result:][deliver][log][url:][events:][siteaccess:][classes:][subtree:][payload:][delivery:][query:][as:][secret-name:][limit:][format:][apply]', '',
                                   array( 'list' => 'list the webhooks (the default)',
                                          'add' => 'add the webhook of this name, or change it (lower case letters, digits and _)',
                                          'remove' => 'remove the webhook of this name (and its signing secret)',
                                          'import' => 'move the end points of graphql.ini (settings/override) into the table exp_webhook_endpoint; a name: only that one',
                                          'test' => 'send a test event (ping) to the webhook of this name',
                                          'rotate' => 'give the webhook of this name a new signing secret, shown this once',
                                          'grace' => 'seconds the old signing secret keeps signing beside the new one (--rotate; 0 to 604800; default 0)',
                                          'replay' => 'a delivery id: send it again; a webhook name with --from and --to: its deliveries of that time',
                                          'from' => 'the start of the time range (--replay=<name>), ISO 8601, inclusive',
                                          'to' => 'the end of the time range (--replay=<name>), ISO 8601, inclusive; at most 7 days after --from',
                                          'result' => 'which deliveries of the range by their last attempt (--replay=<name>): gave-up (the default), sent or any',
                                          'deliver' => 'read the journal and send the deliveries that are due, as the cronjob part does',
                                          'log' => 'the last lines of the delivery log',
                                          'url' => 'the end point (--add): http:// or https://',
                                          'events' => 'the events it wants (--add), comma separated: publish, update, trash, delete, move, hide, reveal, mutation, package kinds (newsletter.subscription.confirmed) or their namespace (newsletter.*); none: every core event',
                                          'siteaccess' => 'only content of these siteaccesses (their root node and languages), comma separated',
                                          'classes' => 'only these class identifiers, comma separated',
                                          'subtree' => 'only content at or below these node ids, comma separated',
                                          'payload' => 'event (the default): the event and its ids; query: the answer of a persisted query',
                                          'delivery' => 'outbox (the default): files sent by the cronjob part; queue: a job of the job queue (expqueue) per delivery',
                                          'query' => 'the name or SHA-256 of the persisted query (--payload=query)',
                                          'as' => 'the user the persisted query runs as (a login; default: anonymous)',
                                          'secret-name' => 'the name of the signing secret in the secret store, or env:VARIABLE (default graphql.webhook.<name>)',
                                          'limit' => 'lines of the delivery log (--log; default 20)',
                                          'format' => 'text (the default) or json (the list, --log)',
                                          'apply' => 'write and send; without it nothing is changed' ) );
        $format = isset( $options['format'] ) && $options['format'] ? (string)$options['format'] : 'text';
        if ( $format !== 'text' && $format !== 'json' )
            $this->usage( "--format must be text or json: $format" );
        $apply = !empty( $options['apply'] );
        $out = $this->cli();
        $webhooks = \expGraphQLWebhooks::fromSettings();
        if ( \expGraphQL::setting( 'Enabled', 'disabled' ) !== 'enabled' )
            $out->warning( 'WARN the GraphQL API is switched off: no events are written and nothing is sent (./console exp:graphql:enable)' );

        if ( isset( $options['add'] ) && $options['add'] !== false && $options['add'] !== '' )
            $this->add( (string)$options['add'], $options, $apply );
        if ( isset( $options['remove'] ) && $options['remove'] !== false && $options['remove'] !== '' )
            $this->remove( $webhooks, (string)$options['remove'], $apply );
        if ( array_key_exists( 'import', $options ) && $options['import'] !== false && $options['import'] !== null )
            $this->import( $options['import'] === true || $options['import'] === '' ? null : (string)$options['import'], $apply, $format );
        if ( isset( $options['test'] ) && $options['test'] !== false && $options['test'] !== '' )
            $this->test( $webhooks, (string)$options['test'], $apply );
        if ( isset( $options['rotate'] ) && $options['rotate'] !== false && $options['rotate'] !== '' )
            $this->rotate( $webhooks, (string)$options['rotate'], $options, $apply, $format );
        if ( isset( $options['replay'] ) && $options['replay'] !== false && $options['replay'] !== '' )
            $this->replay( $webhooks, (string)$options['replay'], $options, $apply, $format );
        if ( !empty( $options['deliver'] ) )
            $this->deliver( $webhooks, $apply );
        if ( !empty( $options['log'] ) )
        {
            $limit = isset( $options['limit'] ) && ctype_digit( (string)$options['limit'] ) ? max( 1, (int)$options['limit'] ) : 20;
            $lines = $webhooks->recent( $limit );
            if ( $format === 'json' )
                $out->output( json_encode( array( 'schema' => \expGraphQLWebhooks::SCHEMA, 'deliveries' => $lines ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
            else
            {
                foreach ( $lines as $line )
                    $out->output( sprintf( '%s  %-16s %-9s %-8s try %d  %3s %5d ms  %s', date( 'Y-m-d H:i:s', (int)$line['time'] ), $line['endpoint'], $line['event'],
                                           $line['result'], (int)$line['attempt'], $line['status'] ? (string)$line['status'] : '-', (int)$line['ms'],
                                           isset( $line['error'] ) ? (string)$line['error'] : '' ) );
                $out->output( 'PASS ' . count( $lines ) . ' lines of the delivery log' );
            }
            $this->shutdown( self::EXIT_OK );
        }

        $stats = $webhooks->stats();
        $list = array();
        foreach ( $webhooks->all() as $name => $endpoint )
        {
            $secret = $endpoint['secret'];
            $list[] = array( 'name' => $name, 'url' => $endpoint['url'], 'events' => $endpoint['events'], 'siteAccesses' => $endpoint['siteAccesses'],
                             'classes' => $endpoint['classes'], 'subtrees' => $endpoint['subtrees'], 'payload' => $endpoint['payload'], 'delivery' => $endpoint['delivery'],
                             'query' => $endpoint['query'], 'secret' => $secret, 'secretSet' => class_exists( '\expSecrets' ) && \expSecrets::has( $secret ),
                             'enabled' => $endpoint['enabled'], 'problem' => $endpoint['problem'], 'warnings' => $endpoint['warnings'], 'source' => $endpoint['source'],
                             'waiting' => isset( $stats[$name] ) ? $stats[$name]['waiting'] : 0, 'failed' => isset( $stats[$name] ) ? $stats[$name]['failed'] : 0,
                             'last' => isset( $stats[$name] ) ? $stats[$name]['last'] : null );
        }
        if ( $format === 'json' )
            $out->output( json_encode( array( 'schema' => \expGraphQLWebhooks::SCHEMA, 'webhooks' => $list ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        else
        {
            foreach ( $list as $w )
            {
                $out->output( sprintf( '%-16s %-8s %-5s %s', $w['name'], $w['problem'] !== '' ? 'BROKEN' : ( $w['enabled'] ? 'on' : 'off' ), $w['source'], $w['url'] ) );
                $out->output( '                 events ' . ( $w['events'] ? implode( ',', $w['events'] ) : 'all' )
                              . ( $w['siteAccesses'] ? '; siteaccesses ' . implode( ',', $w['siteAccesses'] ) : '' )
                              . ( $w['classes'] ? '; classes ' . implode( ',', $w['classes'] ) : '' )
                              . ( $w['subtrees'] ? '; subtrees ' . implode( ',', $w['subtrees'] ) : '' )
                              . '; payload ' . $w['payload'] . ( $w['payload'] === 'query' ? ' ' . $w['query'] : '' )
                              . '; delivery ' . $w['delivery'] );
                $out->output( '                 secret ' . $w['secret'] . ( $w['secretSet'] ? ' (set)' : ' (NOT SET)' ) . '; ' . $w['waiting'] . ' waiting, '
                              . $w['failed'] . ' given up' . ( $w['last'] ? '; last ' . $w['last']['result'] . ' ' . date( 'Y-m-d H:i', (int)$w['last']['time'] ) : '' ) );
                if ( $w['problem'] !== '' )
                    $out->output( '                 problem: ' . $w['problem'] );
                foreach ( $w['warnings'] as $warning )
                    $out->output( '                 warning: ' . $warning );
            }
            foreach ( \expGraphQLWebhooks::shadowed() as $name )
                $out->warning( "WARN the table has a webhook $name too; graphql.ini has one of that name, which is used" );
            $out->output( 'PASS ' . count( $list ) . ' webhooks' );
        }
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * --add: the settings of the end point and, for a new one or a secret not set yet, a new signing secret.
     */
    protected function add( $name, array $options, $apply )
    {
        $out = $this->cli();
        if ( !preg_match( \expGraphQLWebhooks::NAME_PATTERN, $name ) )
            $this->usage( "--add: the name must be lower case letters, digits and _, starting with a letter: $name" );
        if ( empty( $options['url'] ) )
            $this->usage( '--add needs --url' );
        $settings = array( 'URL' => (string)$options['url'], 'Events' => Expgraphqlenable::listOption( $options, 'events' ),
                           'SiteAccessList' => Expgraphqlenable::listOption( $options, 'siteaccess' ), 'ClassList' => Expgraphqlenable::listOption( $options, 'classes' ),
                           'SubtreeList' => Expgraphqlenable::listOption( $options, 'subtree' ),
                           'Secret' => isset( $options['secret-name'] ) && $options['secret-name'] ? (string)$options['secret-name'] : '',
                           'Payload' => isset( $options['payload'] ) && $options['payload'] ? (string)$options['payload'] : 'event',
                           'Query' => isset( $options['query'] ) && $options['query'] ? (string)$options['query'] : '',
                           'QueryUser' => isset( $options['as'] ) && $options['as'] ? (string)$options['as'] : '' );
        if ( isset( $options['delivery'] ) && $options['delivery'] )
        {
            if ( !in_array( (string)$options['delivery'], array( 'outbox', 'queue' ), true ) )
                $this->usage( '--delivery must be outbox or queue: ' . $options['delivery'] );
            $settings['Delivery'] = (string)$options['delivery'];
        }
        $known = \expIniEditor::knownSiteAccesses();
        foreach ( $settings['SiteAccessList'] as $siteAccess )
            if ( !in_array( $siteAccess, $known, true ) )
                $this->usage( "--siteaccess: there is no siteaccess $siteAccess" );
        foreach ( $settings['SubtreeList'] as $node )
            if ( !ctype_digit( (string)$node ) )
                $this->usage( "--subtree: not a node id: $node" );
        if ( $settings['QueryUser'] !== '' && !\eZUser::fetchByName( $settings['QueryUser'] ) instanceof \eZUser )
            $this->usage( '--as: no user with the login ' . $settings['QueryUser'] );
        try
        {
            $changes = \expGraphQLWebhooks::addChanges( $name, $settings );
        }
        catch ( \expGraphQLError $e )
        {
            $this->usage( '--add: ' . $e->getMessage() );
        }
        $endpoint = \expGraphQLWebhooks::endpoint( $name, $settings );
        $env = strpos( $endpoint['secret'], 'env:' ) === 0;
        $needsSecret = !$env && !\expSecrets::has( $endpoint['secret'] );
        $result = \expGraphQLSetup::apply( $changes, !$apply );
        $failed = Expgraphqlenable::report( $out, $result, $apply );
        if ( !$apply )
        {
            if ( $needsSecret )
                $out->output( 'DRY RUN would make a signing secret and keep it in the secret store as ' . $endpoint['secret'] );
            $out->output( 'DRY RUN nothing written; run again with --apply' );
            $this->shutdown( self::EXIT_OK );
        }
        if ( $failed )
            $this->shutdown( self::EXIT_ERRORS );
        \expGraphQLWebhooks::fromSettings()->startCursor();
        if ( $env )
            $out->output( 'PASS the signing secret is read from the environment variable ' . substr( $endpoint['secret'], 4 ) );
        else if ( !$needsSecret )
            $out->output( 'PASS the signing secret ' . $endpoint['secret'] . ' is kept as it is (Setup > Secrets replaces it)' );
        else
        {
            $secret = \expGraphQLWebhooks::newSecret();
            if ( !\expGraphQLWebhooks::storeSecret( $endpoint, $secret ) )
            {
                $out->error( 'FAIL the signing secret could not be stored (the secret store: Setup > Secrets, the sodium extension)' );
                $this->shutdown( self::EXIT_ERRORS );
            }
            $out->output( 'PASS the signing secret, kept in the secret store as ' . $endpoint['secret'] . " and shown this once:\n\n    " . $secret
                          . "\n\nThe receiver checks X-Exponential-Signature: sha256=<hex HMAC-SHA-256(secret, X-Exponential-Timestamp + \".\" + body)>." );
        }
        $out->output( 'PASS the webhook ' . $name . ' gets what happens from now on; ./console exp:graphql:webhooks --test=' . $name . ' --apply sends a test' );
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * --remove: its settings, and its secret when it is the default one in the store.
     */
    protected function remove( \expGraphQLWebhooks $webhooks, $name, $apply )
    {
        $out = $this->cli();
        $all = $webhooks->all();
        if ( !isset( $all[$name] ) )
            $this->usage( "--remove: no webhook $name" );
        if ( $all[$name]['source'] === 'table' )
        {
            $failed = false;
            if ( !$apply )
                $out->output( "DRY RUN would remove the row of $name from the table exp_webhook_endpoint" );
            else if ( ( $error = \expGraphQLWebhooks::removeEndpoint( array( 'secret' => '' ) + $all[$name] ) ) !== null )
            {
                $out->error( 'FAIL ' . $error );
                $failed = true;
            }
        }
        else
        {
            $result = \expGraphQLSetup::apply( \expGraphQLWebhooks::removeChanges( $name ), !$apply );
            $failed = Expgraphqlenable::report( $out, $result, $apply );
        }
        $secret = $all[$name]['secret'];
        $ownSecret = $secret === \expGraphQLWebhooks::defaultSecretName( $name ) && \expSecrets::has( $secret );
        if ( !$apply )
        {
            if ( $ownSecret )
                $out->output( 'DRY RUN would remove the signing secret ' . $secret . ' from the secret store' );
            $out->output( 'DRY RUN nothing written; run again with --apply' );
            $this->shutdown( self::EXIT_OK );
        }
        if ( $failed )
            $this->shutdown( self::EXIT_ERRORS );
        if ( $ownSecret && \expSecrets::remove( $secret ) )
            $out->output( 'PASS removed the signing secret ' . $secret );
        // the previous secret of a rotation still in its grace period goes with it, as webhooks.delete does
        if ( $webhooks->graceUntil( $name ) !== null )
            $out->output( 'PASS removed the previous signing secret of the last rotation' );
        $webhooks->forgetRotation( $name );
        $out->output( "PASS the webhook $name is removed; deliveries still waiting for it are given up at the next run" );
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * --import: the end points of graphql.ini as rows of exp_webhook_endpoint (expGraphQLWebhooks::importIni()).
     *
     * @param string|null $name only this one
     */
    protected function import( $name, $apply, $format )
    {
        $out = $this->cli();
        if ( $name !== null && !preg_match( \expGraphQLWebhooks::NAME_PATTERN, $name ) )
            $this->usage( "--import: not a webhook name: $name" );
        $report = \expGraphQLWebhooks::importIni( $name === null ? null : array( $name ), !$apply );
        if ( $name !== null && isset( $report[$name] ) && $report[$name]['state'] === 'not_found' )
            $this->usage( "--import: graphql.ini has no webhook $name" );
        $failed = false;
        if ( $format === 'json' )
            $out->output( json_encode( array( 'schema' => \expGraphQLWebhooks::SCHEMA, 'import' => $report, 'applied' => $apply ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
        foreach ( $report as $endpoint => $item )
        {
            $failed = $failed || in_array( $item['state'], array( 'not_written', 'broken' ), true );
            if ( $format === 'json' )
                continue;
            switch ( $item['state'] )
            {
                case 'would_import':
                    $out->output( "DRY RUN would move $endpoint into the table and take its block out of settings/override" );
                    break;
                case 'imported':
                    $out->output( "PASS $endpoint is a row of exp_webhook_endpoint now; its signing secret, cursor and waiting deliveries stay" );
                    break;
                case 'exists':
                    $out->output( "SKIP $endpoint: the table has a row of that name already; nothing changed" );
                    break;
                case 'kept_in_settings':
                    $out->warning( "WARN $endpoint is in the table, but " . $item['error'] );
                    break;
                default:
                    $out->error( "FAIL $endpoint: " . $item['state'] . ( $item['error'] ? ' (' . $item['error'] . ')' : '' ) );
            }
        }
        if ( $format !== 'json' )
        {
            if ( !$report )
                $out->output( 'PASS graphql.ini has no webhook to move' );
            else if ( !$apply )
                $out->output( 'DRY RUN nothing written; run again with --apply' );
        }
        $this->shutdown( $failed ? self::EXIT_ERRORS : self::EXIT_OK );
    }

    /**
     * --test: the request of a test event, shown (dry run) or sent now.
     */
    protected function test( \expGraphQLWebhooks $webhooks, $name, $apply )
    {
        $out = $this->cli();
        $all = $webhooks->all();
        if ( !isset( $all[$name] ) )
            $this->usage( "--test: no webhook $name" );
        if ( $all[$name]['problem'] !== '' )
            $this->usage( "--test: the webhook $name cannot be used: " . $all[$name]['problem'] );
        if ( !$apply )
        {
            list( $body, $headers ) = $webhooks->request( $all[$name], \expGraphQLWebhooks::pingEvent(), 'test', 1, 'not-the-secret' );
            $out->output( 'DRY RUN would POST to ' . $all[$name]['url'] );
            foreach ( \expGraphQLWebhooks::maskSignature( $headers ) as $header )
                $out->output( '    ' . $header );
            $out->output( '    ' );
            $out->output( '    ' . $body );
            $out->output( 'DRY RUN nothing sent; run again with --apply' );
            $this->shutdown( self::EXIT_OK );
        }
        $result = $webhooks->sendTest( $name );
        if ( $result['error'] !== null )
        {
            $out->error( 'FAIL ' . $all[$name]['url'] . ': ' . $result['error'] . ' (' . $result['ms'] . ' ms)' );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $out->output( 'PASS ' . $all[$name]['url'] . ' answered ' . $result['status'] . ' in ' . $result['ms'] . ' ms' );
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * --rotate: a new signing secret through expGraphQLWebhooks::rotate(), as webhooks.secret.rotate does.
     */
    protected function rotate( \expGraphQLWebhooks $webhooks, $name, array $options, $apply, $format )
    {
        $out = $this->cli();
        $grace = 0;
        if ( isset( $options['grace'] ) && $options['grace'] !== false && $options['grace'] !== '' )
        {
            if ( !ctype_digit( (string)$options['grace'] ) || (int)$options['grace'] > \expGraphQLWebhooks::GRACE_MAX )
                $this->usage( '--grace must be seconds from 0 to ' . \expGraphQLWebhooks::GRACE_MAX . ' (7 days): ' . $options['grace'] );
            $grace = (int)$options['grace'];
        }
        $refusal = $webhooks->rotateRefusal( $name );
        if ( $refusal !== null )
            $this->usage( '--rotate: ' . $refusal[1] );
        $running = $webhooks->graceUntil( $name );
        if ( !$apply )
        {
            $out->output( 'DRY RUN would give the webhook ' . $name . ' a new signing secret (shown once) in the secret store as ' . $webhooks->all()[$name]['secret'] );
            $out->output( $grace > 0 ? 'DRY RUN the old secret would sign beside it until ' . gmdate( 'Y-m-d\TH:i:s\Z', time() + $grace )
                                     : 'DRY RUN the old secret would be gone at once (--grace=<seconds> keeps it signing for a while)' );
            if ( $running !== null )
                $out->output( 'DRY RUN the grace period of the last rotation (until ' . gmdate( 'Y-m-d\TH:i:s\Z', $running ) . ') would end now' );
            $out->output( 'DRY RUN nothing written; run again with --apply' );
            $this->shutdown( self::EXIT_OK );
        }
        $rotated = $webhooks->rotate( $name, $grace );
        if ( $rotated === null )
        {
            $out->error( 'FAIL the new signing secret could not be stored (the secret store: Setup > Secrets, the sodium extension)' );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $until = $rotated['graceUntil'] !== null ? gmdate( 'Y-m-d\TH:i:s\Z', (int)$rotated['graceUntil'] ) : null;
        if ( $format === 'json' )
        {
            $out->output( json_encode( array( 'schema' => \expGraphQLWebhooks::SCHEMA, 'name' => $name, 'secret' => $rotated['secret'], 'graceUntil' => $until ),
                                       JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
            $this->shutdown( self::EXIT_OK );
        }
        $out->output( 'PASS the new signing secret of ' . $name . ", shown this once:\n\n    " . $rotated['secret'] . "\n" );
        $out->output( $until !== null ? 'PASS until ' . $until . ' every delivery carries both signatures (X-Exponential-Signature: sha256=<new>, sha256=<old>); then only the new one'
                                      : 'PASS the old secret is gone; every delivery from now on, waiting ones included, is signed with the new one' );
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * --replay: one delivery, or the deliveries of a webhook in a time range, through expGraphQLWebhooks::replay()
     * and replayRange(), as webhooks.replay does; a dry run checks each without writing.
     */
    protected function replay( \expGraphQLWebhooks $webhooks, $what, array $options, $apply, $format )
    {
        $out = $this->cli();
        $has = function ( $key ) use ( $options ) {
            return isset( $options[$key] ) && $options[$key] !== false && $options[$key] !== '';
        };
        if ( \expGraphQLWebhooks::isDeliveryId( $what ) )
        {
            if ( $has( 'from' ) || $has( 'to' ) || $has( 'result' ) )
                $this->usage( '--replay: name one delivery, or a webhook with --from and --to; not both' );
            $answer = $webhooks->replay( $what, !$apply );
            if ( $answer['reason'] === 'not_found' )
                $this->usage( "--replay: there is no delivery $what in the outbox, the failed deliveries or the log" );
            $answer = array( 'items' => array( $answer ), 'more' => false );
        }
        else
        {
            if ( !isset( $webhooks->all()[$what] ) )
                $this->usage( "--replay: neither a delivery id (<digits>-<8 hex>) nor a webhook: $what" );
            if ( !$has( 'from' ) || !$has( 'to' ) )
                $this->usage( '--replay=<webhook> needs --from and --to' );
            $result = $has( 'result' ) ? (string)$options['result'] : 'gave-up';
            if ( !in_array( $result, array( 'gave-up', 'sent', 'any' ), true ) )
                $this->usage( '--result must be gave-up, sent or any: ' . $result );
            $from = strtotime( (string)$options['from'] );
            $to = strtotime( (string)$options['to'] );
            $problem = \expGraphQLWebhooks::replayRangeProblem( $from, $to );
            if ( $problem !== null )
                $this->usage( '--from, --to: ' . $problem );
            $answer = $webhooks->replayRange( $what, $from, $to, $result, !$apply );
        }
        if ( $format === 'json' )
        {
            $out->output( json_encode( array( 'schema' => \expGraphQLWebhooks::SCHEMA, 'dryRun' => !$apply ) + $answer,
                                       JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        }
        else
        {
            foreach ( $answer['items'] as $item )
                $out->output( sprintf( '%s  %-16s %s', $item['delivery'], $item['endpoint'] !== null ? $item['endpoint'] : '-',
                                       $item['reason'] !== null ? 'not sent: ' . self::reasonText( $item['reason'] )
                                                                : ( $apply ? 'queued in the outbox' : 'would be queued' ) ) );
            if ( $answer['more'] )
                $out->output( 'WARN the range held more than ' . \expGraphQLWebhooks::REPLAY_MAX . ' deliveries: replay the rest with a later --from' );
        }
        $queued = 0;
        foreach ( $answer['items'] as $item )
            if ( $item['reason'] === null )
                $queued++;
        $refused = count( $answer['items'] ) - $queued;
        if ( !$apply )
        {
            $out->output( 'DRY RUN ' . $queued . ' deliveries would be sent again, ' . $refused . ' not; nothing written; run again with --apply' );
            $this->shutdown( self::EXIT_OK );
        }
        $out->output( ( $refused ? 'FAIL ' : 'PASS ' ) . $queued . ' deliveries queued again, ' . $refused . ' not; the cronjob part graphqlwebhooks (or --deliver --apply) sends them' );
        $this->shutdown( $refused ? self::EXIT_ERRORS : self::EXIT_OK );
    }

    /**
     * @param string $reason a reason of expGraphQLWebhooks::replay()
     * @return string
     */
    public static function reasonText( $reason )
    {
        $texts = array( 'pending' => 'it is still waiting in the outbox', 'not_found' => 'no such delivery',
                        'endpoint_gone' => 'the webhook is no longer configured', 'event_gone' => 'the journal no longer keeps its event (or it was a test ping)',
                        'recipient_only' => 'its event is meant for one recipient and never goes to a webhook',
                        'not_wanted' => 'the webhook no longer asks for its event', 'not_written' => 'the outbox could not be written' );
        return isset( $texts[$reason] ) ? $texts[$reason] : $reason;
    }

    /**
     * --deliver: the cronjob part's work, now.
     */
    protected function deliver( \expGraphQLWebhooks $webhooks, $apply )
    {
        $out = $this->cli();
        if ( !$apply )
        {
            $out->output( 'DRY RUN ' . count( $webhooks->outbox() ) . ' deliveries in the outbox; the journal is read from '
                          . ( $webhooks->cursor() !== null ? $webhooks->cursor() : 'its end (first run)' ) . '; run again with --apply to send' );
            $this->shutdown( self::EXIT_OK );
        }
        $dispatched = $webhooks->dispatch();
        $delivered = $webhooks->deliver();
        $out->output( sprintf( 'PASS %d events read, %d deliveries queued; %d sent, %d to try again, %d given up, %d waiting%s',
                               $dispatched['events'], $dispatched['queued'], $delivered['sent'], $delivered['failed'], $delivered['gaveUp'],
                               $delivered['waiting'], $delivered['busy'] ? ' (another run is sending)' : '' ) );
        $this->shutdown( $delivered['failed'] || $delivered['gaveUp'] ? self::EXIT_ERRORS : self::EXIT_OK );
    }

    /**
     * @param string $message
     */
    protected function usage( $message )
    {
        $this->cli()->error( "FAIL $message" );
        $this->shutdown( self::EXIT_USAGE );
    }
}

}
?>
