<?php
/**
 * The set editorial (doc/eng-us/headless/versions-and-editorial.md): versions, drafts, the field-wise difference of
 * two versions, the publishing schedule of an object, the collaboration inbox and the decisions of approvals, for
 * editorial front ends and agents:
 *
 *   GET  /api/content/v1/editorial/objects/{objectId}/versions                     editorialVersions
 *   GET  /api/content/v1/editorial/objects/{objectId}/versions/{version}           editorialVersion
 *   GET  /api/content/v1/editorial/objects/{objectId}/diff?from=&to=&language=     editorialDiff
 *   POST /api/content/v1/editorial/objects/{objectId}/drafts                       editorialDraftsCreate
 *   POST /api/content/v1/editorial/objects/{objectId}/versions/{version}/discard   editorialDraftsDiscard
 *   GET  /api/content/v1/editorial/objects/{objectId}/schedule                     editorialSchedule
 *   GET  /api/content/v1/editorial/inbox                                           editorialInbox
 *   POST /api/content/v1/editorial/approvals/{itemId}/approve                      editorialApprovalApprove
 *   POST /api/content/v1/editorial/approvals/{itemId}/reject                       editorialApprovalReject
 *   POST /api/content/v1/editorial/approvals/{itemId}/comments                     editorialApprovalComment
 *
 * The rules are the kernel's: content/versionread and each version's canVersionRead(), content/diff, content/edit and
 * canVersionRemove() (a draft only), the inbox of the requester (expCollaborationInbox, approvers by role or group as
 * the handler says: inboxIsApprover), a decision only by an approver of a waiting approval. Signed-in users only;
 * an unknown object, version or item and one the requester may not see answer 404 alike. A user or password field is
 * never answered in a difference.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiEditorialOperations implements expApiOperationProvider
{
    /** The version statuses by name */
    const STATUSES = array( 'draft' => 0, 'published' => 1, 'pending' => 2, 'archived' => 3, 'rejected' => 4, 'internal_draft' => 5 );

    /** Datatypes never answered in a difference */
    const SECRET_DATATYPES = array( 'ezuser', 'ezpassword' );

    public function set()
    {
        return 'editorial';
    }

    public function description()
    {
        return 'Versions, drafts, differences, the schedule, the collaboration inbox and approvals.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'eZContentObjectVersion' ) && class_exists( 'expCollaborationInbox' ) && class_exists( 'expContentSchedule' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullable = array( 'type' => array( 'string', 'null' ) );
        $int = array( 'type' => 'integer' );
        $bool = array( 'type' => 'boolean' );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $scheduleField = array( 'type' => 'object', 'required' => array( 'available', 'field', 'precision', 'why', 'at' ),
                                'properties' => array( 'available' => $bool, 'field' => $nullable,
                                                       'precision' => array( 'type' => array( 'string', 'null' ), 'description' => 'date or datetime.' ),
                                                       'why' => array( 'type' => array( 'string', 'null' ), 'description' => 'Why not: no_wait_event, no_hide_setting.' ),
                                                       'at' => array( 'type' => array( 'string', 'null' ), 'description' => 'The date the field carries (ISO 8601).' ) ) );
        return array(
            'EditorialVersion' => array(
                'type' => 'object', 'required' => array( 'objectId', 'version', 'status', 'creatorId', 'mine', 'created', 'modified', 'initialLanguage', 'languages' ),
                'properties' => array( 'objectId' => $int, 'version' => $int,
                                       'status' => array( 'type' => 'string', 'enum' => array_keys( self::STATUSES ) ),
                                       'creatorId' => $int, 'mine' => $bool,
                                       'created' => array( 'type' => 'string', 'description' => 'ISO 8601.' ), 'modified' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                       'initialLanguage' => $string, 'languages' => array( 'type' => 'array', 'items' => $string ) ),
            ),
            'EditorialVersionPage' => array( 'type' => 'object', 'required' => array( 'items', 'total', 'offset', 'limit' ),
                                             'properties' => array( 'items' => array( 'type' => 'array', 'items' => $ref( 'EditorialVersion' ) ), 'total' => $int, 'offset' => $int, 'limit' => $int ) ),
            'EditorialDiffField' => array( 'type' => 'object', 'required' => array( 'identifier', 'datatype', 'from', 'to', 'changed' ),
                                           'properties' => array( 'identifier' => $string, 'datatype' => $string,
                                                                  'from' => array( 'type' => array( 'string', 'null' ), 'description' => 'The field in the datatype\'s string form (null: not in that version).' ),
                                                                  'to' => $nullable, 'changed' => $bool ) ),
            'EditorialDiff' => array( 'type' => 'object', 'required' => array( 'objectId', 'from', 'to', 'language', 'changed', 'fields' ),
                                      'properties' => array( 'objectId' => $int, 'from' => $int, 'to' => $int, 'language' => $string,
                                                             'changed' => array( 'type' => 'integer', 'description' => 'How many fields differ.' ),
                                                             'fields' => array( 'type' => 'array', 'items' => $ref( 'EditorialDiffField' ) ) ) ),
            'EditorialSchedule' => array( 'type' => 'object', 'required' => array( 'objectId', 'publish', 'takeDown' ),
                                          'properties' => array( 'objectId' => $int,
                                                                 'publish' => $scheduleField + array( 'description' => 'Publish at: the date of the newest draft, which a wait-until-date event waits for.' ),
                                                                 'takeDown' => $scheduleField + array( 'description' => 'Take down at: the date of the published version, which the hide cronjob reads.' ) ) ),
            'EditorialInboxItem' => array(
                'type' => 'object',
                'required' => array( 'id', 'type', 'typeName', 'state', 'title', 'objectId', 'version', 'authorId', 'isCreator', 'isApprover', 'unread', 'unreadMessages',
                                     'messageCount', 'groupId', 'created', 'modified' ),
                'properties' => array( 'id' => $int, 'type' => $string, 'typeName' => $string,
                                       'state' => array( 'type' => 'string', 'enum' => array( 'waiting', 'approved', 'denied', 'open', 'closed' ) ),
                                       'title' => $string, 'objectId' => $int, 'version' => $int, 'authorId' => $int, 'isCreator' => $bool, 'isApprover' => $bool,
                                       'unread' => $bool, 'unreadMessages' => $int, 'messageCount' => $int, 'groupId' => $int,
                                       'created' => array( 'type' => 'string', 'description' => 'ISO 8601.' ), 'modified' => array( 'type' => 'string', 'description' => 'ISO 8601.' ) ),
            ),
            'EditorialInbox' => array(
                'type' => 'object', 'required' => array( 'items', 'total', 'offset', 'limit', 'waiting', 'waitingForMe', 'unreadItems' ),
                'properties' => array( 'items' => array( 'type' => 'array', 'items' => $ref( 'EditorialInboxItem' ) ), 'total' => $int, 'offset' => $int, 'limit' => $int,
                                       'waiting' => $int, 'waitingForMe' => $int, 'unreadItems' => $int ),
            ),
        );
    }

    public function operations()
    {
        $objectId = array( 'type' => 'integer', 'minimum' => 1 );
        $version = array( 'type' => 'integer', 'minimum' => 1 );
        $itemId = array( 'type' => 'integer', 'minimum' => 1 );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $object = function ( array $properties, array $required ) {
            return array( 'type' => 'object', 'additionalProperties' => false, 'required' => $required, 'properties' => $properties );
        };
        $internal = array( 'internal' => true );
        $comment = array( 'type' => 'string', 'maxLength' => 2000, 'description' => 'A comment kept as a message of the item.' );
        return array(
            array( 'id' => 'editorial.versions', 'http' => array( 'GET', '/objects/{objectId}/versions' ), 'summary' => 'The versions of an object the requester may read, newest first.',
                   'input' => $object( array( 'objectId' => $objectId,
                                              'status' => array( 'type' => 'string', 'enum' => array_merge( array( 'all' ), array_keys( self::STATUSES ) ), 'default' => 'all' ),
                                              'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 ),
                                              'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ), array( 'objectId' ) ),
                   'output' => $ref( 'EditorialVersionPage' ), 'policy' => array( 'content', 'versionread' ), 'handler' => array( __CLASS__, 'versions' ) ) + $internal,
            array( 'id' => 'editorial.version', 'http' => array( 'GET', '/objects/{objectId}/versions/{version}' ), 'summary' => 'One version of an object.',
                   'input' => $object( array( 'objectId' => $objectId, 'version' => $version ), array( 'objectId', 'version' ) ),
                   'output' => $ref( 'EditorialVersion' ), 'policy' => array( 'content', 'versionread' ), 'handler' => array( __CLASS__, 'getVersion' ) ) + $internal,
            array( 'id' => 'editorial.diff', 'http' => array( 'GET', '/objects/{objectId}/diff' ), 'summary' => 'The field-wise difference of two versions of an object.',
                   'input' => $object( array( 'objectId' => $objectId, 'from' => $version,
                                              'to' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Default: the current version.' ),
                                              'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$', 'description' => 'Default: the object\'s main language.' ) ),
                                       array( 'objectId', 'from' ) ),
                   'output' => $ref( 'EditorialDiff' ), 'policy' => array( 'content', 'diff' ), 'handler' => array( __CLASS__, 'diff' ) ) + $internal,
            array( 'id' => 'editorial.drafts.create', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}/drafts' ),
                   'summary' => 'Creates a draft of an object, from the current or a given version, in a language.',
                   'input' => $object( array( 'objectId' => $objectId, 'fromVersion' => $version,
                                              'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$' ) ), array( 'objectId' ) ),
                   'output' => $ref( 'EditorialVersion' ), 'policy' => array( 'content', 'edit' ), 'handler' => array( __CLASS__, 'createDraft' ) ) + $internal,
            array( 'id' => 'editorial.drafts.discard', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}/versions/{version}/discard' ),
                   'summary' => 'Discards a draft the requester may remove.',
                   'input' => $object( array( 'objectId' => $objectId, 'version' => $version ), array( 'objectId', 'version' ) ),
                   'output' => $ref( 'EditorialVersion' ), 'policy' => array( 'content', 'edit' ), 'handler' => array( __CLASS__, 'discardDraft' ) ) + $internal,
            array( 'id' => 'editorial.schedule', 'http' => array( 'GET', '/objects/{objectId}/schedule' ),
                   'summary' => 'When an object is to be published and taken down, and whether its class can be scheduled.',
                   'input' => $object( array( 'objectId' => $objectId ), array( 'objectId' ) ),
                   'output' => $ref( 'EditorialSchedule' ), 'policy' => array( 'content', 'edit' ), 'handler' => array( __CLASS__, 'schedule' ) ) + $internal,
            array( 'id' => 'editorial.inbox', 'http' => array( 'GET', '/inbox' ), 'summary' => 'The collaboration inbox of the requester: approvals and other items, newest first.',
                   'input' => $object( array( 'status' => array( 'type' => 'string', 'enum' => array( 'all', 'waiting', 'approved', 'denied', 'open', 'closed' ), 'default' => 'all' ),
                                              'role' => array( 'type' => 'string', 'enum' => array( 'all', 'approver', 'author' ), 'default' => 'all' ),
                                              'type' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]{1,40}$', 'description' => 'A collaboration type (ezapprove ...).' ),
                                              'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 ),
                                              'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ), array() ),
                   'output' => $ref( 'EditorialInbox' ), 'policy' => 'user', 'handler' => array( __CLASS__, 'inbox' ) ) + $internal,
            array( 'id' => 'editorial.approval.approve', 'kind' => 'mutation', 'http' => array( 'POST', '/approvals/{itemId}/approve' ),
                   'summary' => 'Approves a waiting approval as one of its approvers; the approval workflow then publishes the version (workflow cronjob).',
                   'input' => $object( array( 'itemId' => $itemId, 'comment' => $comment ), array( 'itemId' ) ),
                   'output' => $ref( 'EditorialInboxItem' ), 'policy' => 'user', 'handler' => array( __CLASS__, 'approve' ) ) + $internal,
            array( 'id' => 'editorial.approval.reject', 'kind' => 'mutation', 'http' => array( 'POST', '/approvals/{itemId}/reject' ),
                   'summary' => 'Rejects a waiting approval as one of its approvers.',
                   'input' => $object( array( 'itemId' => $itemId, 'comment' => $comment ), array( 'itemId' ) ),
                   'output' => $ref( 'EditorialInboxItem' ), 'policy' => 'user', 'handler' => array( __CLASS__, 'reject' ) ) + $internal,
            array( 'id' => 'editorial.approval.comment', 'kind' => 'mutation', 'http' => array( 'POST', '/approvals/{itemId}/comments' ),
                   'summary' => 'Adds a comment to a collaboration item the requester takes part in.',
                   'input' => $object( array( 'itemId' => $itemId, 'text' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 2000 ) ), array( 'itemId', 'text' ) ),
                   'output' => $ref( 'EditorialInboxItem' ), 'policy' => 'user', 'handler' => array( __CLASS__, 'comment' ) ) + $internal,
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * @param int $time
     * @return string ISO 8601 (UTC)
     */
    protected static function iso( $time )
    {
        return gmdate( 'Y-m-d\TH:i:s\Z', (int)$time );
    }

    /**
     * The difference of two data maps given as identifier => array( datatype, string or null ) (pure).
     *
     * @param array $from
     * @param array $to
     * @return array fields, changed
     */
    public static function difference( array $from, array $to )
    {
        $fields = array();
        $changed = 0;
        foreach ( array_unique( array_merge( array_keys( $from ), array_keys( $to ) ) ) as $identifier )
        {
            $datatype = isset( $to[$identifier] ) ? $to[$identifier][0] : $from[$identifier][0];
            // a user account, a password, or a field graphql.ini hides (the third element: not shown, plainMap())
            $secret = in_array( $datatype, self::SECRET_DATATYPES, true ) || !empty( $to[$identifier][2] ) || !empty( $from[$identifier][2] );
            $a = !$secret && isset( $from[$identifier] ) ? $from[$identifier][1] : null;
            $b = !$secret && isset( $to[$identifier] ) ? $to[$identifier][1] : null;
            $differs = !$secret && $a !== $b;
            $changed += $differs ? 1 : 0;
            $fields[] = array( 'identifier' => (string)$identifier, 'datatype' => (string)$datatype, 'from' => $a, 'to' => $b, 'changed' => $differs );
        }
        return array( 'fields' => $fields, 'changed' => $changed );
    }

    /**
     * An inbox row (expCollaborationInbox::row()) as the contract shows it (pure).
     *
     * @param array $row
     * @return array
     */
    public static function inboxItem( array $row )
    {
        return array( 'id' => (int)$row['id'], 'type' => (string)$row['type'], 'typeName' => (string)$row['type_name'], 'state' => (string)$row['state'],
                      'title' => (string)$row['title'], 'objectId' => (int)$row['object_id'], 'version' => (int)$row['version'], 'authorId' => (int)$row['author_id'],
                      'isCreator' => (bool)$row['is_creator'], 'isApprover' => (bool)$row['is_approver'], 'unread' => (bool)$row['is_unread'],
                      'unreadMessages' => (int)$row['unread_messages'], 'messageCount' => (int)$row['message_count'], 'groupId' => (int)$row['group_id'],
                      'created' => self::iso( $row['created'] ), 'modified' => self::iso( $row['modified'] ) );
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @return eZContentObject an object the user may read; 404 otherwise
     */
    protected static function object( $objectId )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        if ( !$object instanceof eZContentObject || !$object->canRead() )
            throw new expApiProblem( 404, 'There is no object ' . (int)$objectId . ' you may read.' );
        return $object;
    }

    /**
     * @return eZContentObjectVersion a version the user may read; 404 otherwise
     */
    protected static function readableVersion( eZContentObject $object, $version )
    {
        $v = $object->version( (int)$version );
        if ( !$v instanceof eZContentObjectVersion || !$v->canVersionRead() )
            throw new expApiProblem( 404, 'There is no version ' . (int)$version . ' of object ' . (int)$object->attribute( 'id' ) . ' you may read.' );
        return $v;
    }

    /**
     * @return array a version as the contract shows it
     */
    public static function versionShape( eZContentObjectVersion $v, eZUser $user )
    {
        $status = array_search( (int)$v->attribute( 'status' ), self::STATUSES, true );
        $languages = array();
        foreach ( (array)$v->translationList( false, false ) as $language )
            $languages[] = is_object( $language ) ? (string)$language->attribute( 'language_code' ) : (string)$language;
        return array( 'objectId' => (int)$v->attribute( 'contentobject_id' ), 'version' => (int)$v->attribute( 'version' ),
                      'status' => $status === false ? 'draft' : (string)$status, 'creatorId' => (int)$v->attribute( 'creator_id' ),
                      'mine' => (int)$v->attribute( 'creator_id' ) === (int)$user->attribute( 'contentobject_id' ),
                      'created' => self::iso( $v->attribute( 'created' ) ), 'modified' => self::iso( $v->attribute( 'modified' ) ),
                      'initialLanguage' => (string)$v->initialLanguageCode(), 'languages' => array_values( array_unique( $languages ) ) );
    }

    /**
     * @return array identifier => array( datatype, string or null ) of a version in a language
     */
    protected static function plainMap( eZContentObject $object, $version, $language )
    {
        $map = array();
        $class = (string)$object->attribute( 'class_identifier' );
        foreach ( (array)$object->fetchDataMap( (int)$version, $language ) as $identifier => $attribute )
        {
            $datatype = (string)$attribute->attribute( 'data_type_string' );
            // graphql.ini HiddenFieldList[] and HiddenDatatypeList[] (expApiOperationCall::fieldShown(); a signed-in request)
            $hidden = !expApiOperationCall::fieldShown( $class, (string)$identifier, $datatype, true );
            $map[(string)$identifier] = array( $datatype, $hidden ? null : (string)$attribute->toString(), $hidden );
        }
        return $map;
    }

    /**
     * @return array an inbox row of an item the user takes part in; 404 otherwise
     */
    protected static function row( $itemId )
    {
        $row = expCollaborationInbox::fetchRow( (int)$itemId );
        if ( !is_array( $row ) )
            throw new expApiProblem( 404, 'There is no collaboration item ' . (int)$itemId . ' of yours.' );
        return $row;
    }

    // ------------------------------------------------------------------ handlers

    public static function versions( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        $status = isset( $input['status'] ) ? (string)$input['status'] : 'all';
        $items = array();
        foreach ( (array)$object->versions() as $v )
        {
            if ( !$v->canVersionRead() || ( $status !== 'all' && (int)$v->attribute( 'status' ) !== self::STATUSES[$status] ) )
                continue;
            $items[] = self::versionShape( $v, $call->user );
        }
        usort( $items, function ( $a, $b ) { return $b['version'] - $a['version']; } );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 20;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        return array( 'items' => array_slice( $items, $offset, $limit ), 'total' => count( $items ), 'offset' => $offset, 'limit' => $limit );
    }

    public static function getVersion( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        return self::versionShape( self::readableVersion( $object, $input['version'] ), $call->user );
    }

    public static function diff( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        if ( !$object->checkAccess( 'diff' ) )
            throw new expApiProblem( 403, 'You may not compare versions of this object (content/diff).' );
        $to = isset( $input['to'] ) ? (int)$input['to'] : (int)$object->attribute( 'current_version' );
        $from = self::readableVersion( $object, $input['from'] );
        $toVersion = self::readableVersion( $object, $to );
        $language = isset( $input['language'] ) ? (string)$input['language'] : (string)$object->attribute( 'initial_language_code' );
        $difference = self::difference( self::plainMap( $object, $from->attribute( 'version' ), $language ),
                                        self::plainMap( $object, $toVersion->attribute( 'version' ), $language ) );
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'from' => (int)$from->attribute( 'version' ), 'to' => $to, 'language' => $language ) + $difference;
    }

    public static function createDraft( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        if ( !$object->canEdit() )
            throw new expApiProblem( 403, 'You may not edit this object.' );
        $from = isset( $input['fromVersion'] ) ? (int)$input['fromVersion'] : false;
        if ( $from )
            self::readableVersion( $object, $from );
        $language = false;
        if ( isset( $input['language'] ) )
        {
            if ( !eZContentLanguage::fetchByLocale( $input['language'] ) )
                throw new expApiProblem( 422, 'There is no language ' . $input['language'] . '.', 'invalid' );
            $language = (string)$input['language'];
        }
        $db = eZDB::instance();
        $db->begin();
        $v = $object->createNewVersion( $from, true, $language );
        $db->commit();
        if ( !$v instanceof eZContentObjectVersion )
            throw new expApiProblem( 422, 'The draft could not be created.', 'refused' );
        return self::versionShape( $v, $call->user );
    }

    public static function discardDraft( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        $v = self::readableVersion( $object, $input['version'] );
        if ( !in_array( (int)$v->attribute( 'status' ), array( self::STATUSES['draft'], self::STATUSES['internal_draft'] ), true ) )
            throw new expApiProblem( 409, 'Only a draft can be discarded; version ' . (int)$input['version'] . ' is ' . self::versionShape( $v, $call->user )['status'] . '.', 'not_a_draft' );
        if ( !$v->canVersionRemove() )
            throw new expApiProblem( 403, 'You may not remove this draft.' );
        $shape = self::versionShape( $v, $call->user );
        $db = eZDB::instance();
        $db->begin();
        $v->removeThis();
        $db->commit();
        return $shape;
    }

    public static function schedule( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        if ( !$object->canEdit() )
            throw new expApiProblem( 403, 'You may not edit this object.' );
        $plan = expContentSchedule::forObject( $object );
        $newestDraft = null;
        foreach ( (array)$object->versions() as $v )
            if ( (int)$v->attribute( 'status' ) === self::STATUSES['draft'] && ( $newestDraft === null || $v->attribute( 'version' ) > $newestDraft->attribute( 'version' ) ) )
                $newestDraft = $v;
        $current = $object->currentVersion();
        $field = function ( $which, $version ) use ( $plan ) {
            $attribute = $plan[$which];
            $at = $attribute !== null && $version instanceof eZContentObjectVersion ? expContentSchedule::dateOf( $version, $attribute['identifier'] ) : 0;
            return array( 'available' => $attribute !== null, 'field' => $attribute !== null ? (string)$attribute['identifier'] : null,
                          'precision' => $attribute !== null ? (string)$attribute['precision'] : null,
                          'why' => isset( $plan['why'][$which] ) ? (string)$plan['why'][$which] : null,
                          'at' => $at > 0 ? gmdate( 'Y-m-d\TH:i:s\Z', $at ) : null );
        };
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'publish' => $field( 'publish', $newestDraft ), 'takeDown' => $field( 'takeDown', $current ) );
    }

    public static function inbox( array $input, expApiOperationCall $call )
    {
        $result = expCollaborationInbox::fetch( array( 'status' => isset( $input['status'] ) ? $input['status'] : 'all', 'role' => isset( $input['role'] ) ? $input['role'] : 'all',
                                                       'type' => isset( $input['type'] ) ? $input['type'] : 'all', 'offset' => isset( $input['offset'] ) ? (int)$input['offset'] : 0,
                                                       'limit' => isset( $input['limit'] ) ? (int)$input['limit'] : 20 ) );
        return array( 'items' => array_map( array( __CLASS__, 'inboxItem' ), $result['items'] ), 'total' => (int)$result['total'], 'offset' => (int)$result['offset'],
                      'limit' => (int)$result['limit'], 'waiting' => (int)$result['counts']['waiting'], 'waitingForMe' => (int)$result['counts']['waiting_for_me'],
                      'unreadItems' => (int)$result['counts']['unread_items'] );
    }

    /**
     * Decides a waiting approval as one of its approvers, as the approval page does.
     */
    protected static function decide( array $input, expApiOperationCall $call, $accept )
    {
        $row = self::row( $input['itemId'] );
        $item = eZCollaborationItem::fetch( (int)$input['itemId'] );
        if ( !$item instanceof eZCollaborationItem || $item->attribute( 'type_identifier' ) !== 'ezapprove' )
            throw new expApiProblem( 409, 'This item is not an approval.', 'not_an_approval' );
        if ( !expCollaborationInbox::isApprover( $item, (int)$call->user->attribute( 'contentobject_id' ) ) )
            throw new expApiProblem( 403, 'You are not an approver of this item.' );
        if ( (int)$item->attribute( 'data_int3' ) !== eZApproveCollaborationHandler::STATUS_WAITING )
            throw new expApiProblem( 409, 'This approval has been decided.', 'decided' );
        $db = eZDB::instance();
        $db->begin();
        $item->setAttribute( 'data_int3', $accept ? eZApproveCollaborationHandler::STATUS_ACCEPTED : eZApproveCollaborationHandler::STATUS_DENIED );
        $item->setAttribute( 'status', eZCollaborationItem::STATUS_INACTIVE );
        $item->setAttribute( 'modified', time() );
        $item->setIsActive( false );
        $comment = isset( $input['comment'] ) ? trim( (string)$input['comment'] ) : '';
        if ( $comment !== '' )
        {
            $message = eZCollaborationSimpleMessage::create( 'ezapprove_comment', $comment );
            $message->store();
            eZCollaborationItemMessageLink::addMessage( $item, $message, eZApproveCollaborationHandler::MESSAGE_TYPE_APPROVE );
        }
        $item->sync();
        $db->commit();
        return self::inboxItem( self::row( $input['itemId'] ) );
    }

    public static function approve( array $input, expApiOperationCall $call )
    {
        return self::decide( $input, $call, true );
    }

    public static function reject( array $input, expApiOperationCall $call )
    {
        return self::decide( $input, $call, false );
    }

    public static function comment( array $input, expApiOperationCall $call )
    {
        $row = self::row( $input['itemId'] );
        $item = eZCollaborationItem::fetch( (int)$input['itemId'] );
        $text = trim( (string)$input['text'] );
        if ( $text === '' )
            throw new expApiProblem( 422, 'The comment is empty.', 'invalid' );
        $db = eZDB::instance();
        $db->begin();
        $message = eZCollaborationSimpleMessage::create( $item->attribute( 'type_identifier' ) . '_comment', $text );
        $message->store();
        eZCollaborationItemMessageLink::addMessage( $item, $message, $item->attribute( 'type_identifier' ) === 'ezapprove' ? eZApproveCollaborationHandler::MESSAGE_TYPE_APPROVE : 1 );
        $item->setAttribute( 'modified', time() );
        $item->sync();
        $db->commit();
        return self::inboxItem( self::row( $input['itemId'] ) );
    }
}

?>
