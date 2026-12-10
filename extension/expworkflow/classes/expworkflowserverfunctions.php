<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * ezjscore group "expworkflow": POST <root>/ezjscore/call with ezjscServer_function_arguments=expworkflow::<function>.
 * Every function refuses a request that is not a POST and checks its policy itself (design; cancel: cancel or authorship of the unpublished version, plus read access; fire: transition plus read access to the content; start: start; chooseReviewers: none, the draft's creator); the logic
 * is expWorkflowDesignActions. Answers are array( ok, findings, error ) with translated texts.
 */
class expWorkflowServerFunctions extends ezjscServerFunctions
{
    protected static function post( $name )
    {
        return isset( $_POST[$name] ) && is_scalar( $_POST[$name] ) ? (string) $_POST[$name] : '';
    }

    /** @return eZUser|null the user, or null if the request is refused: $refusal is then the answer */
    protected static function guard( &$refusal, $policy = 'design' )
    {
        $refusal = null;
        $method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string) $_SERVER['REQUEST_METHOD'] ) : '';
        $user = eZUser::currentUser();
        $message = null;
        if ( $method !== 'POST' )
            $message = 'The workflow designer only accepts POST requests.';
        elseif ( !$user instanceof eZUser || !$user->isRegistered() || ( $policy !== 'none' && !self::hasPolicy( $user, $policy ) ) )
            $message = $policy === 'design' ? 'You do not have access to the workflow designer.' : 'You do not have access to this workflow action.';
        if ( $message !== null )
        {
            $refusal = array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', $message ) );
            return null;
        }
        return $user;
    }

    /** @return bool the user has expworkflow/<policy> (any limitation counts as yes; the engine checks the limits) */
    protected static function hasPolicy( eZUser $user, $policy = 'design' )
    {
        $access = $user->hasAccessTo( 'expworkflow', $policy );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    protected static function actions()
    {
        $translate = static function ( $key, array $params, $isError = false )
        {
            return $isError ? ezpI18n::tr( 'extension/expworkflow/error', $key, null, $params )
                : ezpI18n::tr( 'extension/expworkflow', $key, null, $params );
        };
        $migrate = static function ( $identifier, $to, $userId )
        {
            $repository = new expWorkflowDbInstanceRepository();
            $source = new expWorkflowDbMigrationSource( $repository );
            $prepare = static function ( $id, $version ) use ( $source )
            {
                $target = $source->definition( $id, $version );
                if ( $target !== null )
                    expWorkflowStateSync::ensure( $target );
            };
            return ( new expWorkflowMigrator( $repository, $source, $prepare, new expWorkflowKernelStageEffects() ) )->move( $identifier, $to, $userId );
        };
        $environment = new expWorkflowKernelEnvironment();
        return new expWorkflowDesignActions( new expWorkflowDefinitionStore( null, $environment ), $environment, $migrate, $translate,
            new expWorkflowBindingStore( null, $environment ),
            null, static function ( $nodeId ) {
                $node = eZContentObjectTreeNode::fetch( (int) $nodeId );
                // Policy `design` has no content limitation: read access is checked here, denied looks like "not found".
                $object = $node ? $node->object() : null;
                return $node && $object && $node->canRead() && $object->canRead() ? (int) $object->attribute( 'id' ) : 0;
            } );
    }

    /** Runs $work as the checked user; an exception becomes the answer's error. */
    protected static function run( callable $work, $policy = 'design' )
    {
        $user = self::guard( $refusal, $policy );
        if ( $user === null )
            return $refusal;
        try
        {
            return $work( self::actions(), (int) $user->attribute( 'contentobject_id' ), $user );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __CLASS__ );
            return array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', 'The request failed.' ) );
        }
    }

    /** The tab's fire request: instance (uuid), transition, comment, stage and `modified` (seen) the tab showed. Needs expworkflow/transition and read access to the content. */
    public static function fire( $args )
    {
        return self::run( static function ( $actions, $userId, $user ) {
            // The transition permission does not cover reading the content. D:fix-workflow-security-hardening/3
            $instance = self::readableInstance( self::post( 'instance' ) );
            if ( !$instance )
                return self::instanceNotFound();
            $objectFacts = self::objectFacts( (int) $instance->objectId );
            return self::runtime()->fire( self::post( 'instance' ), self::post( 'transition' ), self::post( 'comment' ), self::post( 'stage' ),
                array( 'userId' => $userId, 'access' => $user->hasAccessTo( 'expworkflow', 'transition' ), 'userRoleIds' => $user->roleIDList(),
                       'facts' => $objectFacts ), (int) self::post( 'seen' ) );
        }, 'transition' );
    }

    /**
     * The tab's cancel request: instance (uuid), comment. Needs read access to the content and expworkflow/cancel for
     * the instance's workflow and content, or authorship of its unpublished version; the form token is checked by
     * ezformtoken like for every POST to ezjscore. The instance ends cancelled and its version becomes a draft again.
     */
    public static function cancel( $args )
    {
        return self::run( static function ( $actions, $userId, $user ) {
            $instance = self::readableInstance( self::post( 'instance' ) );
            if ( !$instance )
                return self::instanceNotFound();
            // Design alone does not cancel. D:fix-workflow-security-hardening/4
            if ( !self::mayCancel( $instance, $user ) )
                return array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', 'You may not cancel this workflow.' ) );
            return self::runtime()->cancel( self::post( 'instance' ), $userId, trim( self::post( 'comment' ) ) );
        }, 'none' );
    }

    /** @return bool expworkflow/cancel covers the instance's workflow and content, or $user wrote its unpublished version */
    protected static function mayCancel( expWorkflowInstance $instance, eZUser $user )
    {
        $definition = self::definitionOf( $instance );
        $object = eZContentObject::fetch( (int) $instance->objectId );
        $version = $object ? $object->version( (int) $instance->version ) : null;
        $facts = self::objectFacts( (int) $instance->objectId ) + array( 'workflow' => $definition ? (string) $definition->identifier() : '' );
        // A version that is gone has no author to withdraw it; only the policy cancels then.
        return expWorkflowPermission::canCancel( $user->hasAccessTo( 'expworkflow', 'cancel' ), $facts, (int) $user->attribute( 'contentobject_id' ),
            $version ? (int) $version->attribute( 'creator_id' ) : 0, !$version || !expWorkflowContentTab::isUnpublished( (int) $version->attribute( 'status' ) ) );
    }

    /**
     * The tab's comment request: instance (uuid), stage, comment. Needs no policy: author, assignees and chosen reviewers may
     * comment, which the engine checks. D:add-workflow-review-options/7
     */
    public static function comment( $args )
    {
        return self::run( static function ( $actions, $userId ) {
            $repository = new expWorkflowDbInstanceRepository();
            $instance = $repository->loadByUuid( self::post( 'instance' ) );
            $participants = array();
            if ( $instance )
            {
                $definition = self::definitionOf( $instance );
                $stage = $definition ? $definition->stage( (string) $instance->stage ) : null;
                if ( $stage )
                    $participants = expWorkflowRecipients::participants( $instance, $stage, $repository->reviewers( $instance->id, (string) $instance->stage ) );
            }
            return self::runtime()->comment( self::post( 'instance' ), self::post( 'stage' ), self::post( 'comment' ), $userId, $participants );
        }, 'none' );
    }

    /** The tab's start request: object (id), version (default: current). Needs expworkflow/start. */
    public static function start( $args )
    {
        return self::run( static function ( $actions, $userId, $user ) {
            $object = eZContentObject::fetch( (int) self::post( 'object' ) );
            if ( !$object )
                return array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', 'The content was not found.' ) );
            $version = (int) self::post( 'version' ) ?: (int) $object->attribute( 'current_version' );
            // Only a version the user may edit and that exists; the policy's limitations alone do not cover object access.
            $versionObject = $object->version( $version );
            // Same rule as the tab offers the button: a draft of the user's own. D:add-workflow-admin-ui/9
            if ( !$versionObject || !$object->canEdit() || (int) $versionObject->attribute( 'status' ) !== expWorkflowContentTab::DRAFT
                || (int) $versionObject->attribute( 'creator_id' ) !== $userId )
                return array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', 'You may not start a workflow here.' ) );
            $facts = self::objectFacts( (int) $object->attribute( 'id' ) ) + array( 'objectId' => (int) $object->attribute( 'id' ), 'version' => $version );
            $store = new expWorkflowDefinitionStore();
            $lookup = static function ( $identifier ) use ( $store ) {
                $row = $store->fetch( $identifier );
                return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
            };
            return self::runtime()->start( ( new expWorkflowBindingStore() )->listRules(), $facts, $lookup,
                array( 'userId' => $userId, 'access' => $user->hasAccessTo( 'expworkflow', 'start' ) ) );
        }, 'start' );
    }

    /**
     * The tab's "Choose reviewers" request: object (id), version (default: current), reviewers (JSON list of user ids). Needs no policy:
     * the user must have created that draft and be allowed to edit the object, like the publish that follows. D:add-workflow-review-options/5
     */
    public static function chooseReviewers( $args )
    {
        return self::run( static function ( $actions, $userId, $user ) {
            $object = eZContentObject::fetch( (int) self::post( 'object' ) );
            $version = $object ? ( (int) self::post( 'version' ) ?: (int) $object->attribute( 'current_version' ) ) : 0;
            $versionObject = $object ? $object->version( $version ) : false;
            if ( !$versionObject || !$object->canEdit() || (int) $versionObject->attribute( 'status' ) !== expWorkflowContentTab::DRAFT
                || (int) $versionObject->attribute( 'creator_id' ) !== $userId )
                return array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', 'You may not choose reviewers here.' ) );
            $ids = json_decode( self::post( 'reviewers' ), true );
            $facts = self::objectFacts( (int) $object->attribute( 'id' ) ) + array( 'objectId' => (int) $object->attribute( 'id' ), 'version' => $version );
            $store = new expWorkflowDefinitionStore();
            $lookup = static function ( $identifier ) use ( $store ) {
                $row = $store->fetch( $identifier );
                return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
            };
            $members = static function ( array $groups ) {
                eZCollaborationItemHandler::instantiate( 'expworkflow' );
                return expWorkflowCollaborationHandler::expandGroups( $groups );
            };
            return self::runtime()->chooseReviewers( ( new expWorkflowBindingStore() )->listRules(), $facts, $lookup, $userId,
                is_array( $ids ) ? $ids : array(), $members );
        }, 'none' );
    }

    /** @return expWorkflowInstance|null the instance, or null if it, its object or read access to the object is missing */
    protected static function readableInstance( $uuid )
    {
        $instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
        $object = $instance ? eZContentObject::fetch( (int) $instance->objectId ) : null;
        return $object && $object->canRead() ? $instance : null;
    }

    /** Unknown and unreadable get the same answer, so it does not reveal the instance. */
    protected static function instanceNotFound()
    {
        return array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', 'The workflow instance was not found.' ) );
    }

    /** @return array class, section, paths, language of the object, the facts the permission and the binding read */
    protected static function objectFacts( $objectId )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        if ( !$object )
            return array();
        $paths = array();
        foreach ( $object->assignedNodes() as $node )
            $paths[] = $node->attribute( 'path_string' );
        return array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ),
                      'paths' => $paths, 'language' => (string) $object->attribute( 'initial_language_code' ) );
    }

    /** @return expWorkflowDefinition|null the definition version the instance is pinned to */
    protected static function definitionOf( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    protected static function runtime()
    {
        $repository = new expWorkflowDbInstanceRepository();
        $definitionOf = static function ( expWorkflowInstance $instance ) { return self::definitionOf( $instance ); };
        $translate = static function ( $key ) { return ezpI18n::tr( 'extension/expworkflow/error', $key ); };
        return new expWorkflowRuntimeActions( new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() ), $repository, $definitionOf, $translate );
    }

    public static function validate( $args )
    {
        return self::run( static function ( $actions ) { return $actions->validate( self::post( 'definition' ) ); } );
    }

    /** Dry run: definition (the editor's JSON), object (node id), path (JSON list of transition ids). Writes nothing. D:add-workflow-outward-action-safeguards/7 */
    public static function testRun( $args )
    {
        return self::run( static function ( $actions, $userId, $user ) {
            return $actions->testRun( self::post( 'definition' ), self::post( 'object' ), self::post( 'path' ), $user );
        } );
    }

    public static function save( $args )
    {
        return self::run( static function ( $actions, $userId ) {
            $answer = $actions->save( self::post( 'definition' ), $userId );
            // The version list shows who saved a version; the new row gets the saving user's name.
            $user = eZContentObject::fetch( (int) $userId );
            if ( !empty( $answer['ok'] ) )
                $answer['creator'] = $user ? (string) $user->attribute( 'name' ) : '';
            return $answer;
        } );
    }

    public static function publish( $args )
    {
        return self::run( static function ( $actions ) { return $actions->publish( self::post( 'identifier' ), self::post( 'version' ) ); } );
    }

    public static function deleteDraft( $args )
    {
        return self::run( static function ( $actions ) { return $actions->deleteDraft( self::post( 'identifier' ), self::post( 'version' ) ); } );
    }

    public static function duplicate( $args )
    {
        return self::run( static function ( $actions, $userId ) {
            return $actions->duplicate( self::post( 'identifier' ), self::post( 'new_identifier' ), $userId );
        } );
    }

    public static function archive( $args )
    {
        return self::run( static function ( $actions ) { return $actions->archive( self::post( 'identifier' ) ); } );
    }

    public static function move( $args )
    {
        return self::run( static function ( $actions, $userId ) {
            return $actions->move( self::post( 'identifier' ), self::post( 'to' ), $userId );
        } );
    }

    /**
     * The subtree of a binding as the path string the resolver compares with ("/1/2/61/"). The editor asks for a node
     * ID; a bare "61" stored as "/61/" never matched a node path. A path is taken as it is.
     *
     * @param string $value node ID, path string or ''
     * @return string|null the path, '' for no subtree, null for a node ID that names no node
     */
    public static function subtreePath( $value, ?callable $pathOfNode = null )
    {
        $value = trim( (string) $value );
        if ( !preg_match( '/^[1-9][0-9]*\z/', $value ) )
            return $value;
        $pathOfNode = $pathOfNode ?: static function ( $nodeId ) {
            $node = eZContentObjectTreeNode::fetch( (int) $nodeId, false, false );
            return is_array( $node ) && isset( $node['path_string'] ) ? (string) $node['path_string'] : null;
        };
        $path = $pathOfNode( (int) $value );
        return $path === null || $path === '' ? null : $path;
    }

    public static function bindingSave( $args )
    {
        return self::run( static function ( $actions ) {
            // Inside run(): only a user with expworkflow/design learns whether a node ID exists.
            $subtree = self::subtreePath( self::post( 'subtree' ) );
            if ( $subtree === null )
                return array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', 'The node was not found.' ) );
            $answer = $actions->bindingSave( array(
                'definition' => self::post( 'definition' ), 'class' => self::post( 'class' ) ?: expWorkflowBinding::ANY_CLASS,
                'subtree' => $subtree, 'section' => self::post( 'section' ), 'language' => self::post( 'language' ),
                'priority' => self::post( 'priority' ), 'start_state' => self::post( 'start_state' ),
                // An empty value is the default (publishing); an unknown one is refused by the action. D:add-workflow-content-change-gates/10
                'operation' => self::post( 'operation' ), 'enabled' => in_array( self::post( 'enabled' ), array( '', '1' ), true ),
            ) );
            // The chip shows the stored path, not the node ID that was typed.
            if ( !empty( $answer['ok'] ) )
                $answer['subtree'] = expWorkflowBinding::normalizeSubtree( $subtree );
            return $answer;
        } );
    }

    public static function bindingToggle( $args )
    {
        return self::run( static function ( $actions ) {
            $enabled = self::post( 'enabled' );
            if ( !in_array( $enabled, array( '0', '1' ), true ) )
                return array( 'ok' => false, 'findings' => array(), 'error' => ezpI18n::tr( 'extension/expworkflow/error', 'The request failed.' ) );
            return $actions->bindingToggle( self::post( 'id' ), $enabled === '1' );
        } );
    }

    public static function bindingDelete( $args )
    {
        return self::run( static function ( $actions ) { return $actions->bindingDelete( self::post( 'id' ) ); } );
    }
}
