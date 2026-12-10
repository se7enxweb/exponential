<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * What expWorkflowMailLinkService needs from the kernel, so the checks of a mail link stay kernel-free and testable.
 * canRead(), personOptions(), available() and fire() answer for the current user: the service calls them inside
 * asUser(). D:add-workflow-mail-approval-links/6
 */
interface expWorkflowMailLinkPorts
{
    /** Counts the request of the client address; false when it is over `[MailApproval] MaxRequestsPerMinute`. */
    public function allowRequest( $address );

    /** @return string|null the link key, null when missing or refused */
    public function linkKey();

    /** @return int unix time */
    public function now();

    /** @return expWorkflowInstance|null */
    public function instance( $uuid );

    /** @return expWorkflowDefinition|null the definition the instance runs on */
    public function definition( expWorkflowInstance $instance );

    /** @return array|null `id`, `name`, `enabled`; null when the user is gone */
    public function user( $userId );

    /** @return bool a decision of the user from a link for this stage entry exists (`expwf_mail_link`) */
    public function linkUsed( $instanceId, $entered, $userId );

    /** @return string name of the content the instance is about */
    public function contentName( expWorkflowInstance $instance );

    /** @return int votes counted now for the transition in the instance's stage */
    public function votes( expWorkflowInstance $instance, $transitionId );

    /**
     * Runs $work as the user and restores the user before in `finally`. Only the in-process current user changes:
     * no session is started, read or written, and no cookie is sent, so an error inside $work cannot leave the
     * browser signed in as the approver.
     * @return mixed what $work returns
     * @throws expWorkflowMailLinkUserException when the user is gone or disabled
     */
    public function asUser( $userId, callable $work );

    /** @return bool the current user may read the content of the instance */
    public function canRead( expWorkflowInstance $instance );

    /** @return array `access`, `userRoleIds`, `facts` of the current user for expWorkflowEngine::fire() */
    public function personOptions( expWorkflowInstance $instance );

    /** @return array[] expWorkflowEngine::availableTransitions() */
    public function available( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $options );

    /** @return expWorkflowFireResult expWorkflowEngine::fire() with `by` person */
    public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, array $options );

    /** One line of the link log; never the token, never the client address. D:add-workflow-mail-approval-links/11 */
    public function log( $reason, $instanceUuid, $userId );
}
