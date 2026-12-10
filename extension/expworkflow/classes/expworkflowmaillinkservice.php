<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Shows and decides a mail approval link (kernel-free; the kernel comes in through expWorkflowMailLinkPorts).
 * Every answer is an array: `status` (HTTP), `outcome` (confirm, fired, voted, refused), `message` (a key of the
 * context extension/expworkflow, '' for the confirmation page), `args` (its placeholders), `error` (a text of
 * extension/expworkflow/error from expWorkflowRuntimeActions::errorKey(), or ''), `page` (the confirmation data, or
 * null). D:add-workflow-mail-approval-links/6, /8
 */
class expWorkflowMailLinkService
{
    /** @var expWorkflowMailLinkPorts */
    protected $ports;

    public function __construct( expWorkflowMailLinkPorts $ports )
    {
        $this->ports = $ports;
    }

    /** GET: checks 1–6, then the confirmation page. Never fires and writes nothing. D:add-workflow-mail-approval-links/7 */
    public function show( $token, $address )
    {
        $verified = null;
        try
        {
            $link = $this->verify( $token, $address, $verified );
            if ( isset( $link['status'] ) )
                return $link;
            return $this->answer( 200, 'confirm', '', array(), '', $this->page( $link ) );
        }
        catch ( Throwable $e )
        {
            return $this->failure( $verified );
        }
    }

    /** POST: checks 1–6 again, then read access and fire right as the user, comment rule, fire. */
    public function decide( $token, $address, $comment )
    {
        $verified = null;
        try
        {
            $link = $this->verify( $token, $address, $verified );
            if ( isset( $link['status'] ) )
                return $link;
            return $this->decideVerified( $link, $comment );
        }
        catch ( expWorkflowMailLinkUserException $e )
        {
            // Gone or disabled between check 5 and the switch: the answer of check 5.
            try
            {
                return $this->refuse( 'user', $verified, 404, 'mail_link_invalid' );
            }
            catch ( Throwable $e )
            {
                return $this->failure( $verified );
            }
        }
        catch ( Throwable $e )
        {
            return $this->failure( $verified );
        }
    }

    /**
     * Any error of a port: one generic answer; the message may carry the token or a secret, so it is dropped.
     * D:add-workflow-mail-approval-links/11
     */
    protected function failure( $verified )
    {
        try
        {
            $this->log( 'error', $verified );
        }
        catch ( Throwable $e )
        {
            // A broken log must not turn the refusal into an error page.
        }
        return $this->answer( 500, 'refused', 'mail_link_error' );
    }

    protected function decideVerified( array $link, $comment )
    {
        $comment = (string) $comment;
        $userId = $link['claims']['u'];
        // Rights at confirm time, as the user of the link, never the session's. D:add-workflow-mail-approval-links/6
        $result = $this->ports->asUser( $userId, function () use ( $link, $comment, $userId )
        {
            $instance = $link['instance'];
            $definition = $link['definition'];
            $transitionId = (string) $link['transition']['id'];
            if ( !$this->ports->canRead( $instance ) )
                return 'permission';
            $options = array( 'userId' => $userId ) + (array) $this->ports->personOptions( $instance );
            $offered = false;
            foreach ( (array) $this->ports->available( $instance, $definition, $options ) as $t )
                $offered = $offered || ( $t['id'] ?? null ) === $transitionId;
            if ( !$offered )
                return 'permission';
            if ( ( $link['transition']['comment'] ?? 'none' ) === 'required' && trim( $comment ) === '' )
                return 'comment_required';
            return $this->ports->fire( $instance, $definition, $transitionId, $options + array(
                'comment' => $comment, 'via' => 'mail', 'linkEntered' => $link['claims']['e'], 'now' => (int) $this->ports->now() ) );
        } );
        $reason = $result instanceof expWorkflowFireResult ? ( $result->ok ? '' : $result->reason ) : (string) $result;
        if ( $reason === 'comment_required' && !$result instanceof expWorkflowFireResult )
        {
            $this->log( 'refused:comment_required', $link );
            return $this->answer( 200, 'confirm', '', array(), expWorkflowRuntimeActions::errorKey( 'comment_required' ), $this->page( $link ) );
        }
        if ( $reason !== '' )
        {
            $this->log( 'refused:' . $reason, $link );
            return $this->refusal( $reason );
        }
        if ( $result->outcome === 'voted' )
            return $this->answer( 200, 'voted', 'mail_link_voted', array( '%votes' => (int) $result->votes, '%needed' => (int) $result->needed ) );
        return $this->answer( 200, 'fired', 'mail_link_fired' );
    }

    /**
     * D8 checks 1–6 in their order. $verified gets the claims as soon as the signature holds, for the error log.
     * @return array an answer (has `status`), or the verified link: claims, instance, definition, transition, user
     */
    protected function verify( $token, $address, &$verified = null )
    {
        if ( !$this->ports->allowRequest( (string) $address ) )
            return $this->refuse( 'rate', null, 429, 'mail_link_rate' );
        // Malformed, too long, wrongly signed and no key: one answer for all. D:add-workflow-mail-approval-links/8
        $key = $this->ports->linkKey();
        $claims = is_string( $key ) && is_string( $token ) ? expWorkflowMailLinkToken::parse( $key, $token ) : null;
        if ( $claims === null )
            return $this->refuse( 'invalid', null, 404, 'mail_link_invalid' );
        $link = array( 'claims' => $claims );
        $verified = $link;
        if ( $claims['x'] <= (int) $this->ports->now() )
            return $this->refuse( 'expired', $link, 410, 'mail_link_expired' );
        $instance = $this->ports->instance( $claims['i'] );
        $definition = $instance ? $this->ports->definition( $instance ) : null;
        $transition = $definition && $instance->isRunning() && (int) $instance->entered === $claims['e']
            ? $this->transition( $definition, $instance, $claims['t'] ) : null;
        if ( $transition === null )
            return $this->refuse( 'decided', $link, 410, 'mail_link_decided' );
        $user = $this->ports->user( $claims['u'] );
        if ( !is_array( $user ) || empty( $user['enabled'] ) )
            return $this->refuse( 'user', $link, 404, 'mail_link_invalid' );
        if ( $this->ports->linkUsed( $instance->id, $claims['e'], $claims['u'] ) )
            return $this->refuse( 'used', $link, 410, 'mail_link_used' );
        return $link + array( 'instance' => $instance, 'definition' => $definition, 'transition' => $transition, 'user' => $user );
    }

    /** @return array|null the person transition of the link leaving the instance's stage */
    protected function transition( expWorkflowDefinition $definition, expWorkflowInstance $instance, $transitionId )
    {
        foreach ( $definition->transitions() as $t )
        {
            if ( ( $t['id'] ?? null ) === $transitionId && ( $t['from'] ?? null ) === $instance->stage && ( $t['by'] ?? null ) === 'person' )
                return $t;
        }
        return null;
    }

    /** The confirmation data of D7. */
    protected function page( array $link )
    {
        $instance = $link['instance'];
        $definition = $link['definition'];
        $transition = $link['transition'];
        $stage = $definition->stage( $instance->stage );
        $votes = 0;
        $needed = 0;
        $options = new expWorkflowReviewOptions( $definition );
        if ( $options->isVoteTransition( $transition ) )
        {
            $votes = (int) $this->ports->votes( $instance, $transition['id'] );
            $needed = (int) $options->votesNeeded( $transition );
        }
        return array(
            'content' => (string) $this->ports->contentName( $instance ),
            'stage' => is_array( $stage ) && ( $stage['name'] ?? '' ) !== '' ? (string) $stage['name'] : (string) $instance->stage,
            'workflow' => (string) ( $definition->name() !== '' ? $definition->name() : $definition->identifier() ),
            'transition' => (string) ( ( $transition['name'] ?? '' ) !== '' ? $transition['name'] : $transition['id'] ),
            'transitionId' => (string) $transition['id'],
            'user' => (string) ( $link['user']['name'] ?? '' ),
            'commentRequired' => ( $transition['comment'] ?? 'none' ) === 'required',
            'votes' => $votes,
            'needed' => $needed,
        );
    }

    /** An engine refusal: the tab's text as `error`. */
    protected function refusal( $reason )
    {
        $error = expWorkflowRuntimeActions::errorKey( $reason );
        switch ( $reason )
        {
            case 'already_used':
                return $this->answer( 410, 'refused', 'mail_link_used', array(), $error );
            case 'source':
            case 'not_running':
            case 'wrong_stage':
                return $this->answer( 410, 'refused', 'mail_link_decided', array(), $error );
            case 'permission':
                return $this->answer( 403, 'refused', 'mail_link_refused', array(), $error );
        }
        return $this->answer( 409, 'refused', 'mail_link_refused', array(), $error );
    }

    protected function refuse( $reason, $link, $status, $message )
    {
        $this->log( $reason, $link );
        return $this->answer( $status, 'refused', $message );
    }

    /** Instance and user only from verified claims; never the token, never the address. D:add-workflow-mail-approval-links/11 */
    protected function log( $reason, $link )
    {
        $this->ports->log( $reason, $link === null ? '' : (string) $link['claims']['i'], $link === null ? 0 : (int) $link['claims']['u'] );
    }

    protected function answer( $status, $outcome, $message, array $args = array(), $error = '', $page = null )
    {
        return array( 'status' => $status, 'outcome' => $outcome, 'message' => $message, 'args' => $args, 'error' => $error, 'page' => $page );
    }
}
