<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * What the approval mail needs from the kernel, so the action itself stays kernel-free and testable.
 * D:add-workflow-mail-approval-links/4
 */
interface expWorkflowApprovalMailPorts
{
    /** @return expWorkflowDefinition|null the definition of the instance; a test run carries it in params `_preview` */
    public function definition( expWorkflowInstance $instance, array $params );

    /** @return int[] user ids the author chose for the stage of the instance */
    public function reviewers( expWorkflowInstance $instance );

    /** @return int[] user ids of the members of the groups */
    public function expandGroups( array $groupIds );

    /** @return array|null `id`, `email`, `name`, `enabled`; null when the user is gone */
    public function user( $userId );

    /**
     * The person transitions the user may fire now, as that user (access, role ids, facts, chosen reviewers, read access).
     * A vote transition the user already voted for carries `ownVote` true. D:add-workflow-mail-approval-links/4
     * @return array[] transition definitions
     */
    public function offered( expWorkflowInstance $instance, expWorkflowDefinition $definition, $userId );

    /** @return string name of the content the instance is about */
    public function contentName( expWorkflowInstance $instance );

    /** @return string name of the site, for the subject */
    public function siteName();

    /** @throws Throwable when the mail could not be handed to the transport */
    public function send( $to, $subject, $body );

    /** @return int unix time */
    public function now();

    /** @return string `[MailApproval] BaseURL`, empty when not set */
    public function baseUrl();

    /** @return string|null the link key, null when missing or refused */
    public function linkKey();

    /** @return int hours a link stays valid */
    public function lifetimeHours();

    /** @return string text of the catalogue (`extension/expworkflow`) with the placeholders replaced */
    public function text( $key, array $args = array() );
}
