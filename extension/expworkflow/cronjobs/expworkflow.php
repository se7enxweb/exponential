<?php
/**
 * The cron part "expworkflow" (php runcronjobs.php -s <siteaccess> -q expworkflow, every minute): the sweep that fires
 * overdue timers whose job is lost, hands lost watchers to the watcher logic, recomputes moved dates, publishes the
 * version of an instance in a `published` stage that no kernel process waits for and enables approved accounts.
 * D:add-workflow-jobs-and-timers/10
 *
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

if ( !function_exists( 'expWorkflowCronRun' ) )
{
    /**
     * @param eZDBInterface|null $db
     * @param expWorkflowQueue|null $queue
     * @return array|null counts (checked, timers, watchers, recomputed, published, accounts); null when the tables or expqueue are missing
     */
    function expWorkflowCronRun( $db = null, ?expWorkflowQueue $queue = null )
    {
        $db = $db ?: eZDB::instance();
        $queue = $queue ?: new expWorkflowExpQueue();
        if ( !$queue->available() || expWorkflowSchema::missingTables( $db ) !== array() )
            return null;

        $ini = eZINI::instance( 'expworkflow.ini' );
        $systemUser = (int) $ini->variable( 'Runtime', 'SystemUserID' );
        $watchInterval = (int) $ini->variable( 'Runtime', 'WatchInterval' );
        $repository = new expWorkflowDbInstanceRepository( $db );
        $definitionOf = function ( expWorkflowInstance $i ) use ( $db )
        {
            $rows = $db->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $i->definitionId );
            return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        };
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( $queue ) );
        // Newest published version of the object when it is newer than the instance's, else null.
        $newerVersion = function ( expWorkflowInstance $i )
        {
            $object = eZContentObject::fetch( (int) $i->objectId );
            $current = $object ? $object->currentVersion() : false;
            if ( !$current || (int) $current->attribute( 'status' ) !== eZContentObjectVersion::STATUS_PUBLISHED )
                return null;
            return (int) $current->attribute( 'version' ) > (int) $i->version ? (int) $current->attribute( 'version' ) : null;
        };
        // data_int, as the planner reads it when entering the stage.
        $attributeValue = function ( expWorkflowInstance $i, $version, $attribute )
        {
            $object = eZContentObject::fetch( (int) $i->objectId );
            $v = $object ? $object->version( (int) $version ) : false;
            $map = $v ? $v->dataMap() : array();
            return isset( $map[$attribute] ) ? $map[$attribute]->attribute( 'data_int' ) : null;
        };

        // The translation step needs expai's draft log. D:add-workflow-integrations/7
        $translations = class_exists( 'expWorkflowTranslationDrafts' ) && class_exists( 'eZSiteData' )
            && expWorkflowTranslationDrafts::tableExists( $db )
            ? new expWorkflowTranslationDrafts( $db, $repository ) : null;
        $sweep = new expWorkflowSweep( $repository, $queue,
            new expWorkflowTimerHandler( $repository, $queue, $engine, $definitionOf, $systemUser ),
            new expWorkflowWatchHandler( $repository, $queue, $engine, $definitionOf, $systemUser, $watchInterval > 0 ? $watchInterval : null ),
            $definitionOf, $newerVersion, $attributeValue, $systemUser,
            (int) $ini->variable( 'Runtime', 'CronSweepLimit' ), (int) $ini->variable( 'Runtime', 'SweepGrace' ), null, $translations,
            new class( $db ) { private $db; public function __construct( $db ) { $this->db = $db; }
                public function prune( $olderThan, $limit ) { return expWorkflowDelivery::prune( $olderThan, $limit, $this->db ); } },
            (int) $ini->variable( 'Webhook', 'KeepDeliveryDays' ) );
        // Used mail links leave after 31 days. D:add-workflow-mail-approval-links/11
        $sweep->setMailLinks( new class( $db ) { private $db; public function __construct( $db ) { $this->db = $db; }
            public function prune( $olderThan, $limit ) { return expWorkflowKernelMailLinkPorts::pruneLinks( $olderThan, $limit, $this->db ); } } );
        // Used callback rows leave after 94 days. D:add-workflow-inbound-callbacks/8
        $sweep->setCallbackRows( new class( $db ) { private $db; public function __construct( $db ) { $this->db = $db; }
            public function prune( $olderThan, $limit ) { return expWorkflowKernelCallbackPorts::pruneCallbacks( $olderThan, $limit, $this->db ); } } );
        // Counters of refused callbacks (one file per uuid a client names) leave when idle. D:add-workflow-inbound-callbacks/6
        $sweep->setFailureCounters( new class { public function prune( $olderThan, $limit )
            { return ( new expWorkflowKernelCallbackPorts() )->pruneFailureCounters( $olderThan + expWorkflowSweep::FAILURE_COUNTER_IDLE, $limit ); } } );
        $sweep->setJoinHandler( new expWorkflowJoinHandler( $repository, $engine, $definitionOf ) ); // D:add-workflow-translation-join/5
        $sweep->setPublisher( new expWorkflowStagePublisher( $definitionOf, $db ) );
        $sweep->setAccountEnabler( new expWorkflowAccountEnabler( $definitionOf, $db, null, null, $repository, $systemUser ) );
        // Fact transitions need a lost event or entry check to be caught; the watermark rotates by instance id. D:add-workflow-object-state-trigger/7
        if ( class_exists( 'eZSiteData' ) )
        {
            $sweep->setChecks( new expWorkflowCheckHandler( $repository, $engine, $definitionOf, $systemUser ), new class
            {
                public function get() { $row = eZSiteData::fetchByName( 'expwf_check_id' ); return $row ? (int) $row->attribute( 'value' ) : 0; }
                public function set( $id )
                {
                    $row = eZSiteData::fetchByName( 'expwf_check_id' ) ?: eZSiteData::create( 'expwf_check_id', '' );
                    $row->setAttribute( 'value', (string) (int) $id );
                    $row->store();
                }
            } );
        }
        if ( $ini->hasVariable( 'Runtime', 'SweepMaxAttempts' ) )
            $sweep->setMaxAttempts( (int) $ini->variable( 'Runtime', 'SweepMaxAttempts' ) ); // D:fix-workflow-runtime-robustness/10
        return $sweep->run();
    }
}

// Included by the cron runner ($cli is set); a test includes the file only for the function.
if ( isset( $cli ) )
{
    /** @var eZCLI $cli */
    /** @var bool $isQuiet */
    $counts = expWorkflowCronRun();
    if ( $counts === null )
    {
        $cli->error( 'expworkflow: the tables or expqueue are missing: nothing swept' );
        return;
    }
    if ( empty( $isQuiet ) )
    {
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : '';
        $cli->output( sprintf( 'expworkflow [%s]: %d timer(s) fired, %d watcher(s) handled, %d timer(s) recomputed, %d version(s) published, %d account(s) enabled, %d fact check(s) fired',
            $access, $counts['timers'], $counts['watchers'], $counts['recomputed'], $counts['published'], $counts['accounts'], $counts['checked'] ) );
    }
}
