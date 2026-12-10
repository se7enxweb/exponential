<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/** The array repository with a read of the claimed links, for the mail link unit tests. */
class expWorkflowMailLinkTestRepository extends expWorkflowArrayInstanceRepository
{
    public function mailLinkUsed( $instanceId, $entered, $userId )
    {
        return isset( $this->mailLinks[(int) $instanceId . ':' . (int) $entered . ':' . (int) $userId] );
    }
}

/**
 * Recording ports for expWorkflowMailLinkService: a real engine on an array repository; every call is recorded with
 * the user it ran as. D:add-workflow-mail-approval-links/6
 */
class expWorkflowMailLinkFakePorts implements expWorkflowMailLinkPorts
{
    /** @var expWorkflowMailLinkTestRepository */
    public $repo;
    /** @var expWorkflowEngine */
    public $engine;
    /** @var expWorkflowDefinition|null */
    public $definition;
    public $key = 'k-0123456789abcdef0123456789abcdef';
    public $now = 2000;
    /** requests allowed per address; the fake never forgets */
    public $limit = 100;
    public $hits = array();
    /** @var array user id => user */
    public $users = array( 9 => array( 'id' => 9, 'name' => 'Ann Approver', 'enabled' => true ) );
    /** @var array user id => role ids */
    public $roles = array( 9 => array( 4 ) );
    /** @var array user id => bool */
    public $readable = array( 9 => true );
    /** @var string|null a refusal reason fire() returns instead of asking the engine */
    public $fireReason = null;
    /** @var array[] reason, instance, user */
    public $log = array();
    /** @var array[] method, user it ran as */
    public $calls = array();
    /** @var int 0 outside asUser() */
    public $current = 0;
    /** @var string|null a method that throws when called */
    public $throwIn = null;
    /** @var bool asUser() finds the user gone or disabled (between the check and the switch) */
    public $userGoneInAsUser = false;
    /** @var string the message of that throw */
    public $throwMessage = 'boom';

    public function __construct( expWorkflowDefinition $definition )
    {
        $this->definition = $definition;
        $this->repo = new expWorkflowMailLinkTestRepository();
        $this->engine = new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() );
    }

    private function record( $method )
    {
        $this->calls[] = array( $method, $this->current );
        if ( $method === $this->throwIn )
            throw new RuntimeException( $this->throwMessage );
    }

    /** @return string[] the methods called */
    public function methods()
    {
        return array_map( static function ( $c ) { return $c[0]; }, $this->calls );
    }

    public function allowRequest( $address )
    {
        $this->record( 'allowRequest' );
        $this->hits[$address] = ( $this->hits[$address] ?? 0 ) + 1;
        return $this->hits[$address] <= $this->limit;
    }

    public function linkKey()
    {
        $this->record( 'linkKey' );
        return $this->key;
    }

    public function now()
    {
        return $this->now;
    }

    public function instance( $uuid )
    {
        $this->record( 'instance' );
        return $this->repo->loadByUuid( $uuid );
    }

    public function definition( expWorkflowInstance $instance )
    {
        $this->record( 'definition' );
        return $this->definition;
    }

    public function user( $userId )
    {
        $this->record( 'user' );
        return $this->users[(int) $userId] ?? null;
    }

    public function linkUsed( $instanceId, $entered, $userId )
    {
        $this->record( 'linkUsed' );
        return $this->repo->mailLinkUsed( $instanceId, $entered, $userId );
    }

    public function contentName( expWorkflowInstance $instance )
    {
        $this->record( 'contentName' );
        return 'Annual report';
    }

    public function votes( expWorkflowInstance $instance, $transitionId )
    {
        $this->record( 'votes' );
        return $this->repo->countVotes( $instance->id, (string) $instance->stage, (string) $transitionId );
    }

    public function asUser( $userId, callable $work )
    {
        $this->record( 'asUser' );
        if ( $this->userGoneInAsUser )
            throw new expWorkflowMailLinkUserException( 'user ' . (int) $userId . ' is gone' );
        $before = $this->current;
        $this->current = (int) $userId;
        try
        {
            return $work();
        }
        finally
        {
            $this->current = $before;
        }
    }

    public function canRead( expWorkflowInstance $instance )
    {
        $this->record( 'canRead' );
        return !empty( $this->readable[$this->current] );
    }

    public function personOptions( expWorkflowInstance $instance )
    {
        $this->record( 'personOptions' );
        return array( 'access' => array( 'accessWord' => 'yes' ), 'userRoleIds' => $this->roles[$this->current] ?? array(),
                      'facts' => array( 'class' => 'article' ) );
    }

    public function available( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $options )
    {
        $this->record( 'available' );
        return $this->engine->availableTransitions( $instance, $definition, $options );
    }

    public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, array $options )
    {
        $this->record( 'fire' );
        if ( $this->fireReason !== null )
            return new expWorkflowFireResult( false, $this->fireReason, $instance );
        return $this->engine->fire( $instance, $definition, $transitionId, 'person', $options );
    }

    public function log( $reason, $instanceUuid, $userId )
    {
        $this->log[] = array( $reason, $instanceUuid, $userId );
    }
}
