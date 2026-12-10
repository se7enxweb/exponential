<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The `notify` action: tells the named recipients about a transition. validate() is kernel-free.
 * D:add-workflow-integrations/2
 */
class expWorkflowNotifyAction implements expWorkflowAction, expWorkflowActionParameters
{
    /** data_text2 of the item. */
    const TYPE = 'notify';

    /** Events a notify action can listen to; `remind` is the timer's own string value. D:add-workflow-review-options/7 */
    const EVENTS = array( 'enter', 'comment', 'vote', 'transition' );

    /**
     * The effective event list: `on` as a list, else the default of the place (`enter` in on_enter, `transition` in
     * transition actions). The string `remind` (timer reminders) yields array( 'remind' ). D:add-workflow-review-options/7
     * @param string $place `on_enter` or `transition`
     * @return string[]
     */
    public static function eventsOf( array $params, $place )
    {
        $on = $params['on'] ?? null;
        if ( $on === 'remind' )
            return array( 'remind' );
        if ( is_array( $on ) && $on !== array() )
            return array_values( array_unique( array_filter( $on, 'is_string' ) ) );
        return array( $place === 'transition' ? 'transition' : 'enter' );
    }

    /**
     * Place-aware check: `on` is `remind` or a list of EVENTS, and comment/vote only in the on_enter of a waiting stage.
     * @param array $place `place` and `stage_kind`
     * @return string|null
     */
    public function validateAt( array $params, array $definition, array $place )
    {
        $key = $this->validate( $params, $definition );
        if ( $key !== null )
            return $key;
        $onWaiting = ( $place['place'] ?? null ) === 'on_enter' && ( $place['stage_kind'] ?? null ) === 'waiting';
        if ( !$onWaiting && array_intersect( self::eventsOf( $params, (string) ( $place['place'] ?? '' ) ), array( 'comment', 'vote' ) ) )
            return 'notify_on_needs_waiting_stage';
        return null;
    }

    public function validate( array $params, array $definition )
    {
        $to = $params['to'] ?? null;
        if ( !is_array( $to ) || $to === array() )
            return 'notify_no_recipient';
        foreach ( $to as $token )
        {
            if ( !expWorkflowRecipients::isKnownToken( $token ) )
                return 'notify_unknown_recipient';
        }
        if ( array_key_exists( 'on', $params ) && $params['on'] !== 'remind' )
        {
            $on = $params['on'];
            if ( !is_array( $on ) || $on === array() )
                return 'notify_unknown_on';
            foreach ( $on as $event )
            {
                if ( !in_array( $event, self::EVENTS, true ) )
                    return 'notify_unknown_on';
            }
        }
        return null;
    }

    /**
     * The line naming the acting user for a `vote` or `comment` event (texts `notify_event_vote`, `notify_event_comment`);
     * empty for other events. D:add-workflow-review-options/7
     * @param array $params event data: event, transition (id), votes, needed, comment
     * @param string $userName display name of the acting user
     * @return string
     */
    public static function eventLine( array $params, $userName )
    {
        $event = $params['event'] ?? '';
        $args = array( '%user' => (string) $userName, '%transition' => (string) ( $params['transition'] ?? '' ) );
        if ( $event === 'vote' )
            return ezpI18n::tr( 'extension/expworkflow', 'notify_event_vote', null,
                $args + array( '%votes' => (string) (int) ( $params['votes'] ?? 0 ), '%needed' => (string) (int) ( $params['needed'] ?? 0 ) ) );
        if ( $event === 'comment' )
            return ezpI18n::tr( 'extension/expworkflow', 'notify_event_comment', null, $args + array( '%comment' => trim( (string) ( $params['comment'] ?? '' ) ) ) );
        return '';
    }

    /**
     * Params key `_job`: the id of the running queue job, set by expWorkflowActionHandler; it makes a retried job find its
     * item again (data_float1). Without it every run creates an item. D:add-workflow-integrations/2
     */
    public function run( expWorkflowInstance $instance, array $params )
    {
        $jobId = (int) ( $params['_job'] ?? 0 );
        $db = eZDB::instance();
        if ( $jobId > 0 )
        {
            $rows = $db->arrayQuery( 'SELECT id FROM ezcollab_item WHERE type_identifier = \'expworkflow\' AND data_text2 = \'' . self::TYPE
                . '\' AND data_int3 = ' . (int) $instance->id . ' AND data_float1 = ' . $jobId );
            if ( $rows )
                return;
        }
        $rows = $db->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        $definition = $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        // An event names the stage it happened in; the instance may have moved on since. D:add-workflow-review-options/7
        $eventStage = isset( $params['stage'] ) && is_string( $params['stage'] ) && $definition ? $definition->stage( $params['stage'] ) : null;
        $stage = $eventStage ?: ( $definition ? $definition->stage( $instance->stage ) : null );
        $stage = is_array( $stage ) ? $stage : array( 'id' => $instance->stage );
        // A reminder job carries `to` as one string token (expWorkflowTimerPlanner::runReminder()). D:add-workflow-integrations/2
        $to = $params['to'] ?? array();
        $tokens = is_array( $to ) ? $to : ( is_string( $to ) && $to !== '' ? array( $to ) : array() );
        $users = expWorkflowRecipients::resolve( $instance, $stage, $tokens )['users'];
        if ( !$users )
        {
            eZDebug::writeWarning( 'notify: no recipient resolved for instance ' . (int) $instance->id, __METHOD__ ); // D:add-workflow-integrations/2
            return;
        }

        eZCollaborationItemHandler::instantiate( 'expworkflow' );
        $object = eZContentObject::fetch( (int) $instance->objectId );
        $name = $object ? $object->attribute( 'name' ) : '#' . (int) $instance->objectId;
        $message = $name . ': ' . ( isset( $stage['id'] ) ? $stage['id'] : $instance->stage );
        if ( ( $params['on'] ?? '' ) === 'remind' && isset( $params['transition'] ) && is_string( $params['transition'] ) )
            $message .= "\n" . $params['transition'] . ( isset( $params['due'] ) ? ' ' . gmdate( 'Y-m-d H:i', (int) $params['due'] ) . ' UTC' : '' );
        if ( in_array( $params['event'] ?? '', array( 'vote', 'comment' ), true ) )
        {
            $actor = eZUser::fetch( (int) ( $params['user'] ?? 0 ) );
            $actorObject = $actor ? $actor->contentObject() : null;
            $message .= "\n" . self::eventLine( $params, $actorObject ? $actorObject->attribute( 'name' ) : '#' . (int) ( $params['user'] ?? 0 ) );
        }
        if ( isset( $params['message'] ) && is_scalar( $params['message'] ) && trim( (string) $params['message'] ) !== '' )
            $message .= "\n" . trim( (string) $params['message'] );

        $item = eZCollaborationItem::create( 'expworkflow', (int) eZUser::currentUserID() );
        $item->setAttribute( 'data_int1', (int) $instance->objectId );
        $item->setAttribute( 'data_int2', (int) $instance->version );
        $item->setAttribute( 'data_int3', (int) $instance->id );
        $item->setAttribute( 'data_float1', $jobId );
        $item->setAttribute( 'data_text1', '' );
        $item->setAttribute( 'data_text2', self::TYPE );
        $item->setAttribute( 'data_text3', $message );
        $item->setAttribute( 'status', eZCollaborationItem::STATUS_INACTIVE ); // a message, not a task
        $item->store();
        foreach ( $users as $userId )
        {
            eZCollaborationItemParticipantLink::create( $item->attribute( 'id' ), $userId, eZCollaborationItemParticipantLink::ROLE_STANDARD,
                eZCollaborationItemParticipantLink::TYPE_USER )->store();
            $groupId = eZCollaborationProfile::instance( $userId )->attribute( 'main_group' );
            eZCollaborationItemGroupLink::addItem( $groupId, $item->attribute( 'id' ), $userId );
        }
        $item->createNotificationEvent();
    }

    public function parameterFields()
    {
        return array(
            array( 'name' => 'to', 'type' => 'tokens' ),
        );
    }

    public function isOutward()
    {
        return false;
    }

    public function isJob()
    {
        return false;
    }

    public function label()
    {
        return 'Notify';
    }
}
