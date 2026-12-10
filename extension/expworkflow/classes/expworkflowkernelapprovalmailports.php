<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The kernel side of expWorkflowApprovalMailPorts. D:add-workflow-mail-approval-links/4
 */
class expWorkflowKernelApprovalMailPorts implements expWorkflowApprovalMailPorts
{
    /** @var callable|null fn( eZMail ): mixed, replaces eZMailTransport::send(); test seam */
    protected $sender;

    public function __construct( ?callable $sender = null )
    {
        $this->sender = $sender;
    }

    public function definition( expWorkflowInstance $instance, array $params )
    {
        if ( ( $params['_preview']['definition'] ?? null ) instanceof expWorkflowDefinition )
            return $params['_preview']['definition'];
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    public function reviewers( expWorkflowInstance $instance )
    {
        return $instance->id ? ( new expWorkflowDbInstanceRepository() )->reviewers( $instance->id, (string) $instance->stage ) : array();
    }

    public function expandGroups( array $groupIds )
    {
        eZCollaborationItemHandler::instantiate( 'expworkflow' );
        return expWorkflowCollaborationHandler::expandGroups( $groupIds );
    }

    public function user( $userId )
    {
        $user = eZUser::fetch( (int) $userId );
        if ( !$user )
            return null;
        $object = $user->contentObject();
        return array( 'id' => (int) $userId, 'email' => (string) $user->attribute( 'email' ),
                      'name' => $object ? (string) $object->attribute( 'name' ) : '', 'enabled' => (bool) $user->isEnabled() );
    }

    public function offered( expWorkflowInstance $instance, expWorkflowDefinition $definition, $userId )
    {
        $user = eZUser::fetch( (int) $userId );
        $object = eZContentObject::fetch( (int) $instance->objectId );
        if ( !$user || !$object )
            return array();
        $paths = array();
        foreach ( $object->assignedNodes() as $node )
            $paths[] = $node->attribute( 'path_string' );
        $facts = array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ),
                        'paths' => $paths, 'language' => (string) $object->attribute( 'initial_language_code' ) );
        // Read access is the user's, not the worker's. D:add-workflow-mail-approval-links/6
        $previous = eZUser::currentUser();
        $previousId = (int) $previous->attribute( 'contentobject_id' );
        eZUser::setCurrentlyLoggedInUser( $user, (int) $userId, eZUser::NO_SESSION_REGENERATE );
        try
        {
            // canRead() keeps its answer on the object, and fetch() hands out a cached one: a fresh object per user.
            eZContentObject::clearCache( array( (int) $instance->objectId ) );
            $own = eZContentObject::fetch( (int) $instance->objectId );
            if ( !$own || !$own->canRead() )
                return array();
        }
        finally
        {
            eZContentObject::clearCache( array( (int) $instance->objectId ) );
            eZUser::setCurrentlyLoggedInUser( $previous, $previousId, eZUser::NO_SESSION_REGENERATE );
        }
        $engine = new expWorkflowEngine( new expWorkflowDbInstanceRepository(), new expWorkflowKernelStageEffects() );
        return $engine->availableTransitions( $instance, $definition, array( 'access' => $user->hasAccessTo( 'expworkflow', 'transition' ),
            'userRoleIds' => $user->roleIDList(), 'facts' => $facts, 'userId' => (int) $userId ) );
    }

    public function contentName( expWorkflowInstance $instance )
    {
        $object = eZContentObject::fetch( (int) $instance->objectId );
        return $object ? (string) $object->attribute( 'name' ) : '#' . (int) $instance->objectId;
    }

    public function siteName()
    {
        return (string) eZINI::instance()->variable( 'SiteSettings', 'SiteName' );
    }

    public function send( $to, $subject, $body )
    {
        $ini = eZINI::instance();
        $from = $ini->hasVariable( 'MailSettings', 'EmailSender' ) ? trim( (string) $ini->variable( 'MailSettings', 'EmailSender' ) ) : '';
        if ( $from === '' && $ini->hasVariable( 'MailSettings', 'AdminEmail' ) )
            $from = trim( (string) $ini->variable( 'MailSettings', 'AdminEmail' ) );
        $mail = new eZMail();
        $mail->setReceiver( $to );
        if ( $from !== '' )
            $mail->setSender( $from );
        $mail->setSubject( $subject );
        $mail->setBody( $body );
        $sent = $this->sender !== null ? call_user_func( $this->sender, $mail ) : eZMailTransport::send( $mail );
        if ( $sent === false )
            throw new RuntimeException( 'the mail transport refused the mail' );
    }

    public function now()
    {
        return time();
    }

    public function baseUrl()
    {
        $ini = eZINI::instance( 'expworkflow.ini' );
        return $ini->hasVariable( 'MailApproval', 'BaseURL' ) ? rtrim( trim( (string) $ini->variable( 'MailApproval', 'BaseURL' ) ), '/' ) : '';
    }

    public function linkKey()
    {
        return expWorkflowMailLinkToken::key();
    }

    public function lifetimeHours()
    {
        return expWorkflowMailLinkToken::lifetimeHours();
    }

    /** Literal calls, so the catalogue scan finds every text. */
    public function text( $key, array $args = array() )
    {
        switch ( $key )
        {
            case 'approval_mail_subject':
                return ezpI18n::tr( 'extension/expworkflow', 'approval_mail_subject', null, $args );
            case 'approval_mail_content':
                return ezpI18n::tr( 'extension/expworkflow', 'approval_mail_content', null, $args );
            case 'approval_mail_stage':
                return ezpI18n::tr( 'extension/expworkflow', 'approval_mail_stage', null, $args );
            case 'approval_mail_workflow':
                return ezpI18n::tr( 'extension/expworkflow', 'approval_mail_workflow', null, $args );
            case 'approval_mail_link_line':
                return ezpI18n::tr( 'extension/expworkflow', 'approval_mail_link_line', null, $args );
            case 'approval_mail_expires':
                return ezpI18n::tr( 'extension/expworkflow', 'approval_mail_expires', null, $args );
            case 'approval_mail_warning':
                return ezpI18n::tr( 'extension/expworkflow', 'approval_mail_warning', null, $args );
            case 'approval_mail_test_notice':
                return ezpI18n::tr( 'extension/expworkflow', 'approval_mail_test_notice', null, $args );
        }
        return (string) $key;
    }
}
