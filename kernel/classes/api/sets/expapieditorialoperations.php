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
 *   POST /api/content/v1/editorial/objects/{objectId}/versions/{version}/schedule  editorialScheduleSet
 *   POST /api/content/v1/editorial/objects/{objectId}/versions/{version}/publish   editorialDraftsPublish
 *   GET  /api/content/v1/editorial/objects/{objectId}/editing                      editorialEditing
 *   GET  /api/content/v1/editorial/objects/{objectId}/lock                         editorialLockGet
 *   POST /api/content/v1/editorial/objects/{objectId}/lock                         editorialLockAcquire
 *   POST /api/content/v1/editorial/objects/{objectId}/lock/release                 editorialLockRelease
 *   POST /api/content/v1/editorial/objects/{objectId}/lock/force-release           editorialLockForceRelease
 *   GET  /api/content/v1/editorial/inbox                                           editorialInbox
 *   POST /api/content/v1/editorial/approvals/{itemId}/approve                      editorialApprovalApprove
 *   POST /api/content/v1/editorial/approvals/{itemId}/reject                       editorialApprovalReject
 *   POST /api/content/v1/editorial/approvals/{itemId}/comments                     editorialApprovalComment
 *   POST   /api/content/v1/editorial/content                                       editorialContentCreate
 *   POST   /api/content/v1/editorial/objects/{objectId}/translations/{language}    editorialTranslationAdd
 *   DELETE /api/content/v1/editorial/objects/{objectId}/translations/{language}    editorialTranslationRemove
 *   POST   /api/content/v1/editorial/objects/{objectId}/locations                  editorialLocationAdd
 *   POST   /api/content/v1/editorial/locations/{nodeId}/move                       editorialLocationMove
 *   POST   /api/content/v1/editorial/locations/{nodeId}/hide                       editorialLocationHide
 *   POST   /api/content/v1/editorial/locations/{nodeId}/reveal                     editorialLocationReveal
 *   DELETE /api/content/v1/editorial/locations/{nodeId}                            editorialLocationRemove
 *   GET    /api/content/v1/editorial/my-drafts                                     editorialMyDrafts
 *   POST   /api/content/v1/editorial/objects/{objectId}/versions/{version}/preview-token  editorialPreviewToken
 *   GET    /api/content/v1/editorial/capabilities                                  editorialCapabilities
 *   PATCH  /api/content/v1/editorial/objects/{objectId}/versions/{version}         editorialDraftsUpdate
 *
 * Versions carry an ETag (draftTag(): the version, its status, its last change and every field value it holds):
 * editorial.version, editorial.drafts.create and editorial.drafts.update answer it, and editorial.drafts.update and
 * editorial.drafts.publish take it as If-Match (412 precondition_failed when the draft changed since it was read).
 * editorial.drafts.publish also takes expectedVersion, the published version the draft was read against: 409
 * conflict when another one is published now (GraphQL publishDraft's expectedVersion).
 *
 * The changes of content (contentOperations()) run through the GraphQL API's own writer and wrapper
 * (expGraphQLWriter, expGraphQLMutations::run()) with the rules of the mutation each one mirrors, so they are audited,
 * expire the response cache and note the mutation event as the mutation does; a writer error answers the problem of
 * its status (FORBIDDEN 403, NOT_FOUND 404, BAD_USER_INPUT 400, CONFLICT 409).
 *
 * The rules are the kernel's: content/versionread and each version's canVersionRead(), content/diff, content/edit and
 * canVersionRemove() (a draft only), the inbox of the requester (expCollaborationInbox, approvers by role or group as
 * the handler says: inboxIsApprover), a decision only by an approver of a waiting approval. Signed-in users only;
 * an unknown object, version or item and one the requester may not see answer 404 alike. A user or password field is
 * never answered in a difference.
 *
 * The lock operations (content edit locks, expContentLock) are listed only with content.ini [EditLockSettings]
 * Enabled=true; breaking the lock of another user needs content/unlock.
 *
 * Events (expApiEditorialEvents): version.created, version.scheduled, approval.requested, approval.decided,
 * content.lock.acquired, content.lock.released, noted wherever it happens (the administration too) while the set is
 * served.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiEditorialOperations implements expApiOperationEventProvider
{
    /** Minutes a draft counts as being edited after its last change (editorial.editing) */
    const EDITING_MINUTES = 60;

    /** The version statuses by name */
    const STATUSES = array( 'draft' => 0, 'published' => 1, 'pending' => 2, 'archived' => 3, 'rejected' => 4, 'internal_draft' => 5 );

    /** Datatypes never answered in a difference */
    const SECRET_DATATYPES = array( 'ezuser', 'ezpassword' );

    /** What a change of content did (EditorialContentResult; the GraphQL enum MutationStatus) */
    const RESULT_STATUSES = array( 'PUBLISHED', 'DRAFT', 'PENDING', 'CANCELLED', 'DONE', 'TRASHED', 'DELETED' );

    /** The HTTP status and problem code of each error code of the GraphQL writer (problemOf()) */
    const GRAPHQL_PROBLEMS = array( 'FORBIDDEN' => array( 403, 'forbidden' ), 'NOT_FOUND' => array( 404, 'not_found' ),
                                    'BAD_USER_INPUT' => array( 400, 'bad_request' ), 'CONFLICT' => array( 409, 'conflict' ),
                                    'VALIDATION' => array( 422, 'invalid' ), 'RATE_LIMITED' => array( 429, 'rate_limited' ),
                                    'DISABLED' => array( 503, 'unavailable' ) );

    public function set()
    {
        return 'editorial';
    }

    public function description()
    {
        return 'Versions, drafts, differences, the schedule, the collaboration inbox and approvals; content, translations and locations changed as the GraphQL mutations change them.';
    }

    public function version()
    {
        return '6';
    }

    public function eventKinds()
    {
        return expApiEditorialEvents::kinds();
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
            'EditorialFormField' => array(
                'type' => 'object',
                'required' => array( 'id', 'classAttributeId', 'identifier', 'name', 'description', 'datatype', 'category', 'required', 'informationCollector',
                                     'canTranslate', 'groupedInput', 'hidden', 'dataText', 'dataInt', 'dataFloat', 'account', 'settings', 'state' ),
                'properties' => array( 'id' => $int, 'classAttributeId' => $int, 'identifier' => $string,
                                       'name' => array( 'type' => 'string', 'description' => 'The class attribute\'s name in the site\'s locale.' ),
                                       'description' => $string,
                                       'datatype' => $string,
                                       'category' => array( 'type' => 'string', 'description' => 'The class attribute\'s category (empty: the default one).' ),
                                       'required' => $bool, 'informationCollector' => $bool, 'canTranslate' => $bool,
                                       'groupedInput' => array( 'type' => 'boolean', 'description' => 'The datatype\'s edit template has several inputs (a fieldset with a legend).' ),
                                       'hidden' => array( 'type' => 'boolean', 'description' => 'graphql.ini hides the field: no value is answered, and a client leaves the form to the PHP design.' ),
                                       'dataText' => $nullable, 'dataInt' => array( 'type' => array( 'integer', 'null' ) ), 'dataFloat' => array( 'type' => array( 'number', 'null' ) ),
                                       'account' => array( 'type' => array( 'object', 'null' ), 'description' => 'ezuser: the login, the e-mail and whether the login is stored; never a password.',
                                                           'properties' => array( 'login' => $string, 'email' => $string, 'hasStoredLogin' => $bool ) ),
                                       'settings' => array( 'type' => 'object', 'description' => 'The class attribute\'s settings: dataInt1-4, dataFloat1-4, dataText1-5 (eztext: dataInt1 rows; ezimage: dataInt1 the largest file in MB).',
                                                            'properties' => array( 'dataInt1' => $int, 'dataInt2' => $int, 'dataInt3' => $int, 'dataInt4' => $int,
                                                                                   'dataFloat1' => array( 'type' => 'number' ), 'dataFloat2' => array( 'type' => 'number' ),
                                                                                   'dataFloat3' => array( 'type' => 'number' ), 'dataFloat4' => array( 'type' => 'number' ),
                                                                                   'dataText1' => $string, 'dataText2' => $string, 'dataText3' => $string, 'dataText4' => $string, 'dataText5' => $string ) ),
                                       'state' => array( 'type' => array( 'object', 'null' ), 'description' => 'What the datatype\'s edit template reads beyond the stored columns (expApiFormFieldState); null: the datatype answers none.' ) ),
            ),
            'EditorialForm' => array(
                'type' => 'object',
                'required' => array( 'objectId', 'version', 'language', 'languageName', 'initialLanguage', 'objectName', 'classIdentifier', 'className',
                                     'classDescription', 'categories', 'additionalTemplates', 'formToken', 'redirectAfter', 'fields', 'page' ),
                'properties' => array( 'objectId' => $int, 'version' => $int, 'language' => $string,
                                       'languageName' => array( 'type' => 'string', 'description' => 'The language\'s international name, as the form\'s language line shows it.' ),
                                       'initialLanguage' => $string, 'objectName' => $string, 'classIdentifier' => $string, 'className' => $string, 'classDescription' => $string,
                                       'categories' => array( 'type' => 'object', 'description' => 'content.ini [ClassAttributeSettings]: the default category and the name of each category.', 'required' => array( 'default', 'names' ),
                                                              'properties' => array( 'default' => $string,
                                                                                     'names' => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'required' => array( 'identifier', 'name' ),
                                                                                                                                            'properties' => array( 'identifier' => $string, 'name' => $string ) ) ) ) ),
                                       'additionalTemplates' => array( 'type' => 'array', 'items' => $string, 'description' => 'content.ini [EditSettings] AdditionalTemplates: the templates the form includes before its fields.' ),
                                       'formToken' => array( 'type' => array( 'string', 'null' ), 'description' => 'The session\'s form token (ezxform_token), null without the form token extension.' ),
                                       'redirectAfter' => array( 'type' => 'string', 'description' => 'The session\'s LastAccessesURI: where the kernel goes after publish or discard.' ),
                                       'fields' => array( 'type' => 'array', 'items' => $ref( 'EditorialFormField' ) ),
                                       'page' => $ref( 'EditorialFormPage' ) ),
            ),
            'EditorialFormPage' => array(
                'type' => 'object',
                'description' => 'What the edit page adds around the fields in the siteaccess\'s design: the AdditionalTemplates rendered for the draft, and the stylesheets and scripts they asked for (ezcss_require, ezscript_require), packed as ezjscore packs them.',
                'required' => array( 'locked', 'blocks', 'stylesheetFiles', 'scriptFiles', 'stylesheets', 'scripts' ),
                'properties' => array( 'locked' => array( 'type' => 'boolean', 'description' => 'Another user holds the edit lock (content.ini [EditLockSettings]): the page shows the lock instead of the form, so a client leaves it to the PHP design.' ),
                                       'blocks' => array( 'type' => 'array', 'items' => array( 'type' => 'object', 'required' => array( 'template', 'html' ),
                                                                                               'properties' => array( 'template' => $string, 'html' => array( 'type' => 'string', 'description' => 'The template\'s output for this draft, as the form includes it.' ) ) ) ),
                                       'stylesheetFiles' => array( 'type' => 'array', 'items' => $string, 'description' => 'The design stylesheets the blocks require, in order.' ),
                                       'scriptFiles' => array( 'type' => 'array', 'items' => $string, 'description' => 'The design scripts the blocks require, in order.' ),
                                       'stylesheets' => array( 'type' => 'array', 'items' => $string, 'description' => 'stylesheetFiles packed: the addresses to link.' ),
                                       'scripts' => array( 'type' => 'array', 'items' => $string, 'description' => 'scriptFiles packed: the addresses to load.' ) ),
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
            'EditorialScheduleResult' => array( 'type' => 'object', 'required' => array( 'objectId', 'version', 'publishAt', 'takeDownAt', 'deferred', 'status' ),
                                                'properties' => array( 'objectId' => $int, 'version' => $int,
                                                                       'publishAt' => array( 'type' => array( 'string', 'null' ), 'description' => 'The publish date the draft carries now (ISO 8601).' ),
                                                                       'takeDownAt' => array( 'type' => array( 'string', 'null' ), 'description' => 'The take-down date the draft carries now.' ),
                                                                       'deferred' => array( 'type' => 'boolean', 'description' => 'Publishing waits for the publish date.' ),
                                                                       'status' => array( 'type' => 'string', 'enum' => array( 'draft', 'published', 'pending', 'cancelled' ),
                                                                                          'description' => 'draft: not published (publish false); pending: waiting for the date or an approval.' ) ) ),
            'EditorialEditingItem' => array( 'type' => 'object', 'required' => array( 'version', 'language', 'creatorId', 'mine', 'modified' ),
                                             'properties' => array( 'version' => $int, 'language' => $string, 'creatorId' => $int, 'mine' => $bool,
                                                                    'modified' => array( 'type' => 'string', 'description' => 'ISO 8601: the last change of the draft.' ) ) ),
            'EditorialEditing' => array( 'type' => 'object', 'required' => array( 'objectId', 'minutes', 'items' ),
                                         'properties' => array( 'objectId' => $int,
                                                                'minutes' => array( 'type' => 'integer', 'description' => 'A draft changed within these minutes counts.' ),
                                                                'items' => array( 'type' => 'array', 'items' => $ref( 'EditorialEditingItem' ) ) ) ),
            'EditorialLock' => array( 'type' => 'object', 'required' => array( 'objectId', 'language', 'held', 'userId', 'userName', 'acquired', 'expires', 'mine' ),
                                      'properties' => array( 'objectId' => $int, 'language' => $string,
                                                             'held' => array( 'type' => 'boolean', 'description' => 'Somebody holds the object in the language now.' ),
                                                             'userId' => array( 'type' => array( 'integer', 'null' ), 'description' => 'The holder.' ),
                                                             'userName' => $nullable,
                                                             'acquired' => array( 'type' => array( 'string', 'null' ), 'description' => 'ISO 8601.' ),
                                                             'expires' => array( 'type' => array( 'string', 'null' ), 'description' => 'ISO 8601: the lock ends then unless it is extended.' ),
                                                             'mine' => $bool ) ),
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
            'EditorialField' => array(
                'type' => 'object', 'additionalProperties' => false, 'required' => array( 'identifier' ),
                'description' => 'A field to write (the GraphQL FieldInput without upload).',
                'properties' => array( 'identifier' => array( 'type' => 'string', 'minLength' => 1, 'description' => 'The attribute identifier.' ),
                                       'value' => array( 'type' => array( 'string', 'null' ), 'description' => 'The value in the string format of the datatype.' ),
                                       'format' => array( 'type' => 'string', 'enum' => array( expGraphQLFieldInput::FORMAT_RAW, expGraphQLFieldInput::FORMAT_TEXT, expGraphQLFieldInput::FORMAT_HTML ),
                                                          'default' => expGraphQLFieldInput::FORMAT_RAW,
                                                          'description' => 'Rich text only: TEXT or HTML.' ) ),
            ),
            'EditorialContentResult' => array(
                'type' => 'object', 'required' => array( 'status', 'contentId', 'nodeId', 'version' ),
                'description' => 'What a change did (the GraphQL ContentPayload without content).',
                'properties' => array( 'status' => array( 'type' => 'string', 'enum' => self::RESULT_STATUSES,
                                                          'description' => 'PENDING: a workflow holds it; CANCELLED: nothing changed.' ),
                                       'contentId' => array( 'type' => array( 'integer', 'null' ) ),
                                       'nodeId' => array( 'type' => array( 'integer', 'null' ), 'description' => 'The location changed or made.' ),
                                       'version' => array( 'type' => array( 'integer', 'null' ) ) ),
            ),
            'EditorialMyDraft' => array(
                'type' => 'object',
                'required' => array( 'objectId', 'version', 'status', 'creatorId', 'mine', 'created', 'modified', 'initialLanguage', 'languages',
                                     'language', 'name', 'classIdentifier' ),
                'properties' => array( 'objectId' => $int, 'version' => $int,
                                       'status' => array( 'type' => 'string', 'enum' => array_keys( self::STATUSES ) ),
                                       'creatorId' => $int, 'mine' => $bool,
                                       'created' => array( 'type' => 'string', 'description' => 'ISO 8601.' ), 'modified' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                       'initialLanguage' => $string, 'languages' => array( 'type' => 'array', 'items' => $string ),
                                       'language' => $string, 'name' => $string,
                                       'classIdentifier' => $string ),
            ),
            'EditorialMyDraftPage' => array( 'type' => 'object', 'required' => array( 'items', 'total', 'offset', 'limit' ),
                                             'properties' => array( 'items' => array( 'type' => 'array', 'items' => $ref( 'EditorialMyDraft' ) ), 'total' => $int, 'offset' => $int, 'limit' => $int ) ),
            'EditorialPreviewToken' => array(
                'type' => 'object', 'required' => array( 'token', 'expires', 'contentId', 'version', 'language' ),
                'properties' => array( 'token' => $string, 'expires' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                       'contentId' => $int, 'version' => $int, 'language' => $string ),
            ),
            'EditorialCapabilities' => array(
                'type' => 'object', 'required' => array( 'mutationsEnabled', 'draftEditing', 'editLocks', 'maxUploadSize', 'languages' ),
                'properties' => array( 'mutationsEnabled' => array( 'type' => 'boolean', 'description' => 'graphql.ini MutationsEnabled.' ),
                                       'draftEditing' => array( 'type' => 'boolean', 'description' => 'graphql.ini DraftEditing.' ),
                                       'editLocks' => array( 'type' => 'boolean', 'description' => 'content.ini [EditLockSettings] Enabled.' ),
                                       'maxUploadSize' => array( 'type' => 'integer', 'description' => 'Bytes (graphql.ini MaxUploadSize).' ),
                                       'languages' => array( 'type' => 'array', 'items' => $string, 'description' => 'SiteLanguageList, by priority.' ) ),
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
        return array_merge( array(
            array( 'id' => 'editorial.versions', 'http' => array( 'GET', '/objects/{objectId}/versions' ), 'summary' => 'The versions of an object the requester may read, newest first.',
                   'input' => $object( array( 'objectId' => $objectId,
                                              'status' => array( 'type' => 'string', 'enum' => array_merge( array( 'all' ), array_keys( self::STATUSES ) ), 'default' => 'all' ),
                                              'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 ),
                                              'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ), array( 'objectId' ) ),
                   'output' => $ref( 'EditorialVersionPage' ), 'policy' => array( 'content', 'versionread' ), 'handler' => array( __CLASS__, 'versions' ) ) + $internal,
            array( 'id' => 'editorial.version', 'http' => array( 'GET', '/objects/{objectId}/versions/{version}' ), 'summary' => 'One version of an object.',
                   'input' => $object( array( 'objectId' => $objectId, 'version' => $version ), array( 'objectId', 'version' ) ),
                   'output' => $ref( 'EditorialVersion' ), 'policy' => array( 'content', 'versionread' ), 'conditional' => true,
                   'handler' => array( __CLASS__, 'getVersion' ) ) + $internal,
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
                   'output' => $ref( 'EditorialVersion' ), 'policy' => array( 'content', 'edit' ), 'conditional' => true,
                   'handler' => array( __CLASS__, 'createDraft' ) ) + $internal,
            array( 'id' => 'editorial.drafts.update', 'kind' => 'mutation', 'http' => array( 'PATCH', '/objects/{objectId}/versions/{version}' ),
                   'summary' => 'Writes field values into a draft of the requester, the same version (no new one); the fields not given keep their value (GraphQL updateDraft).',
                   'description' => 'The fields take the encoding of editorial.content.create (EditorialField). The rules are content/edit: the author of the draft who may edit the object in the language. '
                                    . 'With If-Match (the ETag of editorial.version, editorial.drafts.create or an earlier update): 412 precondition_failed when the draft changed since; nothing is written. '
                                    . 'The answer carries the new ETag.',
                   'input' => $object( array( 'objectId' => $objectId, 'version' => $version,
                                              'fields' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 200, 'items' => $ref( 'EditorialField' ) ),
                                              'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$',
                                                                   'description' => 'A translation of the draft (default: the language the draft was made in).' ) ),
                                       array( 'objectId', 'version', 'fields' ) ),
                   'output' => $ref( 'EditorialVersion' ), 'policy' => array( 'content', 'edit' ), 'conditional' => true,
                   'problems' => array( 400 => array( 'bad_request' ), 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'not_a_draft' ),
                                        412 => array( 'precondition_failed' ), 422 => array( 'invalid' ) ),
                   'handler' => array( __CLASS__, 'updateDraft' ) ) + $internal,
            array( 'id' => 'editorial.drafts.discard', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}/versions/{version}/discard' ),
                   'summary' => 'Discards a draft the requester may remove.',
                   'input' => $object( array( 'objectId' => $objectId, 'version' => $version ), array( 'objectId', 'version' ) ),
                   'output' => $ref( 'EditorialVersion' ), 'policy' => array( 'content', 'edit' ), 'handler' => array( __CLASS__, 'discardDraft' ) ) + $internal,
            array( 'id' => 'editorial.drafts.form', 'http' => array( 'GET', '/objects/{objectId}/versions/{version}/form' ),
                   'summary' => 'What the edit form of a draft of the requester shows (content/edit/edit.tpl): the object, its class, the language, the fields with their datatype and stored value, and the session\'s form token. The form posts to content/edit.',
                   'input' => $object( array( 'objectId' => $objectId, 'version' => $version,
                                              'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$', 'description' => 'Default: the draft\'s initial language.' ) ),
                                       array( 'objectId', 'version' ) ),
                   'output' => $ref( 'EditorialForm' ), 'policy' => array( 'content', 'edit' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'not_a_draft' ), 422 => array( 'invalid' ) ),
                   'handler' => array( __CLASS__, 'draftForm' ) ) + $internal,
            array( 'id' => 'editorial.schedule', 'http' => array( 'GET', '/objects/{objectId}/schedule' ),
                   'summary' => 'When an object is to be published and taken down, and whether its class can be scheduled.',
                   'input' => $object( array( 'objectId' => $objectId ), array( 'objectId' ) ),
                   'output' => $ref( 'EditorialSchedule' ), 'policy' => array( 'content', 'edit' ), 'handler' => array( __CLASS__, 'schedule' ) ) + $internal,
            array( 'id' => 'editorial.schedule.set', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}/versions/{version}/schedule' ),
                   'summary' => 'Writes the publish and take-down dates into a draft of the requester, and publishes it to wait for the date when asked.',
                   'input' => $object( array( 'objectId' => $objectId, 'version' => $version,
                                              'publishAt' => array( 'type' => array( 'string', 'null' ), 'format' => 'date-time',
                                                                    'description' => 'ISO 8601; null or missing: now (a future date the draft carries is set to now).' ),
                                              'takeDownAt' => array( 'type' => array( 'string', 'null' ), 'format' => 'date-time',
                                                                     'description' => 'ISO 8601; missing: left as it is; null: cleared.' ),
                                              'publish' => array( 'type' => 'boolean', 'default' => false,
                                                                  'description' => 'Publish the draft through content/publish: it waits for a future publish date.' ) ),
                                       array( 'objectId', 'version' ) ),
                   'output' => $ref( 'EditorialScheduleResult' ), 'policy' => array( 'content', 'edit' ), 'events' => array( expApiEditorialEvents::VERSION_SCHEDULED ),
                   'handler' => array( __CLASS__, 'setSchedule' ) ) + $internal,
            array( 'id' => 'editorial.drafts.publish', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}/versions/{version}/publish' ),
                   'summary' => 'Publishes a draft of the requester through content/publish (its workflows, an approval or a wait-until-date event, apply).',
                   'description' => 'Optimistic concurrency: with expectedVersion, 409 conflict when another version than that one is published now; with If-Match '
                                    . '(the ETag of the draft), 412 precondition_failed when the draft changed since it was read. Nothing is published then.',
                   'input' => $object( array( 'objectId' => $objectId, 'version' => $version,
                                              'expectedVersion' => array( 'type' => 'integer', 'minimum' => 1,
                                                                          'description' => 'The version that was published when the draft was read (the content\'s currentVersion).' ) ),
                                       array( 'objectId', 'version' ) ),
                   'output' => $ref( 'EditorialScheduleResult' ), 'policy' => array( 'content', 'edit' ), 'conditional' => true,
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'conflict', 'not_a_draft' ),
                                        412 => array( 'precondition_failed' ) ),
                   'handler' => array( __CLASS__, 'publishDraft' ) ) + $internal,
            array( 'id' => 'editorial.editing', 'http' => array( 'GET', '/objects/{objectId}/editing' ),
                   'summary' => 'Who is editing an object: its drafts changed in the last hour, by version, language and author id.',
                   'input' => $object( array( 'objectId' => $objectId ), array( 'objectId' ) ),
                   'output' => $ref( 'EditorialEditing' ), 'policy' => array( 'content', 'versionread' ), 'handler' => array( __CLASS__, 'editing' ) ) + $internal,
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
                   'summary' => 'Adds a comment to a collaboration item the requester takes part in, while it is open or waiting (as the approval page).',
                   'input' => $object( array( 'itemId' => $itemId, 'text' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 2000 ) ), array( 'itemId', 'text' ) ),
                   'output' => $ref( 'EditorialInboxItem' ), 'policy' => 'user',
                   'problems' => array( 404 => array( 'not_found' ), 409 => array( 'closed', 'no_messages' ), 422 => array( 'invalid', 'too_long' ) ),
                   'handler' => array( __CLASS__, 'comment' ) ) + $internal,
        ), self::contentOperations(), expApiOperationCatalogue::buildingReference() || expContentLock::isEnabled() ? self::lockOperations() : array() );
    }

    /**
     * The operations that change content the way the GraphQL mutations do (createContent, translateContent,
     * addLocation, moveContent, hideContent, revealContent, deleteContent, createPreviewToken), through the same
     * writer and wrapper (expGraphQLWriter, expGraphQLMutations::run(): audit, cache expiry, event journal), the
     * removal of a translation, the drafts of the requester and what a client needs to know.
     *
     * @return array[]
     */
    public static function contentOperations()
    {
        $id = array( 'type' => 'integer', 'minimum' => 1 );
        $language = array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$' );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $object = function ( array $properties, array $required ) {
            return array( 'type' => 'object', 'additionalProperties' => false, 'required' => $required, 'properties' => $properties );
        };
        $fields = array( 'type' => 'array', 'maxItems' => 200, 'items' => $ref( 'EditorialField' ) );
        $result = $ref( 'EditorialContentResult' );
        $common = array( 'kind' => 'mutation', 'internal' => true );
        return array(
            array( 'id' => 'editorial.content.create', 'http' => array( 'POST', '/content' ),
                   'summary' => 'Creates content below a location (GraphQL createContent), a draft unless publish is true.',
                   'input' => $object( array( 'parentNodeId' => $id,
                                              'classIdentifier' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]{1,64}$' ),
                                              'fields' => $fields,
                                              'language' => $language,
                                              'remoteId' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 100 ),
                                              'publish' => array( 'type' => 'boolean', 'default' => false, 'description' => 'true: publish through content/publish.' ) ),
                                       array( 'parentNodeId', 'classIdentifier', 'fields' ) ),
                   'output' => $result, 'policy' => array( 'content', 'create' ), 'handler' => array( __CLASS__, 'createContent' ) ) + $common,
            array( 'id' => 'editorial.translation.add', 'http' => array( 'POST', '/objects/{objectId}/translations/{language}' ),
                   'summary' => 'Adds a translation copied from the main language, with these fields (GraphQL translateContent).',
                   'input' => $object( array( 'objectId' => $id, 'language' => $language, 'fields' => $fields,
                                              'publish' => array( 'type' => 'boolean', 'default' => true ) ),
                                       array( 'objectId', 'language' ) ),
                   'output' => $result, 'policy' => array( 'content', 'edit' ), 'handler' => array( __CLASS__, 'addTranslation' ) ) + $common,
            array( 'id' => 'editorial.translation.remove', 'http' => array( 'DELETE', '/objects/{objectId}/translations/{language}' ),
                   'summary' => 'Removes a translation (content/removetranslation); never the main or the last language.',
                   'input' => $object( array( 'objectId' => $id, 'language' => $language ), array( 'objectId', 'language' ) ),
                   'output' => $result, 'policy' => array( 'content', 'edit' ),
                   'problems' => array( 409 => array( 'main_language', 'last_language' ) ),
                   'handler' => array( __CLASS__, 'removeTranslation' ) ) + $common,
            array( 'id' => 'editorial.location.add', 'http' => array( 'POST', '/objects/{objectId}/locations' ),
                   'summary' => 'Places content at one more location (GraphQL addLocation).',
                   'input' => $object( array( 'objectId' => $id, 'parentNodeId' => $id ), array( 'objectId', 'parentNodeId' ) ),
                   'output' => $result, 'policy' => array( 'content', 'edit' ), 'handler' => array( __CLASS__, 'addLocation' ) ) + $common,
            array( 'id' => 'editorial.location.move', 'http' => array( 'POST', '/locations/{nodeId}/move' ),
                   'summary' => 'Moves a location below another (GraphQL moveContent).',
                   'input' => $object( array( 'nodeId' => $id, 'newParentNodeId' => $id ), array( 'nodeId', 'newParentNodeId' ) ),
                   'output' => $result, 'policy' => array( 'content', 'edit' ), 'handler' => array( __CLASS__, 'moveLocation' ) ) + $common,
            array( 'id' => 'editorial.location.hide', 'http' => array( 'POST', '/locations/{nodeId}/hide' ),
                   'summary' => 'Hides a location and what is below it (GraphQL hideContent).',
                   'input' => $object( array( 'nodeId' => $id ), array( 'nodeId' ) ),
                   'output' => $result, 'policy' => array( 'content', 'hide' ), 'handler' => array( __CLASS__, 'hideLocation' ) ) + $common,
            array( 'id' => 'editorial.location.reveal', 'http' => array( 'POST', '/locations/{nodeId}/reveal' ),
                   'summary' => 'Reveals a hidden location (GraphQL revealContent).',
                   'input' => $object( array( 'nodeId' => $id ), array( 'nodeId' ) ),
                   'output' => $result, 'policy' => array( 'content', 'hide' ), 'handler' => array( __CLASS__, 'revealLocation' ) ) + $common,
            array( 'id' => 'editorial.location.remove', 'http' => array( 'DELETE', '/locations/{nodeId}' ),
                   'summary' => 'Removes a location, to the trash by default (GraphQL deleteContent).',
                   'input' => $object( array( 'nodeId' => $id, 'moveToTrash' => array( 'type' => 'boolean', 'default' => true ) ),
                                       array( 'nodeId' ) ),
                   'output' => $result, 'policy' => array( 'content', 'remove' ), 'handler' => array( __CLASS__, 'removeLocation' ) ) + $common,
            array( 'id' => 'editorial.myDrafts', 'http' => array( 'GET', '/my-drafts' ),
                   'summary' => 'The drafts of the requester, newest first (content/draft).',
                   'input' => $object( array( 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 ),
                                              'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ), array() ),
                   'output' => $ref( 'EditorialMyDraftPage' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'myDrafts' ) ),
            array( 'id' => 'editorial.previewToken', 'http' => array( 'POST', '/objects/{objectId}/versions/{version}/preview-token' ),
                   'summary' => 'A short-lived token to read a version with preview(token:) (GraphQL createPreviewToken).',
                   'input' => $object( array( 'objectId' => $id, 'version' => $id, 'language' => $language,
                                              'ttl' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Seconds (at most MaxPreviewTokenTtl).' ) ),
                                       array( 'objectId', 'version' ) ),
                   'output' => $ref( 'EditorialPreviewToken' ), 'policy' => 'user',
                   'handler' => array( __CLASS__, 'previewToken' ) ) + $common,
            array( 'id' => 'editorial.capabilities', 'http' => array( 'GET', '/capabilities' ),
                   'summary' => 'What a client needs to know before it edits: settings, upload limit, languages.',
                   'output' => $ref( 'EditorialCapabilities' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'capabilities' ) ),
        );
    }

    /**
     * The operations of content edit locks (listed only with content.ini [EditLockSettings] Enabled=true).
     *
     * @return array
     */
    public static function lockOperations()
    {
        $object = function ( array $properties, array $required ) {
            return array( 'type' => 'object', 'additionalProperties' => false, 'required' => $required, 'properties' => $properties );
        };
        $input = $object( array( 'objectId' => array( 'type' => 'integer', 'minimum' => 1 ),
                                 'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$', 'description' => 'Default: the object\'s main language.' ) ),
                          array( 'objectId' ) );
        $output = array( '$ref' => '#/components/schemas/EditorialLock' );
        $common = array( 'input' => $input, 'output' => $output, 'internal' => true );
        return array(
            array( 'id' => 'editorial.lock.get', 'http' => array( 'GET', '/objects/{objectId}/lock' ),
                   'summary' => 'Who holds an object in a language for editing, since when and until when.',
                   'policy' => array( 'content', 'versionread' ), 'handler' => array( __CLASS__, 'lockGet' ) ) + $common,
            array( 'id' => 'editorial.lock.acquire', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}/lock' ),
                   'summary' => 'Takes the edit lock of an object in a language, or extends one\'s own; 409 locked while another user holds it.',
                   'policy' => array( 'content', 'edit' ), 'events' => array( expApiEditorialEvents::LOCK_ACQUIRED ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'locked' ), 422 => array( 'invalid' ) ),
                   'handler' => array( __CLASS__, 'lockAcquire' ) ) + $common,
            array( 'id' => 'editorial.lock.release', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}/lock/release' ),
                   'summary' => 'Gives back one\'s own edit lock of an object in a language.',
                   'policy' => array( 'content', 'edit' ), 'events' => array( expApiEditorialEvents::LOCK_RELEASED ),
                   'handler' => array( __CLASS__, 'lockRelease' ) ) + $common,
            array( 'id' => 'editorial.lock.forceRelease', 'kind' => 'mutation', 'http' => array( 'POST', '/objects/{objectId}/lock/force-release' ),
                   'summary' => 'Breaks the edit lock of another user (content/unlock); the break is audited and its holder told at the next store.',
                   'policy' => array( 'content', 'edit' ), 'events' => array( expApiEditorialEvents::LOCK_RELEASED ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ),
                   'handler' => array( __CLASS__, 'lockForceRelease' ) ) + $common,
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
        $v = self::readableVersion( $object, $input['version'] );
        $call->etag = self::draftTag( $v );
        return self::versionShape( $v, $call->user );
    }

    /**
     * The ETag of a version: its number, status and last change, and every field value it holds in every language
     * (two saves in one second differ). Strong; the same on every request while the version is unchanged.
     *
     * @param eZContentObjectVersion $v
     * @return string
     */
    public static function draftTag( eZContentObjectVersion $v )
    {
        $objectId = (int)$v->attribute( 'contentobject_id' );
        $version = (int)$v->attribute( 'version' );
        $rows = eZDB::instance()->arrayQuery( 'SELECT id, language_code, data_int, data_float, data_text, sort_key_int, sort_key_string'
                                              . ' FROM ezcontentobject_attribute WHERE contentobject_id = ' . $objectId . ' AND version = ' . $version
                                              . ' ORDER BY id, language_code' );
        $values = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $values[] = array_map( 'strval', array_values( (array)$row ) );
        return self::tagOf( $objectId, $version, (int)$v->attribute( 'status' ), (int)$v->attribute( 'modified' ), $values );
    }

    /**
     * @param int $objectId
     * @param int $version
     * @param int $status
     * @param int $modified
     * @param array[] $values the field rows, in a fixed order
     * @return string the ETag (pure)
     */
    public static function tagOf( $objectId, $version, $status, $modified, array $values )
    {
        return '"' . substr( sha1( json_encode( array( (int)$objectId, (int)$version, (int)$status, (int)$modified, $values ) ) ), 0, 32 ) . '"';
    }

    /**
     * Whether an If-Match header names the ETag (pure): strong comparison (RFC 9110 13.1.1); * names any; an empty
     * header asks nothing.
     *
     * @param string|null $header
     * @param string $etag
     * @return bool
     */
    public static function ifMatchHolds( $header, $etag )
    {
        $header = trim( (string)$header );
        if ( $header === '' || $header === '*' )
            return true;
        foreach ( explode( ',', $header ) as $one )
        {
            if ( trim( $one ) === (string)$etag )
                return true;
        }
        return false;
    }

    /**
     * 412 precondition_failed when the If-Match of the request names another state of the version.
     */
    protected static function requireMatch( expApiOperationCall $call, eZContentObjectVersion $v )
    {
        if ( !self::ifMatchHolds( $call->ifMatch, self::draftTag( $v ) ) )
            throw new expApiProblem( 412, 'The draft changed since it was read (If-Match): read it again and repeat the change.', 'precondition_failed' );
    }

    public static function updateDraft( array $input, expApiOperationCall $call )
    {
        list( $object, $v ) = self::ownDraft( $input, $call );
        self::requireMatch( $call, $v );
        $id = (int)$object->attribute( 'id' );
        $args = array( 'id' => $id, 'version' => (int)$v->attribute( 'version' ), 'fields' => (array)$input['fields'] );
        if ( isset( $input['language'] ) )
            $args['language'] = (string)$input['language'];
        self::mutate( 'updateDraft', $call, $args, array( 'type' => 'object', 'id' => $id ),
            function ( expGraphQLWriter $writer ) use ( $args ) { return $writer->saveDraft( $args ); } );
        eZContentObject::clearCache( array( $id ) );
        $fresh = eZContentObject::fetch( $id );
        $saved = $fresh instanceof eZContentObject ? $fresh->version( (int)$args['version'] ) : null;
        if ( !$saved instanceof eZContentObjectVersion )
            throw new expApiProblem( 404, 'The draft is gone.' );
        $call->etag = self::draftTag( $saved );
        return self::versionShape( $saved, $call->user );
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
        $call->etag = self::draftTag( $v );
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
        expApiEditorialEvents::approvalDecided( $item, $accept, (int)$call->user->attribute( 'contentobject_id' ) );
        // an item of "Approve user accounts": the workflow continues now, as after the approval page
        if ( class_exists( 'expUserApproval' ) )
            expUserApproval::decided( $item, $accept );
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
        // the rules of the approval page's comment (expCollaborationActions, shared with the set collaboration)
        $refusal = expCollaborationActions::messageRefusal( $item, $text, true );
        if ( $refusal === 'empty' )
            throw new expApiProblem( 422, 'The comment is empty.', 'invalid' );
        if ( $refusal === 'closed' )
            throw new expApiProblem( 409, 'This item is closed: comments can no longer be added.', 'closed' );
        if ( $refusal !== null )
            throw new expApiProblem( $refusal === 'too_long' ? 422 : 409, 'This comment cannot be added (' . $refusal . ').', $refusal );
        $db = eZDB::instance();
        $db->begin();
        expCollaborationActions::addMessage( $item, $text, (int)$call->user->attribute( 'contentobject_id' ) );
        $db->commit();
        return self::inboxItem( self::row( $input['itemId'] ) );
    }

    // ------------------------------------------------------------------ schedule, publish, editing

    /**
     * An ISO 8601 date-time as a timestamp (pure).
     *
     * @param string $value
     * @return int|null null when it cannot be read
     */
    public static function timestamp( $value )
    {
        if ( !is_string( $value ) || !preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})$/', $value ) )
            return null;
        $time = strtotime( $value );
        return $time === false ? null : (int)$time;
    }

    /**
     * The drafts that count as being edited (pure): drafts changed within $minutes, newest first.
     *
     * @param array[] $drafts version, language, creatorId, modified (timestamp)
     * @param int $userId the requester
     * @param int $now
     * @param int $minutes
     * @return array[]
     */
    public static function editingItems( array $drafts, $userId, $now, $minutes )
    {
        $items = array();
        foreach ( $drafts as $draft )
        {
            if ( (int)$draft['modified'] < (int)$now - 60 * (int)$minutes )
                continue;
            $items[] = array( 'version' => (int)$draft['version'], 'language' => (string)$draft['language'], 'creatorId' => (int)$draft['creatorId'],
                              'mine' => (int)$draft['creatorId'] === (int)$userId, 'modified' => self::iso( (int)$draft['modified'] ) );
        }
        usort( $items, function ( $a, $b ) { return strcmp( $b['modified'], $a['modified'] ) ?: $b['version'] - $a['version']; } );
        return $items;
    }

    /**
     * The edit form of a draft of the requester (editorial.drafts.form): what content/edit/edit.tpl and
     * content/edit_attribute.tpl read. Only the author of the draft who may edit the object in its language gets it
     * (ownDraft()); a field graphql.ini hides is answered without its value and marked hidden. Never a password.
     */
    public static function draftForm( array $input, expApiOperationCall $call )
    {
        list( $object, $v ) = self::ownDraft( $input, $call );
        $language = isset( $input['language'] ) ? (string)$input['language'] : (string)$v->initialLanguageCode();
        $languageObject = eZContentLanguage::fetchByLocale( $language );
        if ( !$languageObject )
            throw new expApiProblem( 422, 'There is no language ' . $language . '.', 'invalid' );
        $locale = eZLocale::instance( $language );
        $siteLocale = (string)eZINI::instance()->variable( 'RegionalSettings', 'Locale' );
        $class = $object->contentClass();
        $classIdentifier = (string)$object->attribute( 'class_identifier' );
        $fields = array();
        foreach ( (array)$object->fetchDataMap( (int)$v->attribute( 'version' ), $language ) as $identifier => $attribute )
            $fields[] = self::formField( $classIdentifier, (string)$identifier, $attribute, $siteLocale );
        $http = eZHTTPTool::instance();
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'version' => (int)$v->attribute( 'version' ), 'language' => $language,
                      'languageName' => $locale ? (string)$locale->attribute( 'intl_language_name' ) : (string)$languageObject->attribute( 'name' ),
                      'initialLanguage' => (string)$object->attribute( 'initial_language_code' ),
                      // a new draft has no name of its own until it is stored: the page shows the object's name
                      'objectName' => (string)$object->name( (int)$v->attribute( 'version' ), $language ) !== ''
                          ? (string)$object->name( (int)$v->attribute( 'version' ), $language ) : (string)$object->attribute( 'name' ),
                      'classIdentifier' => $classIdentifier,
                      'className' => $class ? (string)$class->name( $siteLocale ) : '',
                      'classDescription' => $class ? (string)$class->description( $siteLocale ) : '',
                      'categories' => self::formCategories(),
                      'additionalTemplates' => array_values( array_filter( array_map( 'strval', (array)eZINI::instance( 'content.ini' )->variable( 'EditSettings', 'AdditionalTemplates' ) ) ) ),
                      'formToken' => class_exists( 'ezxFormToken' ) ? (string)ezxFormToken::getToken() : null,
                      'redirectAfter' => $http->hasSessionVariable( 'LastAccessesURI' ) ? (string)$http->sessionVariable( 'LastAccessesURI' ) : '',
                      'fields' => $fields,
                      'page' => self::formPage( $object, $v, $language ) );
    }

    /**
     * content.ini [ClassAttributeSettings]: the names of the attribute categories and the default one (the form groups
     * the fields of every other category in a fieldset with the category's name).
     */
    public static function formCategories()
    {
        $ini = eZINI::instance( 'content.ini' );
        $names = array();
        foreach ( (array)$ini->variable( 'ClassAttributeSettings', 'CategoryList' ) as $key => $name )
            $names[] = array( 'identifier' => (string)$key, 'name' => (string)$name );
        return array( 'default' => (string)$ini->variable( 'ClassAttributeSettings', 'DefaultCategory' ), 'names' => $names );
    }

    /**
     * What the edit page adds around the fields (editorial.drafts.form, "page"): content.ini [EditSettings]
     * AdditionalTemplates rendered with the variables content/edit gives them (the object, the version, the
     * language, the edit lock's notice), and the design stylesheets and scripts they require, packed. Like opening
     * the page, it takes or extends the requester's edit lock when locks are on; when another user holds the lock,
     * the page shows the lock instead of the form, and "locked" says so.
     */
    public static function formPage( eZContentObject $object, eZContentObjectVersion $v, $language )
    {
        $tpl = eZTemplate::factory();
        $warning = false;
        $lock = false;
        if ( class_exists( 'expContentLock' ) && expContentLock::isEnabled() )
        {
            $userId = (int)eZUser::currentUserID();
            $result = expContentLock::acquire( (int)$object->attribute( 'id' ), $language, $userId );
            if ( $result['status'] === 'locked' )
                return array( 'locked' => true, 'blocks' => array(), 'stylesheetFiles' => array(), 'scriptFiles' => array(), 'stylesheets' => array(), 'scripts' => array() );
            $warning = $result['warning'] === 'broken' ? 'broken' : false;
            $lock = is_array( $result['lock'] ) ? expContentLock::describe( $result['lock'], $userId ) : false;
        }
        $templates = array_values( array_filter( array_map( 'strval', (array)eZINI::instance( 'content.ini' )->variable( 'EditSettings', 'AdditionalTemplates' ) ) ) );
        $variables = array( 'object' => $object, 'class' => $object->contentClass(), 'content_version' => $v,
                            'edit_version' => (int)$v->attribute( 'version' ), 'edit_language' => $language,
                            'from_language' => false, 'is_translating_content' => false, 'attribute_base' => 'ContentObjectAttribute',
                            'view_parameters' => array(), 'content_lock_warning' => $warning, 'content_lock' => $lock,
                            'persistent_variable' => array() );
        foreach ( $variables as $name => $value )
            $tpl->setVariable( $name, $value );
        $blocks = array();
        foreach ( $templates as $template )
            $blocks[] = array( 'template' => $template, 'html' => (string)$tpl->fetch( 'design:' . $template ) );
        $persistent = $tpl->variable( 'persistent_variable' );
        $files = function ( $key ) use ( $persistent )
        {
            return is_array( $persistent ) && isset( $persistent[$key] ) && is_array( $persistent[$key] )
                ? array_values( array_unique( array_map( 'strval', $persistent[$key] ) ) ) : array();
        };
        $stylesheetFiles = $files( 'css_files' );
        $scriptFiles = $files( 'js_files' );
        $packer = class_exists( 'ezjscPacker' );
        return array( 'locked' => false, 'blocks' => $blocks, 'stylesheetFiles' => $stylesheetFiles, 'scriptFiles' => $scriptFiles,
                      'stylesheets' => $packer && $stylesheetFiles ? array_values( array_filter( array_map( 'strval', (array)ezjscPacker::buildStylesheetFiles( $stylesheetFiles, 3 ) ) ) ) : array(),
                      'scripts' => $packer && $scriptFiles ? array_values( array_filter( array_map( 'strval', (array)ezjscPacker::buildJavascriptFiles( $scriptFiles, 2 ) ) ) ) : array() );
    }

    /**
     * One field of the edit form.
     */
    public static function formField( $classIdentifier, $identifier, eZContentObjectAttribute $attribute, $siteLocale )
    {
        $datatype = (string)$attribute->attribute( 'data_type_string' );
        $classAttribute = $attribute->contentClassAttribute();
        $hidden = !expApiOperationCall::fieldShown( $classIdentifier, $identifier, $datatype, true );
        $display = $attribute->attribute( 'display_info' );
        $account = null;
        if ( $datatype === 'ezuser' && !$hidden )
        {
            $user = $attribute->content();
            $account = $user instanceof eZUser
                ? array( 'login' => (string)$user->attribute( 'login' ), 'email' => (string)$user->attribute( 'email' ), 'hasStoredLogin' => (bool)$user->attribute( 'has_stored_login' ) )
                : array( 'login' => '', 'email' => '', 'hasStoredLogin' => false );
        }
        $secret = in_array( $datatype, self::SECRET_DATATYPES, true );
        return array( 'id' => (int)$attribute->attribute( 'id' ), 'classAttributeId' => (int)$attribute->attribute( 'contentclassattribute_id' ),
                      'identifier' => $identifier,
                      'name' => $classAttribute ? (string)$classAttribute->name( $siteLocale ) : $identifier,
                      'description' => $classAttribute ? (string)$classAttribute->description( $siteLocale ) : '',
                      'datatype' => $datatype,
                      'category' => $classAttribute ? (string)$classAttribute->attribute( 'category' ) : '',
                      'required' => (bool)$attribute->attribute( 'is_required' ),
                      'informationCollector' => (bool)$attribute->attribute( 'is_information_collector' ),
                      'canTranslate' => (bool)$attribute->attribute( 'can_translate' ),
                      'groupedInput' => !empty( $display['edit']['grouped_input'] ),
                      'hidden' => $hidden,
                      'dataText' => $hidden || $secret ? null : (string)$attribute->attribute( 'data_text' ),
                      'dataInt' => $hidden || $secret || $attribute->attribute( 'data_int' ) === null ? null : (int)$attribute->attribute( 'data_int' ),
                      'dataFloat' => $hidden || $secret || $attribute->attribute( 'data_float' ) === null ? null : (float)$attribute->attribute( 'data_float' ),
                      'account' => $account,
                      'settings' => self::classSettings( $classAttribute ),
                      'state' => $hidden ? null : self::fieldState( $attribute ) );
    }

    /**
     * The class attribute's settings columns, as the edit templates read them (contentclass_attribute.data_int1 ...).
     */
    public static function classSettings( $classAttribute )
    {
        $settings = array();
        foreach ( array( 1, 2, 3, 4 ) as $n )
        {
            $settings['dataInt' . $n] = $classAttribute ? (int)$classAttribute->attribute( 'data_int' . $n ) : 0;
            $settings['dataFloat' . $n] = $classAttribute ? (float)$classAttribute->attribute( 'data_float' . $n ) : 0.0;
        }
        foreach ( array( 1, 2, 3, 4, 5 ) as $n )
            $settings['dataText' . $n] = $classAttribute ? (string)$classAttribute->attribute( 'data_text' . $n ) : '';
        return $settings;
    }

    /**
     * The state a datatype answers for its edit form (expApiFormFieldState), or null.
     */
    public static function fieldState( eZContentObjectAttribute $attribute )
    {
        $datatype = $attribute->dataType();
        if ( !$datatype instanceof expApiFormFieldState )
            return null;
        $state = $datatype->apiFormFieldState( $attribute );
        return is_array( $state ) ? $state : null;
    }

    /**
     * A draft of the requester that they may edit in its language.
     *
     * @return array( eZContentObject, eZContentObjectVersion )
     */
    protected static function ownDraft( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        $v = self::readableVersion( $object, $input['version'] );
        if ( !in_array( (int)$v->attribute( 'status' ), array( self::STATUSES['draft'], self::STATUSES['internal_draft'] ), true ) )
            throw new expApiProblem( 409, 'Version ' . (int)$input['version'] . ' is ' . self::versionShape( $v, $call->user )['status'] . ', not a draft.', 'not_a_draft' );
        if ( (int)$v->attribute( 'creator_id' ) !== (int)$call->user->attribute( 'contentobject_id' )
             || !$object->canEdit( false, false, false, (string)$v->initialLanguageCode() ) )
            throw new expApiProblem( 403, 'Only the author of the draft who may edit the object schedules or publishes it.' );
        return array( $object, $v );
    }

    /**
     * Publishes a version through content/publish (its workflows apply).
     *
     * @return string published, pending or cancelled
     */
    protected static function publishVersion( eZContentObject $object, $versionNumber )
    {
        // the REST side has no module repositories yet: the operation (and its triggers) needs them
        if ( !eZModule::globalPathList() )
            eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => (int)$object->attribute( 'id' ), 'version' => (int)$versionNumber ) );
        eZContentObject::clearCache( array( (int)$object->attribute( 'id' ) ) );
        if ( $result === null )
            throw new expApiProblem( 500, 'The operation content/publish could not run.' );
        if ( is_array( $result ) && isset( $result['status'] ) )
        {
            switch ( (int)$result['status'] )
            {
                case eZModuleOperationInfo::STATUS_CANCELLED:
                    return 'cancelled';
                case eZModuleOperationInfo::STATUS_HALTED:
                case eZModuleOperationInfo::STATUS_REPEAT:
                case eZModuleOperationInfo::STATUS_QUEUED:
                    return 'pending';
            }
        }
        return 'published';
    }

    /**
     * @return array EditorialScheduleResult of a version after the dates were written
     */
    protected static function scheduleResult( eZContentObject $object, $versionNumber, array $plan, $deferred, $status )
    {
        $version = $object->version( (int)$versionNumber );
        $at = function ( $which ) use ( $plan, $version ) {
            if ( $plan[$which] === null || !$version instanceof eZContentObjectVersion )
                return null;
            $time = expContentSchedule::dateOf( $version, $plan[$which]['identifier'] );
            return $time > 0 ? gmdate( 'Y-m-d\TH:i:s\Z', $time ) : null;
        };
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'version' => (int)$versionNumber, 'publishAt' => $at( 'publish' ),
                      'takeDownAt' => $at( 'takeDown' ), 'deferred' => (bool)$deferred, 'status' => (string)$status );
    }

    public static function setSchedule( array $input, expApiOperationCall $call )
    {
        list( $object, $v ) = self::ownDraft( $input, $call );
        $at = null;
        if ( isset( $input['publishAt'] ) )
        {
            $at = self::timestamp( $input['publishAt'] );
            if ( $at === null )
                throw new expApiProblem( 422, 'publishAt is no ISO 8601 date-time.', 'invalid' );
        }
        $until = null;
        if ( array_key_exists( 'takeDownAt', $input ) )
        {
            $until = $input['takeDownAt'] === null ? 0 : self::timestamp( $input['takeDownAt'] );
            if ( $until === null )
                throw new expApiProblem( 422, 'takeDownAt is no ISO 8601 date-time.', 'invalid' );
        }
        $plan = expContentSchedule::forObject( $object );
        $current = $plan['publish'] !== null ? expContentSchedule::dateOf( $v, $plan['publish']['identifier'] ) : 0;
        $writes = expContentSchedule::plan( $plan['publish'], $plan['takeDown'], $at, $until, time(), $current );
        if ( $writes['error'] !== null )
        {
            $why = $writes['error'] === 'no_publish_date' ? ( $plan['why']['publish'] ?? '' ) : ( $writes['error'] === 'no_take_down_date' ? ( $plan['why']['takeDown'] ?? '' ) : '' );
            throw new expApiProblem( 409, 'The draft cannot be scheduled so: ' . $writes['error'] . ( $why !== '' ? ' (' . $why . ')' : '' ) . '.', $writes['error'] );
        }
        expContentSchedule::setDates( $v, $writes['writes'] );
        $status = !empty( $input['publish'] ) ? self::publishVersion( $object, (int)$v->attribute( 'version' ) ) : 'draft';
        $result = self::scheduleResult( $object, (int)$v->attribute( 'version' ), $plan, $writes['deferred'], $status );
        expApiEditorialEvents::versionScheduled( (int)$object->attribute( 'id' ), (int)$v->attribute( 'version' ), (string)$result['publishAt'], (string)$result['takeDownAt'],
                                                 $writes['deferred'], $status );
        return $result;
    }

    public static function publishDraft( array $input, expApiOperationCall $call )
    {
        list( $object, $v ) = self::ownDraft( $input, $call );
        self::requireMatch( $call, $v );
        if ( isset( $input['expectedVersion'] ) )
        {
            // read from the database, not the cache of this request: another editor may have published a moment ago
            eZContentObject::clearCache( array( (int)$object->attribute( 'id' ) ) );
            $fresh = eZContentObject::fetch( (int)$object->attribute( 'id' ) );
            $current = $fresh instanceof eZContentObject ? (int)$fresh->attribute( 'current_version' ) : 0;
            $refusal = self::publishConflict( $current, (int)$input['expectedVersion'] );
            if ( $refusal !== null )
                throw new expApiProblem( 409, $refusal, 'conflict', array( 'currentVersion' => $current ) );
        }
        $plan = expContentSchedule::forObject( $object );
        $publishAt = $plan['publish'] !== null ? expContentSchedule::dateOf( $v, $plan['publish']['identifier'] ) : 0;
        $status = self::publishVersion( $object, (int)$v->attribute( 'version' ) );
        return self::scheduleResult( $object, (int)$v->attribute( 'version' ), $plan, $publishAt > time(), $status );
    }

    /**
     * Why a draft may not be published over the version published now (pure).
     *
     * @param int $current the version published now
     * @param int $expected the version the caller saw published
     * @return string|null the detail of the 409 conflict, or null
     */
    public static function publishConflict( $current, $expected )
    {
        if ( (int)$current === (int)$expected )
            return null;
        return 'Version ' . (int)$current . ' is published now, not ' . (int)$expected . ': someone published after the draft was read. Nothing was published.';
    }

    public static function editing( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        $drafts = array();
        foreach ( (array)$object->versions() as $v )
        {
            if ( !in_array( (int)$v->attribute( 'status' ), array( self::STATUSES['draft'], self::STATUSES['internal_draft'] ), true ) )
                continue;
            $drafts[] = array( 'version' => (int)$v->attribute( 'version' ), 'language' => (string)$v->initialLanguageCode(),
                               'creatorId' => (int)$v->attribute( 'creator_id' ), 'modified' => (int)$v->attribute( 'modified' ) );
        }
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'minutes' => self::EDITING_MINUTES,
                      'items' => self::editingItems( $drafts, (int)$call->user->attribute( 'contentobject_id' ), time(), self::EDITING_MINUTES ) );
    }

    // ------------------------------------------------------------------ content edit locks

    /**
     * @return array( eZContentObject, string ) the object the requester may read and the language asked for
     */
    protected static function lockTarget( array $input )
    {
        $object = self::object( $input['objectId'] );
        if ( isset( $input['language'] ) )
        {
            if ( !eZContentLanguage::fetchByLocale( $input['language'] ) )
                throw new expApiProblem( 422, 'There is no language ' . $input['language'] . '.', 'invalid' );
            return array( $object, (string)$input['language'] );
        }
        return array( $object, (string)$object->attribute( 'initial_language_code' ) );
    }

    /**
     * @param array|null $row
     * @return array EditorialLock
     */
    public static function lockShape( $objectId, $language, $row, $userId )
    {
        if ( !is_array( $row ) )
            return array( 'objectId' => (int)$objectId, 'language' => (string)$language, 'held' => false, 'userId' => null, 'userName' => null,
                          'acquired' => null, 'expires' => null, 'mine' => false );
        $lock = expContentLock::describe( $row, $userId );
        return array( 'objectId' => (int)$objectId, 'language' => (string)$language, 'held' => true, 'userId' => $lock['userId'], 'userName' => $lock['userName'],
                      'acquired' => self::iso( $lock['acquired'] ), 'expires' => self::iso( $lock['expires'] ), 'mine' => $lock['mine'] );
    }

    public static function lockGet( array $input, expApiOperationCall $call )
    {
        list( $object, $language ) = self::lockTarget( $input );
        $id = (int)$object->attribute( 'id' );
        return self::lockShape( $id, $language, expContentLock::holderOf( $id, $language ), (int)$call->user->attribute( 'contentobject_id' ) );
    }

    public static function lockAcquire( array $input, expApiOperationCall $call )
    {
        list( $object, $language ) = self::lockTarget( $input );
        if ( !$object->canEdit( false, false, false, $language ) )
            throw new expApiProblem( 403, 'You may not edit this object in ' . $language . '.' );
        $id = (int)$object->attribute( 'id' );
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        $result = expContentLock::acquire( $id, $language, $userId );
        if ( $result['status'] === 'locked' )
        {
            $holder = self::lockShape( $id, $language, $result['lock'], $userId );
            throw new expApiProblem( 409, 'Object ' . $id . ' in ' . $language . ' is locked by user ' . $holder['userId'] . ' until ' . $holder['expires'] . '.',
                                     'locked', array( 'lock' => $holder ) );
        }
        return self::lockShape( $id, $language, $result['lock'], $userId );
    }

    public static function lockRelease( array $input, expApiOperationCall $call )
    {
        list( $object, $language ) = self::lockTarget( $input );
        $id = (int)$object->attribute( 'id' );
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        expContentLock::release( $id, $language, $userId );
        return self::lockShape( $id, $language, expContentLock::holderOf( $id, $language ), $userId );
    }

    public static function lockForceRelease( array $input, expApiOperationCall $call )
    {
        list( $object, $language ) = self::lockTarget( $input );
        if ( !expContentLock::canUnlock( $call->user ) )
            throw new expApiProblem( 403, 'Breaking the lock of another user needs the policy content/unlock.' );
        $id = (int)$object->attribute( 'id' );
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        expContentLock::forceRelease( $id, $language, $userId );
        return self::lockShape( $id, $language, expContentLock::holderOf( $id, $language ), $userId );
    }

    // ------------------------------------------------------------------ content changes (the GraphQL writer)

    /**
     * An error of the GraphQL writer as the problem of an operation (pure): FORBIDDEN 403, NOT_FOUND 404,
     * BAD_USER_INPUT 400, CONFLICT 409 ...; over GraphQL it keeps its code (the code the mutation answers).
     *
     * @param expGraphQLError $error
     * @return expApiProblem
     */
    public static function problemOf( expGraphQLError $error )
    {
        $code = (string)$error->errorCode();
        list( $status, $problemCode ) = isset( self::GRAPHQL_PROBLEMS[$code] ) ? self::GRAPHQL_PROBLEMS[$code] : array( 500, 'internal' );
        return new expApiProblem( $status, $error->getMessage(), $problemCode, array(), $code );
    }

    /**
     * The answer of the writer as EditorialContentResult (pure): the status and the ids, without the content object.
     *
     * @param array $answer status, contentId, nodeId, version, content
     * @return array
     */
    public static function mutationResult( array $answer )
    {
        $int = function ( $key ) use ( $answer ) { return isset( $answer[$key] ) && $answer[$key] !== null ? (int)$answer[$key] : null; };
        return array( 'status' => isset( $answer['status'] ) ? (string)$answer['status'] : expGraphQLWriter::DONE,
                      'contentId' => $int( 'contentId' ), 'nodeId' => $int( 'nodeId' ), 'version' => $int( 'version' ) );
    }

    /**
     * Why a translation may not be removed, apart from the rights (pure).
     *
     * @param string $language the translation to remove
     * @param string[] $languages the translations of the object
     * @param string $mainLanguage the object's main language
     * @return string|null not_found (no such translation), last_language, main_language, or null
     */
    public static function translationRemovalRefusal( $language, array $languages, $mainLanguage )
    {
        if ( !in_array( (string)$language, $languages, true ) )
            return 'not_found';
        if ( count( $languages ) <= 1 )
            return 'last_language';
        if ( (string)$language === (string)$mainLanguage )
            return 'main_language';
        return null;
    }

    /**
     * A page of the drafts of the requester (pure): newest change first.
     *
     * @param array[] $items EditorialMyDraft
     * @param int $offset
     * @param int $limit
     * @return array EditorialMyDraftPage
     */
    public static function draftPage( array $items, $offset, $limit )
    {
        usort( $items, function ( $a, $b ) {
            return strcmp( $b['modified'], $a['modified'] ) ?: ( $b['objectId'] - $a['objectId'] ?: $b['version'] - $a['version'] );
        } );
        return array( 'items' => array_slice( $items, (int)$offset, (int)$limit ), 'total' => count( $items ), 'offset' => (int)$offset, 'limit' => (int)$limit );
    }

    /**
     * The GraphQL context the change runs in: the one of the GraphQL request, or one made for the user of a REST call
     * (signed in by an API key or a token, never by a session cookie).
     *
     * @param expApiOperationCall $call
     * @return expGraphQLContext
     */
    protected static function graphQLContext( expApiOperationCall $call )
    {
        if ( $call->context instanceof expGraphQLContext )
            return $call->context;
        if ( $call->transport === expApiOperationCall::TRANSPORT_CONSOLE )
            $mode = expGraphQLContext::AUTH_CONSOLE;
        else
            $mode = $call->key !== null ? expGraphQLContext::AUTH_API_KEY : expGraphQLContext::AUTH_TOKEN;
        $ctx = new expGraphQLContext( $call->user, $mode, new expGraphQLRepository( expGraphQLClassCatalogue::cached() ), $call->baseUrl );
        if ( $call->key !== null )
        {
            $ctx->apiKeyId = (int)$call->key->attribute( 'id' );
            $ctx->apiKeyScopes = $call->key->scopeList();
            $ctx->apiKeySiteAccesses = $call->key->siteAccessList();
            $ctx->apiKeyPublic = $call->key->isPublic();
        }
        $ctx->httpMethod = isset( $call->operation['method'] ) ? (string)$call->operation['method'] : 'POST';
        return $ctx;
    }

    /**
     * Runs a change as the GraphQL mutation of the name does (expGraphQLMutations::run(): the audit around it, the
     * response cache expired and the event journal after it); a writer error becomes the problem of its status.
     *
     * @param string $name the mutation (createContent ...)
     * @param expApiOperationCall $call
     * @param array $args the mutation's arguments
     * @param array $object what it changes, for the audit (type, id)
     * @param callable $change function( expGraphQLWriter, expGraphQLContext ): array
     * @param bool $changes it changes content
     * @return array the answer of the change
     */
    protected static function mutate( $name, expApiOperationCall $call, array $args, array $object, callable $change, $changes = true )
    {
        // the REST side has no module repositories yet: the kernel's operations (and their triggers) need them
        if ( !eZModule::globalPathList() )
            eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        $ctx = self::graphQLContext( $call );
        try
        {
            return expGraphQLMutations::run( $name, $ctx, $args, $object,
                function ( expGraphQLWriter $writer ) use ( $change, $ctx ) { return $change( $writer, $ctx ); }, $changes );
        }
        catch ( expGraphQLError $e )
        {
            throw self::problemOf( $e );
        }
    }

    public static function createContent( array $input, expApiOperationCall $call )
    {
        $args = array( 'parentId' => (int)$input['parentNodeId'], 'classIdentifier' => (string)$input['classIdentifier'], 'fields' => (array)$input['fields'],
                       'language' => isset( $input['language'] ) ? (string)$input['language'] : null,
                       'remoteId' => isset( $input['remoteId'] ) ? (string)$input['remoteId'] : null,
                       'publish' => !empty( $input['publish'] ) );
        return self::mutationResult( self::mutate( 'createContent', $call, $args, array( 'type' => 'node', 'id' => $args['parentId'] ),
            function ( expGraphQLWriter $writer ) use ( $args ) { return $writer->create( $args ); } ) );
    }

    public static function addTranslation( array $input, expApiOperationCall $call )
    {
        $args = array( 'id' => (int)$input['objectId'], 'language' => (string)$input['language'],
                       'fields' => isset( $input['fields'] ) ? (array)$input['fields'] : array(),
                       'publish' => !isset( $input['publish'] ) || $input['publish'] );
        return self::mutationResult( self::mutate( 'translateContent', $call, $args, array( 'type' => 'object', 'id' => $args['id'] ),
            function ( expGraphQLWriter $writer ) use ( $args ) { return $writer->update( $args, true ); } ) );
    }

    /**
     * Removes a translation as the translations page of the administration does (content/translation,
     * RemoveTranslation): canEdit() and canRemoveTranslation() (content/edit in that language, never the main
     * language), then the operation content/removetranslation (its triggers run), in the audit and the event journal
     * of the mutations as removeTranslation. A class the GraphQL schema does not show is never changed, as the writer.
     */
    public static function removeTranslation( array $input, expApiOperationCall $call )
    {
        $object = self::object( $input['objectId'] );
        $id = (int)$object->attribute( 'id' );
        $locale = (string)$input['language'];
        $language = eZContentLanguage::fetchByLocale( $locale );
        if ( !$language instanceof eZContentLanguage )
            throw new expApiProblem( 422, 'There is no language ' . $locale . '.', 'invalid' );
        $languages = array();
        foreach ( (array)$object->allLanguages() as $objectLanguage )
        {
            if ( $objectLanguage instanceof eZContentLanguage )
                $languages[] = (string)$objectLanguage->attribute( 'locale' );
        }
        $refusal = self::translationRemovalRefusal( $locale, $languages, (string)$object->attribute( 'initial_language_code' ) );
        if ( $refusal === 'not_found' )
            throw new expApiProblem( 404, 'Object ' . $id . ' has no translation in ' . $locale . '.' );
        if ( $refusal === 'last_language' )
            throw new expApiProblem( 409, 'The last translation of an object is never removed: remove the object.', 'last_language' );
        if ( $refusal === 'main_language' )
            throw new expApiProblem( 409, $locale . ' is the main language of object ' . $id . ': make another language the main one first.', 'main_language' );
        $languageId = (int)$language->attribute( 'id' );
        $nodeId = (int)$object->attribute( 'main_node_id' );
        return self::mutationResult( self::mutate( 'removeTranslation', $call, array( 'id' => $id, 'language' => $locale ), array( 'type' => 'object', 'id' => $id ),
            function ( expGraphQLWriter $writer, expGraphQLContext $ctx ) use ( $object, $id, $languageId, $nodeId ) {
                if ( !$ctx->repository->catalogue()->classByIdentifier( (string)$object->attribute( 'class_identifier' ) ) )
                    throw expGraphQLWriter::notFound();
                if ( !$object->canEdit() || !$object->canRemoveTranslation( $languageId ) )
                    throw expGraphQLWriter::forbidden();
                $status = expGraphQLWriter::DONE;
                if ( eZOperationHandler::operationIsAvailable( 'content_removetranslation' ) )
                {
                    $result = eZOperationHandler::execute( 'content', 'removetranslation', array( 'object_id' => $id, 'language_id_list' => array( $languageId ),
                                                                                                  'node_id' => $nodeId ) );
                    $status = expGraphQLWriter::workflowStatus( $result, expGraphQLWriter::DONE );
                }
                else
                    eZContentOperationCollection::removeTranslation( $id, array( $languageId ) );
                eZContentObject::clearCache( array( $id ) );
                $fresh = eZContentObject::fetch( $id );
                if ( $status === expGraphQLWriter::DONE && $fresh instanceof eZContentObject && ( (int)$fresh->attribute( 'language_mask' ) & $languageId ) )
                    throw new expGraphQLError( expGraphQLMessage::tr( 'Internal server error' ), expGraphQLError::INTERNAL );
                return array( 'status' => $status, 'contentId' => $id, 'nodeId' => $nodeId > 0 ? $nodeId : null, 'version' => null );
            } ) );
    }

    public static function addLocation( array $input, expApiOperationCall $call )
    {
        $id = (int)$input['objectId'];
        $parentId = (int)$input['parentNodeId'];
        return self::mutationResult( self::mutate( 'addLocation', $call, array( 'id' => $id, 'parentId' => $parentId ), array( 'type' => 'object', 'id' => $id ),
            function ( expGraphQLWriter $writer ) use ( $id, $parentId ) { return $writer->addLocation( $id, $parentId ); } ) );
    }

    public static function moveLocation( array $input, expApiOperationCall $call )
    {
        $nodeId = (int)$input['nodeId'];
        $parentId = (int)$input['newParentNodeId'];
        return self::mutationResult( self::mutate( 'moveContent', $call, array( 'nodeId' => $nodeId, 'newParentId' => $parentId ), array( 'type' => 'node', 'id' => $nodeId ),
            function ( expGraphQLWriter $writer ) use ( $nodeId, $parentId ) { return $writer->move( $nodeId, $parentId ); } ) );
    }

    public static function hideLocation( array $input, expApiOperationCall $call )
    {
        $nodeId = (int)$input['nodeId'];
        return self::mutationResult( self::mutate( 'hideContent', $call, array( 'nodeId' => $nodeId ), array( 'type' => 'node', 'id' => $nodeId ),
            function ( expGraphQLWriter $writer ) use ( $nodeId ) { return $writer->visibility( $nodeId, true ); } ) );
    }

    public static function revealLocation( array $input, expApiOperationCall $call )
    {
        $nodeId = (int)$input['nodeId'];
        return self::mutationResult( self::mutate( 'revealContent', $call, array( 'nodeId' => $nodeId ), array( 'type' => 'node', 'id' => $nodeId ),
            function ( expGraphQLWriter $writer ) use ( $nodeId ) { return $writer->visibility( $nodeId, false ); } ) );
    }

    public static function removeLocation( array $input, expApiOperationCall $call )
    {
        $args = array( 'nodeId' => (int)$input['nodeId'], 'trash' => !isset( $input['moveToTrash'] ) || $input['moveToTrash'] );
        return self::mutationResult( self::mutate( 'deleteContent', $call, $args, array( 'type' => 'node', 'id' => $args['nodeId'] ),
            function ( expGraphQLWriter $writer ) use ( $args ) { return $writer->remove( $args ); } ) );
    }

    /**
     * The drafts of the requester, read as the page My drafts reads them (eZContentObjectVersion::fetchForUser():
     * creator the requester, status draft), of objects the requester may read.
     */
    public static function myDrafts( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( (array)eZContentObjectVersion::fetchForUser( (int)$call->user->attribute( 'contentobject_id' ) ) as $v )
        {
            $object = $v->contentObject();
            if ( !$object instanceof eZContentObject || !$object->canRead() )
                continue;
            $language = (string)$v->initialLanguageCode();
            $name = (string)$v->versionName( $language );
            $items[] = self::versionShape( $v, $call->user ) + array( 'language' => $language, 'name' => $name !== '' ? $name : (string)$object->attribute( 'name' ),
                                                                     'classIdentifier' => (string)$object->attribute( 'class_identifier' ) );
        }
        return self::draftPage( $items, isset( $input['offset'] ) ? (int)$input['offset'] : 0, isset( $input['limit'] ) ? (int)$input['limit'] : 20 );
    }

    public static function previewToken( array $input, expApiOperationCall $call )
    {
        $args = array( 'id' => (int)$input['objectId'], 'version' => (int)$input['version'] );
        foreach ( array( 'language', 'ttl' ) as $key )
        {
            if ( isset( $input[$key] ) )
                $args[$key] = $input[$key];
        }
        $answer = self::mutate( 'createPreviewToken', $call, $args, array( 'type' => 'object', 'id' => $args['id'] ),
            function ( expGraphQLWriter $writer, expGraphQLContext $ctx ) use ( $args ) { return expGraphQLMutations::previewToken( $writer, $ctx, $args ); }, false );
        return array( 'token' => (string)$answer['token'], 'expires' => (string)$answer['expires'], 'contentId' => (int)$answer['contentId'],
                      'version' => (int)$answer['version'], 'language' => (string)$answer['language'] );
    }

    public static function capabilities( array $input, expApiOperationCall $call )
    {
        return array( 'mutationsEnabled' => expGraphQLMutations::enabled(), 'draftEditing' => expGraphQLMutations::draftEditingEnabled(),
                      'editLocks' => expContentLock::isEnabled(), 'maxUploadSize' => expGraphQLUpload::maxBytes(),
                      'languages' => array_values( array_map( 'strval', (array)eZContentLanguage::prioritizedLanguageCodes() ) ) );
    }
}

?>
