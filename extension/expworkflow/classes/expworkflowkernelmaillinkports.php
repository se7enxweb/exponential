<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The kernel side of expWorkflowMailLinkPorts. D:add-workflow-mail-approval-links/6
 */
class expWorkflowKernelMailLinkPorts implements expWorkflowMailLinkPorts
{
    const LOG_FILE = 'expworkflow-link.log';
    const DEFAULT_MAX_REQUESTS = 20;

    /** @var expWorkflowDbInstanceRepository|null */
    protected $repository;

    protected function repository()
    {
        if ( $this->repository === null )
            $this->repository = new expWorkflowDbInstanceRepository();
        return $this->repository;
    }

    protected function engine()
    {
        return new expWorkflowEngine( $this->repository(), new expWorkflowKernelStageEffects() );
    }

    public function allowRequest( $address )
    {
        // Feature-detected: without the kernel's limiter the page is not limited. D:add-workflow-mail-approval-links/8
        if ( !class_exists( 'expGraphQLRateLimiter' ) )
            return true;
        $ini = eZINI::instance( 'expworkflow.ini' );
        $limit = self::maxRequests( $ini->hasVariable( 'MailApproval', 'MaxRequestsPerMinute' )
            ? $ini->variable( 'MailApproval', 'MaxRequestsPerMinute' ) : null );
        $directory = eZDir::path( array( eZSys::cacheDirectory(), 'expworkflow', 'link-rate' ) );
        if ( strpos( $directory, '/' ) !== 0 )
            $directory = eZSys::rootDir() . '/' . $directory;
        $address = (string) $address !== '' ? (string) $address : expWorkflowMailLinkPage::requestAddress();
        $hit = ( new expGraphQLRateLimiter( $directory ) )->hit( 'link:' . $address, $limit, 60 );
        return !empty( $hit['allowed'] );
    }

    /** `[MailApproval] MaxRequestsPerMinute`; missing, not a whole number or below 1 is the default 20, never "no limit". */
    public static function maxRequests( $value )
    {
        if ( is_int( $value ) )
            $limit = $value;
        elseif ( is_string( $value ) && preg_match( '/^\s*\d+\s*\z/', $value ) )
            $limit = (int) $value;
        else
            return self::DEFAULT_MAX_REQUESTS;
        return $limit > 0 ? $limit : self::DEFAULT_MAX_REQUESTS;
    }

    public function linkKey()
    {
        return expWorkflowMailLinkToken::key();
    }

    public function now()
    {
        return time();
    }

    public function instance( $uuid )
    {
        return $this->repository()->loadByUuid( (string) $uuid );
    }

    public function definition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    public function user( $userId )
    {
        $user = eZUser::fetch( (int) $userId );
        if ( !$user )
            return null;
        $object = $user->contentObject();
        return array( 'id' => (int) $userId, 'name' => $object ? (string) $object->attribute( 'name' ) : '',
                      'enabled' => (bool) $user->isEnabled() );
    }

    public function linkUsed( $instanceId, $entered, $userId )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT id FROM expwf_mail_link WHERE instance_id = ' . (int) $instanceId
            . ' AND entered = ' . (int) $entered . ' AND user_id = ' . (int) $userId, array( 'limit' => 1 ) );
        return !empty( $rows );
    }

    /**
     * Deletes up to $limit rows of `expwf_mail_link` created before $olderThan, oldest first.
     * D:add-workflow-mail-approval-links/11
     *
     * @return int rows deleted
     */
    public static function pruneLinks( $olderThan, $limit, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $ids = array();
        foreach ( $db->arrayQuery( 'SELECT id FROM expwf_mail_link WHERE created < ' . (int) $olderThan . ' ORDER BY id ASC',
                                   array( 'limit' => max( 1, (int) $limit ) ) ) as $row )
            $ids[] = (int) $row['id'];
        if ( $ids === array() )
            return 0;
        $db->query( 'DELETE FROM expwf_mail_link WHERE id IN (' . implode( ', ', $ids ) . ')' );
        return count( $ids );
    }

    public function contentName( expWorkflowInstance $instance )
    {
        $object = eZContentObject::fetch( (int) $instance->objectId );
        return $object ? (string) $object->attribute( 'name' ) : '#' . (int) $instance->objectId;
    }

    public function votes( expWorkflowInstance $instance, $transitionId )
    {
        return (int) $this->repository()->countVotes( $instance->id, (string) $instance->stage, (string) $transitionId );
    }

    public function asUser( $userId, callable $work )
    {
        $userId = (int) $userId;
        $user = eZUser::fetch( $userId );
        // Fresh read: currentUser() would log a disabled user out, and that touches the session.
        if ( !$user || !$user->isEnabled( false ) )
            throw new expWorkflowMailLinkUserException( 'the user of the link is gone or disabled' );
        // The view releases the session first; a live one would take eZUserLoggedInID writes below.
        if ( eZSession::hasStarted() )
            throw new RuntimeException( 'the session must be released before acting for a link' );
        // Only the in-process user, as expSignInSecondFactor::signInForRequest() does: setCurrentlyLoggedInUser()
        // writes eZUserLoggedInID into the session, even with NO_SESSION_REGENERATE. Nested switches (the state sync
        // as the system user) still call it, so session start is refused while $work runs: start(), set() and
        // get() then never open one, and eZSession::setUserID() only sets a static, put back below.
        // D:add-workflow-mail-approval-links/6
        // Every user global, also the ones a nested switch adds (the system user of the state sync), is put back.
        $saved = array();
        foreach ( array_keys( $GLOBALS ) as $key )
        {
            if ( is_string( $key ) && strpos( $key, 'eZUserGlobalInstance_' ) === 0 )
                $saved[$key] = $GLOBALS[$key];
        }
        $basics = $GLOBALS['eZSiteBasics'] ?? null;
        $required = is_array( $basics ) && array_key_exists( 'session-required', $basics ) ? array( $basics['session-required'] ) : null;
        $sessionUserId = eZSession::userID();
        $GLOBALS['eZSiteBasics']['session-required'] = false;
        $GLOBALS['eZUserGlobalInstance_'] = $GLOBALS['eZUserGlobalInstance_' . $userId] = $user;
        try
        {
            return $work();
        }
        finally
        {
            foreach ( array_keys( $GLOBALS ) as $key )
            {
                if ( is_string( $key ) && strpos( $key, 'eZUserGlobalInstance_' ) === 0 && !array_key_exists( $key, $saved ) )
                    unset( $GLOBALS[$key] );
            }
            foreach ( $saved as $key => $value )
                $GLOBALS[$key] = $value;
            if ( $basics === null )
                unset( $GLOBALS['eZSiteBasics'] );
            elseif ( $required === null )
                unset( $GLOBALS['eZSiteBasics']['session-required'] );
            else
                $GLOBALS['eZSiteBasics']['session-required'] = $required[0];
            eZSession::setUserID( $sessionUserId );
        }
    }

    public function canRead( expWorkflowInstance $instance )
    {
        // canRead() keeps its answer on the object, and fetch() hands out a cached one: a fresh object per user.
        eZContentObject::clearCache( array( (int) $instance->objectId ) );
        try
        {
            $object = eZContentObject::fetch( (int) $instance->objectId );
            return $object && $object->canRead();
        }
        finally
        {
            eZContentObject::clearCache( array( (int) $instance->objectId ) );
        }
    }

    public function personOptions( expWorkflowInstance $instance )
    {
        $user = eZUser::currentUser();
        $object = eZContentObject::fetch( (int) $instance->objectId );
        $facts = array();
        if ( $object )
        {
            $paths = array();
            foreach ( $object->assignedNodes() as $node )
                $paths[] = $node->attribute( 'path_string' );
            $facts = array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ),
                            'paths' => $paths, 'language' => (string) $object->attribute( 'initial_language_code' ) );
        }
        return array( 'access' => $user->hasAccessTo( 'expworkflow', 'transition' ), 'userRoleIds' => $user->roleIDList(), 'facts' => $facts );
    }

    public function available( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $options )
    {
        return $this->engine()->availableTransitions( $instance, $definition, $options );
    }

    public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, array $options )
    {
        return $this->engine()->fire( $instance, $definition, $transitionId, 'person', $options );
    }

    public function log( $reason, $instanceUuid, $userId )
    {
        // Verified values only, still kept to one plain line. D:add-workflow-mail-approval-links/11
        $clean = static function ( $value ) { return preg_replace( '/[^A-Za-z0-9_:.\-]/', '?', (string) $value ); };
        eZLog::write( 'reason=' . $clean( $reason ) . ' instance=' . $clean( $instanceUuid ) . ' user=' . (int) $userId, self::LOG_FILE );
    }

    /** Literal calls, so the catalogue scan finds every text. */
    public function text( $key, array $args = array() )
    {
        switch ( $key )
        {
            case 'mail_link_rate':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_rate', null, $args );
            case 'mail_link_invalid':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_invalid', null, $args );
            case 'mail_link_expired':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_expired', null, $args );
            case 'mail_link_decided':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_decided', null, $args );
            case 'mail_link_used':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_used', null, $args );
            case 'mail_link_refused':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_refused', null, $args );
            case 'mail_link_fired':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_fired', null, $args );
            case 'mail_link_voted':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_voted', null, $args );
            case 'mail_link_error':
                return ezpI18n::tr( 'extension/expworkflow', 'mail_link_error', null, $args );
        }
        return (string) $key;
    }
}
