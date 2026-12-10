<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/** Recording ports for the approval mail unit tests. D:add-workflow-mail-approval-links/4 */
class expWorkflowApprovalMailFakePorts implements expWorkflowApprovalMailPorts
{
    public $definition;
    public $reviewers = array();
    /** @var array group id => user ids */
    public $groupMembers = array();
    /** @var array|null user id => user; null = every id 11..13 exists with a mail address */
    public $users = null;
    /** @var array user id => transition ids offered; missing = all person transitions of the stage */
    public $offeredIds = array();
    /** @var array user id => transition id the user voted for */
    public $voted = array();
    public $baseUrl = 'https://cms.example.org';
    public $key = 'k-0123456789abcdef0123456789abcdef';
    public $failSend = false;
    public $contentName = 'Page';
    public $keyReads = 0;
    public $sent = array();
    /** @var array params of each definition() call */
    public $definitionParams = array();

    public function __construct( $definition )
    {
        $this->definition = $definition;
    }

    public function definition( expWorkflowInstance $instance, array $params )
    {
        $this->definitionParams[] = $params;
        return $this->definition;
    }

    public function reviewers( expWorkflowInstance $instance )
    {
        return $this->reviewers;
    }

    public function expandGroups( array $groupIds )
    {
        $out = array();
        foreach ( $groupIds as $id )
            $out = array_merge( $out, $this->groupMembers[$id] ?? array() );
        return $out;
    }

    public function user( $userId )
    {
        if ( $this->users !== null )
            return $this->users[$userId] ?? null;
        return in_array( $userId, array( 11, 12, 13 ), true )
            ? array( 'id' => $userId, 'email' => 'a' . $userId . '@example.org', 'name' => 'User ' . $userId, 'enabled' => true ) : null;
    }

    public function offered( expWorkflowInstance $instance, expWorkflowDefinition $definition, $userId )
    {
        $out = array();
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['from'] ?? null ) !== $instance->stage || ( $t['by'] ?? null ) !== 'person' )
                continue;
            if ( isset( $this->offeredIds[$userId] ) && !in_array( $t['id'], $this->offeredIds[$userId], true ) )
                continue;
            if ( ( $this->voted[$userId] ?? null ) === $t['id'] )
                $t['ownVote'] = true;
            $out[] = $t;
        }
        return $out;
    }

    public function contentName( expWorkflowInstance $instance )
    {
        return $this->contentName;
    }

    public function siteName()
    {
        return 'Site';
    }

    public function send( $to, $subject, $body )
    {
        if ( $this->failSend )
            throw new RuntimeException( 'transport down' );
        $this->sent[] = array( 'to' => $to, 'subject' => $subject, 'body' => $body );
    }

    public function now()
    {
        return 1000000;
    }

    public function baseUrl()
    {
        return $this->baseUrl;
    }

    public function linkKey()
    {
        $this->keyReads++;
        return $this->key;
    }

    public function lifetimeHours()
    {
        return 72;
    }

    public function text( $key, array $args = array() )
    {
        $texts = array(
            'approval_mail_subject' => '[%site] Decision needed: %content – %stage',
            'approval_mail_content' => 'Content: %content',
            'approval_mail_stage' => 'Stage: %stage',
            'approval_mail_workflow' => 'Workflow: %workflow',
            'approval_mail_link_line' => '%transition: %url',
            'approval_mail_expires' => 'These links are valid until %time.',
            'approval_mail_warning' => 'This link acts for you. Do not forward this mail.',
            'approval_mail_test_notice' => 'Test mail: the links do not work.',
        );
        return strtr( $texts[$key] ?? $key, $args );
    }
}
