<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The `approval_mail` action: mails the assignees of a waiting stage one link per person transition they may take.
 * validateAt() is kernel-free; the delivery works through injectable ports (expWorkflowApprovalMailPorts). D:add-workflow-mail-approval-links/2
 */
class expWorkflowApprovalMailAction implements expWorkflowAction, expWorkflowActionParameters, expWorkflowOutwardAction
{
    /**
     * Person transitions leaving the stage, by id; fail closed on a missing stage id. D:add-workflow-mail-approval-links/2
     * @return string[]|null null when the place is no waiting stage
     */
    private function linkable( array $definition, array $place )
    {
        $stage = $place['stage'] ?? null;
        if ( ( $place['place'] ?? null ) !== 'on_enter' || ( $place['stage_kind'] ?? null ) !== 'waiting' || !is_string( $stage ) || $stage === '' )
            return null;
        $ids = array();
        foreach ( (array) ( $definition['transitions'] ?? array() ) as $transition )
        {
            if ( is_array( $transition ) && ( $transition['from'] ?? null ) === $stage && ( $transition['by'] ?? null ) === 'person'
                && isset( $transition['id'] ) && is_string( $transition['id'] ) )
                $ids[] = $transition['id'];
        }
        return $ids;
    }

    /**
     * @param array $place `place`, `stage_kind` and `stage` (the id of the stage the action sits in)
     * @return string|null
     */
    public function validateAt( array $params, array $definition, array $place )
    {
        $ids = $this->linkable( $definition, $place );
        if ( $ids === null )
            return 'approval_mail_not_waiting';
        $named = $params['transitions'] ?? array();
        if ( !is_array( $named ) )
            return 'approval_mail_unknown_transition';
        foreach ( $named as $id )
        {
            if ( !is_string( $id ) || !in_array( $id, $ids, true ) )
                return 'approval_mail_unknown_transition';
        }
        return $ids === array() ? 'approval_mail_nothing_to_link' : null;
    }

    public function validate( array $params, array $definition )
    {
        return $this->validateAt( $params, $definition, array() );
    }

    /** @var expWorkflowApprovalMailPorts|null */
    protected $ports;

    /** Without ports the kernel ones are used; tests pass fakes. D:add-workflow-mail-approval-links/4 */
    public function __construct( ?expWorkflowApprovalMailPorts $ports = null )
    {
        $this->ports = $ports;
    }

    protected function ports()
    {
        if ( $this->ports === null )
            $this->ports = new expWorkflowKernelApprovalMailPorts();
        return $this->ports;
    }

    /** The mail goes out through deliver(), per recipient and through the gate; there is nothing to run. */
    public function run( expWorkflowInstance $instance, array $params )
    {
    }

    /**
     * `user:<id>:e<entered>` per approver of the stage now (the list the task uses), so the ledger sends once per approver
     * and stage entry. D:add-workflow-mail-approval-links/3
     */
    public function recipients( expWorkflowInstance $instance, array $params )
    {
        $ports = $this->ports();
        $definition = $ports->definition( $instance, $params );
        $stage = $definition ? $definition->stage( (string) $instance->stage ) : null;
        if ( !is_array( $stage ) )
            return array();
        $approvers = expWorkflowTaskLogic::approversFor( expWorkflowTaskLogic::assignees( $stage ), $ports->reviewers( $instance ),
            array( $ports, 'expandGroups' ) );
        return array_map( static function ( $id ) use ( $instance ) { return 'user:' . (int) $id . ':e' . (int) $instance->entered; }, $approvers );
    }

    /**
     * One plain-text mail with a signed link per offered transition. Test mode sends the placeholder links to the
     * recipient and reads no key. D:add-workflow-mail-approval-links/4
     */
    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        $ports = $this->ports();
        $userId = self::userIdOf( $recipient );
        if ( $userId === 0 )
            return expWorkflowDeliveryResult::failed( 'recipient is not a user' );
        $live = $mode->isLive();
        if ( $live )
        {
            // Only preview() and a test run may carry an in-memory definition. D:add-workflow-mail-approval-links/4
            unset( $params['_preview'] );
            // Nothing is sent without a place to link to and a key to sign with.
            if ( $ports->baseUrl() === '' )
                return expWorkflowDeliveryResult::failed( 'MailApproval BaseURL is not set', true );
            $key = $ports->linkKey();
            if ( $key === null || $key === '' )
                return expWorkflowDeliveryResult::failed( 'mail link key is not configured', true );
        }
        $user = $ports->user( $userId );
        if ( !is_array( $user ) || empty( $user['enabled'] ) || trim( (string) ( $user['email'] ?? '' ) ) === '' )
            return expWorkflowDeliveryResult::delivered( 'not delivered: user disabled, deleted or without e-mail' );
        $definition = $ports->definition( $instance, $params );
        if ( !$definition )
            return expWorkflowDeliveryResult::failed( 'workflow definition is gone' );
        $transitions = $this->offeredTo( $instance, $definition, $params, $userId, $live );
        if ( !$transitions )
            return expWorkflowDeliveryResult::delivered( 'nothing to offer' );

        $lines = array();
        $expires = $ports->now() + expWorkflowMailLinkToken::clampLifetime( $ports->lifetimeHours() ) * 3600;
        foreach ( $transitions as $transition )
        {
            $url = '<link>';
            if ( $live )
            {
                try
                {
                    $url = $ports->baseUrl() . '/expworkflow/approve/' . expWorkflowMailLinkToken::make( $key, array(
                        'i' => (string) $instance->uuid, 'e' => (int) $instance->entered, 'u' => $userId, 't' => (string) $transition['id'], 'x' => $expires ) );
                }
                catch ( InvalidArgumentException $e )
                {
                    return expWorkflowDeliveryResult::failed( $e->getMessage() );
                }
            }
            $lines[] = $ports->text( 'approval_mail_link_line', array( '%transition' => $this->transitionName( $transition ), '%url' => $url ) );
        }
        $mail = $this->compose( $instance, $definition, $lines, $expires, !$live );
        try
        {
            $ports->send( (string) $user['email'], $mail['subject'], $mail['body'] );
        }
        catch ( Throwable $e )
        {
            // The message never carries the body: it holds the links.
            return expWorkflowDeliveryResult::failed( 'mail could not be sent: ' . get_class( $e ), true );
        }
        return expWorkflowDeliveryResult::delivered();
    }

    /**
     * @return array `to`, `subject`, `body` with the placeholder `<link>` instead of URLs; no token is made and no key read.
     */
    public function preview( expWorkflowInstance $instance, array $params, $recipient )
    {
        $ports = $this->ports();
        $userId = self::userIdOf( $recipient );
        $definition = $ports->definition( $instance, $params );
        $user = $userId > 0 ? $ports->user( $userId ) : null;
        if ( !$definition || !is_array( $user ) )
            return array();
        $lines = array();
        foreach ( $this->offeredTo( $instance, $definition, $params, $userId, false ) as $transition )
            $lines[] = $ports->text( 'approval_mail_link_line', array( '%transition' => $this->transitionName( $transition ), '%url' => '<link>' ) );
        $expires = $ports->now() + expWorkflowMailLinkToken::clampLifetime( $ports->lifetimeHours() ) * 3600;
        return array( 'to' => (string) ( $user['email'] ?? '' ) ) + $this->compose( $instance, $definition, $lines, $expires, false );
    }

    /** @return int 0 for anything that is not `user:<id>` or `user:<id>:e<entered>` */
    protected static function userIdOf( $recipient )
    {
        return is_string( $recipient ) && preg_match( '/^user:([1-9]\d*)(?::e\d+)?\z/', $recipient, $m ) ? (int) $m[1] : 0;
    }

    /**
     * The transitions to link for the user: live, those the user may fire now minus the voted one; test and preview, all
     * person transitions of the stage (the tester's rights say nothing about the approver's). Limited by `transitions`.
     * @return array[]
     */
    protected function offeredTo( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $params, $userId, $live )
    {
        $named = is_array( $params['transitions'] ?? null ) ? $params['transitions'] : array();
        $out = array();
        if ( $live )
            $candidates = $this->ports()->offered( $instance, $definition, $userId );
        else
        {
            $candidates = array();
            foreach ( $definition->transitions() as $t )
            {
                if ( ( $t['from'] ?? null ) === $instance->stage && ( $t['by'] ?? null ) === 'person' )
                    $candidates[] = $t;
            }
        }
        foreach ( $candidates as $t )
        {
            if ( !empty( $t['ownVote'] ) || ( $named && !in_array( $t['id'] ?? null, $named, true ) ) )
                continue;
            $out[] = $t;
        }
        return $out;
    }

    protected function transitionName( array $transition )
    {
        return (string) ( ( $transition['name'] ?? '' ) !== '' ? $transition['name'] : $transition['id'] );
    }

    /** @return array `subject`, `body` */
    protected function compose( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $linkLines, $expires, $testNotice )
    {
        $ports = $this->ports();
        $stage = $definition->stage( (string) $instance->stage );
        $stageName = self::oneLine( is_array( $stage ) && ( $stage['name'] ?? '' ) !== '' ? (string) $stage['name'] : (string) $instance->stage );
        $content = self::oneLine( (string) $ports->contentName( $instance ) );
        $workflow = self::oneLine( $definition->name() !== '' ? $definition->name() : $definition->identifier() );
        $body = array(
            $ports->text( 'approval_mail_content', array( '%content' => $content ) ),
            $ports->text( 'approval_mail_stage', array( '%stage' => $stageName ) ),
            $ports->text( 'approval_mail_workflow', array( '%workflow' => $workflow ) ),
            '',
        );
        $body = array_merge( $body, $linkLines, array( '', $ports->text( 'approval_mail_expires', array( '%time' => gmdate( 'Y-m-d H:i', (int) $expires ) . ' UTC' ) ),
            $ports->text( 'approval_mail_warning' ) ) );
        if ( $testNotice )
            $body[] = $ports->text( 'approval_mail_test_notice' );
        return array(
            'subject' => $ports->text( 'approval_mail_subject', array( '%site' => $ports->siteName(), '%content' => $content, '%stage' => $stageName ) ),
            'body' => implode( "\n", $body ),
        );
    }

    /** A name is one line: no line of its own (a fake link) in the body, nothing after a break in the subject. D:add-workflow-mail-approval-links/4 */
    protected static function oneLine( $text )
    {
        $line = preg_replace( '/[\p{Cc}\p{Zl}\p{Zp}]+/u', ' ', (string) $text );
        if ( $line === null ) // not UTF-8
            $line = (string) preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string) $text );
        return trim( $line );
    }

    public function parameterFields()
    {
        return array(
            array( 'name' => 'transitions', 'type' => 'checkbox', 'options' => '@stageTransitions' ),
        );
    }

    public function isOutward()
    {
        return true;
    }

    public function isJob()
    {
        return false;
    }

    public function sendsMail()
    {
        return true;
    }

    public function repeatSafe()
    {
        return false;
    }

    public function label()
    {
        return 'Approval mail';
    }
}
