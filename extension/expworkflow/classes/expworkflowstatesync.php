<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Makes sure the object state group and one state per stage exist for a definition. D:add-workflow-runtime/4
 *
 * Not run on publish: the first start of an instance calls ensure(). The kernel makes the FIRST state
 * of a new group the default state of every object, so the start stage is created first.
 */
class expWorkflowStateSync
{
    /** @var array Request cache: definition identifier + stage id hash => result of ensure() */
    protected static $done = array();

    /** @return string Group identifier: the named group, or wf_<identifier>. */
    public static function groupIdentifier( expWorkflowDefinition $definition )
    {
        $named = $definition->stateGroup();
        return $named !== '' ? $named : 'wf_' . $definition->identifier();
    }

    /**
     * @throws expWorkflowStateSyncException for a named group the kernel never lets anyone assign
     */
    public static function assertUsable( $groupIdentifier, $named )
    {
        if ( $named && eZContentObjectStateGroup::isSystemIdentifier( $groupIdentifier ) )
            throw new expWorkflowStateSyncException( "The state group '$groupIdentifier' belongs to the kernel and cannot be used by a workflow" );
    }

    /** @return string[] Stage ids, the start stage first. */
    public static function stageIds( expWorkflowDefinition $definition )
    {
        $ids = array();
        foreach ( $definition->stages() as $stage )
        {
            if ( isset( $stage['id'] ) && is_scalar( $stage['id'] ) )
                $ids[] = (string) $stage['id'];
        }
        $start = $definition->start();
        $at = array_search( $start, $ids, true );
        if ( $at !== false && $at > 0 )
        {
            array_splice( $ids, $at, 1 );
            array_unshift( $ids, $start );
        }
        return $ids;
    }

    /** @return string Request-cache key: group, definition identifier and stage ids. */
    public static function cacheKey( expWorkflowDefinition $definition )
    {
        return self::groupIdentifier( $definition ) . ':' . $definition->identifier() . ':' . md5( implode( "\n", self::stageIds( $definition ) ) );
    }

    public static function resetCache()
    {
        self::$done = array();
    }

    /**
     * Idempotent and cached per request.
     *
     * @return array array( 'group' => string, 'created_group' => bool, 'created_states' => string[] )
     * @throws expWorkflowStateSyncException
     */
    public static function ensure( expWorkflowDefinition $definition )
    {
        $groupIdentifier = self::groupIdentifier( $definition );
        $named = $definition->stateGroup() !== '';
        self::assertUsable( $groupIdentifier, $named );
        $ids = self::stageIds( $definition );
        $key = self::cacheKey( $definition );
        if ( isset( self::$done[$key] ) )
            return array( 'group' => $groupIdentifier, 'created_group' => false, 'created_states' => array() );

        $names = array();
        foreach ( $definition->stages() as $stage )
        {
            if ( isset( $stage['id'] ) && is_scalar( $stage['id'] ) )
                $names[(string) $stage['id']] = isset( $stage['name'] ) && is_scalar( $stage['name'] ) ? (string) $stage['name'] : (string) $stage['id'];
        }

        $result = array( 'group' => $groupIdentifier, 'created_group' => false, 'created_states' => array() );
        $language = eZContentLanguage::topPriorityMainLanguage();
        $locale = $language instanceof eZContentLanguage ? $language->attribute( 'locale' ) : 'eng-GB';

        // A named group that does not exist yet is created like wf_<identifier>.
        $group = eZContentObjectStateGroup::fetchByIdentifier( $groupIdentifier );
        if ( !$group instanceof eZContentObjectStateGroup )
        {
            $group = new eZContentObjectStateGroup();
            $group->setAttribute( 'identifier', $groupIdentifier );
            $translation = $group->translationByLocale( $locale );
            if ( !$translation )
                throw new expWorkflowStateSyncException( "The language $locale is not available for the state group '$groupIdentifier'" );
            $group->setAttribute( 'default_language_id', (int) $translation->realLanguageID() );
            $translation->setAttribute( 'name', $definition->name() !== '' ? $definition->name() : $groupIdentifier );
            $translation->setAttribute( 'description', '' );
            $group->store();
            $group = eZContentObjectStateGroup::fetchByIdentifier( $groupIdentifier );
            $result['created_group'] = true;
            eZDebug::writeNotice( "Created state group $groupIdentifier", __METHOD__ );
        }

        $groupLocale = $locale;
        $defaultLanguage = eZContentLanguage::fetch( (int) $group->attribute( 'default_language_id' ) );
        if ( $defaultLanguage instanceof eZContentLanguage )
            $groupLocale = $defaultLanguage->attribute( 'locale' );

        foreach ( $ids as $id )
        {
            if ( $group->stateByIdentifier( $id ) instanceof eZContentObjectState )
                continue;
            $new = $group->newState( $id );
            $translation = $new->translationByLocale( $groupLocale );
            if ( !$translation )
                throw new expWorkflowStateSyncException( "The language $groupLocale is not available for the state $groupIdentifier/$id" );
            $new->setAttribute( 'default_language_id', (int) $translation->realLanguageID() );
            $translation->setAttribute( 'name', $names[$id] );
            $translation->setAttribute( 'description', '' );
            $new->store();
            $group = eZContentObjectStateGroup::fetchByIdentifier( $groupIdentifier );
            $result['created_states'][] = $id;
            eZDebug::writeNotice( "Added state $groupIdentifier/$id", __METHOD__ );
        }

        if ( $result['created_group'] || $result['created_states'] )
        {
            eZContentObjectState::cleanDefaultsCache();
            eZExpiryHandler::instance()->setTimestamp( 'state-limitations', time() );
            eZExpiryHandler::instance()->store();
        }
        self::$done[$key] = true;
        return $result;
    }

    /** @return int User id of the system user ([Runtime] SystemUserID, default 14). */
    public static function systemUserId()
    {
        $id = (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );
        return $id > 0 ? $id : 14;
    }

    /**
     * Assigns the state of $stageId to the object as the system user, for every transition. D:add-workflow-runtime/5
     *
     * An editor needs no state/assign on wf_*; the previous user is current again afterwards, also on an error.
     *
     * @throws expWorkflowStateSyncException when the system user or the state does not exist
     */
    public static function setState( $objectId, expWorkflowDefinition $definition, $stageId )
    {
        $groupIdentifier = self::groupIdentifier( $definition );
        $group = eZContentObjectStateGroup::fetchByIdentifier( $groupIdentifier );
        $state = $group instanceof eZContentObjectStateGroup ? $group->stateByIdentifier( (string) $stageId ) : false;
        if ( !$state instanceof eZContentObjectState )
            throw new expWorkflowStateSyncException( "The state $groupIdentifier/$stageId does not exist; ensure() has not run" );

        $systemId = self::systemUserId();
        $system = eZUser::fetch( $systemId );
        if ( !$system instanceof eZUser )
            throw new expWorkflowStateSyncException( "The workflow system user $systemId does not exist ([Runtime] SystemUserID)" );

        $object = eZContentObject::fetch( (int) $objectId );
        if ( !$object instanceof eZContentObject )
            throw new expWorkflowStateSyncException( "The object $objectId does not exist" );

        $previous = eZUser::currentUser();
        $previousId = (int) $previous->attribute( 'contentobject_id' );
        eZUser::setCurrentlyLoggedInUser( $system, $systemId, eZUser::NO_SESSION_REGENERATE );
        try
        {
            eZContentOperationCollection::updateObjectState( (int) $objectId, array( (int) $state->attribute( 'id' ) ) );
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $previous, $previousId, eZUser::NO_SESSION_REGENERATE );
        }
        // updateObjectState() silently drops states the user may not assign; do not let the engine believe in them.
        eZContentObject::clearCache( array( (int) $objectId ) );
        $object = eZContentObject::fetch( (int) $objectId );
        if ( !in_array( (int) $state->attribute( 'id' ), array_map( 'intval', $object->attribute( 'state_id_array' ) ), true ) )
            throw new expWorkflowStateSyncException( "The state $groupIdentifier/$stageId was not assigned; the system user $systemId may lack state/assign" );
    }
}
