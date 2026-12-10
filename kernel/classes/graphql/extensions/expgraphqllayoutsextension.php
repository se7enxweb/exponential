<?php
/**
 * The schema extension of explayouts, the page builder (graphql.ini SchemaExtensionList[]; doc/eng-us/features/6.0/
 * graphql.md, "Layouts"), available while explayouts is active:
 *
 *   layout(id | identifier | urlAlias): Layout   a published layout, or the one the rules give a page
 *   Location.layout: Layout                      the layout of the page of a location
 *   layoutDraft(id | identifier): LayoutDraft    the draft of the layout editor (explayouts_ui_api/edit)
 *   layoutPreview(token, language): Layout       the draft (else the published layout) a layout preview token names,
 *                                                with the content versions it names; no sign-in needed
 *
 * and, with explayouts_core and graphql.ini LayoutEditor=enabled (disabled by default; without it layoutDraft,
 * layoutPreview, the mutations and the event kind are not in the schema), the mutations of the layout editor (each under explayouts_ui_api/edit, the rules of
 * every mutation, recorded in the audit as content.graphql.mutation, expiring the response cache):
 *
 *   createLayoutDraft(id | identifier)                           the draft, made from the published layout
 *   updateLayoutBlock(layoutId, blockId | uuid, parameters, viewType, itemViewType, name)
 *   publishLayout(id), discardLayoutDraft(id)
 *   createLayoutPreviewToken(layoutId, contents, ttl)            a token for layoutPreview(token:)
 *
 * A Layout has zones (a zone linked to a shared layout shows the blocks of the zone at the end of its link chain), a
 * zone has blocks, a block its uuid (the same in the draft and after the publish), definition, view types, parameters,
 * the content of its manual collection (as the user may read it) and the blocks inside it. Only layouts of the site
 * are answered, never one of the administration. The parameters and collections of a level of blocks come in one batch
 * each. A published layout's answer names the purge tag lay<id> of the layout and of the layouts its linked zones show;
 * a publish notes the event layout.publish (webhooks, subscriptions), whose purge tag is lay<id>.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;

class expGraphQLLayoutsExtension implements expGraphQLSchemaExtension, expGraphQLMutationExtension, expGraphQLEventExtension
{
    /** The event kind of a layout publish. */
    const EVENT_PUBLISH = 'layout.publish';

    /** Parameters one updateLayoutBlock changes at most. */
    const MAX_PARAMETERS = 100;

    /** Characters of a parameter value at most. */
    const MAX_VALUE = 65536;

    /** Content versions a layout preview token names at most. */
    const MAX_PREVIEW_CONTENTS = 50;

    /** @var expGraphQLLayoutsSource */
    protected $source;

    /** @var array "id:modified" => true: the publishes noted in this process (layoutPublished()) */
    protected static $published = array();

    /**
     * @param expGraphQLLayoutsSource|null $source null: explayouts
     */
    public function __construct( $source = null )
    {
        $this->source = $source instanceof expGraphQLLayoutsSource ? $source : new expGraphQLLayoutsSource();
    }

    public function isAvailable()
    {
        return $this->source->isAvailable();
    }

    public function name()
    {
        return 'explayouts/2' . ( self::editorEnabled() ? '+editor' : '' );
    }

    /**
     * @return bool the layout editor is in the API: layoutDraft, layoutPreview, the mutations and the event kind
     *              layout.publish (graphql.ini [GraphQLSettings] LayoutEditor=enabled; disabled by default)
     */
    public static function editorEnabled()
    {
        return expGraphQL::setting( 'LayoutEditor', 'disabled' ) === 'enabled';
    }

    public function datatypes()
    {
        return array();
    }

    public function fieldMapping( array $attribute, expGraphQLTypes $types )
    {
        return null;
    }

    /**
     * @return array the event kind layout.publish (expGraphQLEventExtension)
     */
    public function eventKinds()
    {
        if ( !self::editorEnabled() )
            return array();
        return array(
            self::EVENT_PUBLISH => array(
                'description' => 'A layout of the page builder was published (its draft, through the layout editor or publishLayout); purge tag lay<layoutId>.',
                'object' => false,
                'policy' => array( 'explayouts_ui_api', 'read' ),
                'fields' => array( 'layoutId' => 'int', 'identifier' => 'string', 'shared' => 'bool' ),
            ),
        );
    }

    /**
     * Notes a layout publish once: the event layout.publish (webhooks, subscriptions) with the purge tag lay<id>, and
     * the response cache expired. Called by publishLayout and by explayouts_core's publish(), whichever comes first.
     *
     * @param expLayoutsLayout|array $layout the published layout (a row, or an array of the source)
     */
    public static function layoutPublished( $layout )
    {
        if ( $layout instanceof eZPersistentObject )
            $layout = array( 'id' => (int)$layout->attribute( 'id' ), 'identifier' => (string)$layout->attribute( 'identifier' ),
                             'shared' => (bool)$layout->attribute( 'shared' ), 'modified' => (int)$layout->attribute( 'modified' ) );
        if ( !is_array( $layout ) || empty( $layout['id'] ) )
            return;
        $key = (int)$layout['id'] . ':' . ( isset( $layout['modified'] ) ? (int)$layout['modified'] : 0 );
        if ( isset( self::$published[$key] ) )
            return;
        if ( count( self::$published ) > 1000 )
            self::$published = array();
        self::$published[$key] = true;
        if ( self::editorEnabled() && class_exists( 'expGraphQLEventListener' ) )
            expGraphQLEventListener::packageEvent( self::EVENT_PUBLISH, array( 'layoutId' => (int)$layout['id'],
                                                                              'identifier' => isset( $layout['identifier'] ) ? (string)$layout['identifier'] : '',
                                                                              'shared' => !empty( $layout['shared'] ) ),
                                                   0, array(), 0, array( 'lay' . (int)$layout['id'] ) );
        if ( class_exists( 'expGraphQLResponseCache' ) )
            expGraphQLResponseCache::expireIfAvailable();
    }

    /**
     * Forgets the publishes noted (tests).
     */
    public static function resetPublished()
    {
        self::$published = array();
    }

    /**
     * The layout the rules give a page can change without a publish (a rule edited, enabled or removed), which does not
     * expire the response cache in every version of explayouts: such an answer is kept at most
     * ResponseCacheLayoutRuleTtl seconds (graphql.ini, 600; 0: as long as any other answer).
     *
     * @param expGraphQLContext $ctx
     */
    public static function ruleLifetime( expGraphQLContext $ctx )
    {
        $ctx->limitCacheLifetime( (int)expGraphQL::setting( 'ResponseCacheLayoutRuleTtl', 600 ) );
    }

    /**
     * @param expGraphQLContext $ctx
     * @param array|null $layout a published layout of the source
     * @return array|null the layout, its purge tag noted in the answer
     */
    public static function noted( expGraphQLContext $ctx, $layout )
    {
        if ( is_array( $layout ) )
            $ctx->noteCacheTags( array( 'lay' . (int)$layout['id'] ) );
        return $layout;
    }

    public function queryFields( expGraphQLTypes $types )
    {
        $source = $this->source;
        $fields = array(
            'layout' => array(
                'type' => $this->layoutType( $types ),
                'description' => 'A published layout of the page builder (explayouts), by exactly one of: its id, its identifier, or the URL alias of a page (the layout its rules give that page; "" is the front page).',
                'args' => array( 'id' => array( 'type' => Type::int() ), 'identifier' => array( 'type' => Type::string() ),
                                 'urlAlias' => array( 'type' => Type::string() ) ),
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) {
                    $given = array_intersect_key( $args, array( 'id' => 1, 'identifier' => 1, 'urlAlias' => 1 ) );
                    // an explicit null is no argument: layout(id: null) is refused, never the front page
                    if ( count( $given ) !== 1 || reset( $given ) === null )
                        throw new expGraphQLError( expGraphQLMessage::tr( 'layout needs exactly one of id, identifier and urlAlias.' ), expGraphQLError::BAD_USER_INPUT );
                    if ( isset( $args['id'] ) )
                        return expGraphQLLayoutsExtension::noted( $ctx, $source->layoutById( $args['id'] ) );
                    if ( isset( $args['identifier'] ) )
                        return expGraphQLLayoutsExtension::noted( $ctx, $source->layoutByIdentifier( $args['identifier'] ) );
                    expGraphQLLayoutsExtension::ruleLifetime( $ctx );
                    return expGraphQLLayoutsExtension::noted( $ctx, $source->layoutForPath( $args['urlAlias'] ) );
                },
            ),
        );
        if ( !self::editorEnabled() )
            return $fields;
        return $fields + array(
            'layoutDraft' => array(
                'type' => $this->draftType( $types ),
                'description' => 'The draft of a layout of the layout editor, by exactly one of: the id of the layout (published or draft) or its identifier; null when it has none. Needs the policy explayouts_ui_api/edit.',
                'args' => array( 'id' => array( 'type' => Type::int() ), 'identifier' => array( 'type' => Type::string() ) ),
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) {
                    $given = expGraphQLLayoutsExtension::layoutArgument( $args, 'layoutDraft' );
                    if ( !$source->mayEdit( $ctx->user ) )
                        throw expGraphQLLayoutsExtension::forbidden();
                    return $source->draft( $given['id'], $given['identifier'] );
                },
            ),
            'layoutPreview' => array(
                'type' => $this->layoutType( $types ),
                'description' => 'The layout a layout preview token names (createLayoutPreviewToken): its draft, else the published layout, with the content versions the token names in place of the published ones; until the token expires, no sign-in needed.',
                'args' => array( 'token' => array( 'type' => Type::nonNull( Type::string() ), 'description' => 'The token of createLayoutPreviewToken.' ),
                                 'language' => array( 'type' => Type::string(), 'description' => 'The translation to read the items in (eng-GB).' ) ),
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) {
                    $tokens = $ctx->previewTokens();
                    $data = $tokens !== null ? $tokens->verifyLayout( (string)$args['token'] ) : null;
                    if ( $data === null || !$source->userExists( $data['userId'] ) )
                        throw new expGraphQLError( expGraphQLMessage::tr( 'The preview token is not valid or has expired.' ), expGraphQLError::FORBIDDEN );
                    $layout = $source->draftOrPublished( $data['identifier'] );
                    if ( $layout === null )
                        return null;
                    $layout['preview'] = $data['contents'];
                    $layout['language'] = isset( $args['language'] ) && (string)$args['language'] !== '' ? (string)$args['language'] : false;
                    return $layout;
                },
            ),
        );
    }

    public function locationFields( expGraphQLTypes $types )
    {
        $source = $this->source;
        return array(
            'layout' => array(
                'type' => $this->layoutType( $types ),
                'description' => 'The layout of the page builder the rules give the page of this location (explayouts).',
                'resolve' => function ( expGraphQLLocation $l, $args, expGraphQLContext $ctx ) use ( $source ) {
                    expGraphQLLayoutsExtension::ruleLifetime( $ctx );
                    return expGraphQLLayoutsExtension::noted( $ctx, $source->layoutForPath( $l->urlAlias(), $l->id() ) );
                },
            ),
        );
    }

    /**
     * @param array $args id, identifier
     * @param string $field the field, for the message
     * @return array id (int|null), identifier (string|null): exactly one given, not null
     */
    public static function layoutArgument( array $args, $field )
    {
        $given = array_intersect_key( $args, array( 'id' => 1, 'identifier' => 1 ) );
        if ( count( $given ) !== 1 || reset( $given ) === null )
            throw new expGraphQLError( expGraphQLMessage::tr( '%field needs exactly one of id and identifier.', array( '%field' => (string)$field ) ),
                                       expGraphQLError::BAD_USER_INPUT );
        return array( 'id' => isset( $args['id'] ) ? (int)$args['id'] : null, 'identifier' => isset( $args['identifier'] ) ? (string)$args['identifier'] : null );
    }

    /** @return expGraphQLError */
    public static function forbidden()
    {
        return new expGraphQLError( expGraphQLMessage::tr( 'You may not change layouts (explayouts_ui_api/edit).' ), expGraphQLError::FORBIDDEN );
    }

    /** @return expGraphQLError */
    public static function notFound()
    {
        return new expGraphQLError( expGraphQLMessage::tr( 'The layout is not there.' ), expGraphQLError::NOT_FOUND );
    }

    /** @return expGraphQLError */
    public static function noDraft()
    {
        return new expGraphQLError( expGraphQLMessage::tr( 'The layout has no draft: make one with createLayoutDraft.' ), expGraphQLError::BAD_USER_INPUT );
    }

    // -------------------------------------------------------------------------------------------------- mutations

    public function mutationFields( expGraphQLTypes $types )
    {
        if ( !self::editorEnabled() || !$this->source->canWrite() )
            return array();
        $source = $this->source;
        $draftPayload = $this->draftPayloadType( $types );
        $guard = function ( expGraphQLContext $ctx ) {
            $refusal = expGraphQLMutations::refusal( $ctx );
            if ( $refusal !== null )
                throw new expGraphQLError( $refusal[0], $refusal[1] );
        };
        $mayEdit = function ( expGraphQLContext $ctx ) use ( $source ) {
            if ( !$source->mayEdit( $ctx->user ) )
                throw expGraphQLLayoutsExtension::forbidden();
        };
        $layoutId = array( 'type' => Type::nonNull( Type::int() ), 'description' => 'The id of the layout: of its published row or of its draft.' );
        return array(
            'createLayoutDraft' => array(
                'type' => $draftPayload,
                'description' => 'The draft of a layout for the layout editor: made from the published layout, or the one there is (status DRAFT). By exactly one of id and identifier; explayouts_ui_api/edit.',
                'args' => array( 'id' => array( 'type' => Type::int(), 'description' => 'The id of the layout.' ),
                                 'identifier' => array( 'type' => Type::string(), 'description' => 'The identifier of the layout.' ) ),
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source, $guard, $mayEdit ) {
                    $guard( $ctx );
                    $given = expGraphQLLayoutsExtension::layoutArgument( $args, 'createLayoutDraft' );
                    return expGraphQLMutations::run( 'createLayoutDraft', $ctx, $args, array( 'type' => 'layout', 'id' => (int)$given['id'] ),
                        function () use ( $source, $ctx, $given, $mayEdit ) {
                            $mayEdit( $ctx );
                            $made = $source->createDraft( $given['id'], $given['identifier'] );
                            if ( $made === null )
                                throw expGraphQLLayoutsExtension::notFound();
                            return array( 'status' => expGraphQLWriter::DRAFT, 'layoutId' => $made['layout']['id'], 'publishedId' => $made['layout']['publishedId'],
                                          'created' => $made['created'], 'layout' => $made['layout'], 'published' => null );
                        }, true, false );
                },
            ),
            'updateLayoutBlock' => array(
                'type' => $this->blockPayloadType( $types ),
                'description' => 'Changes a block of the draft of a layout (createLayoutDraft first): parameters (a null value removes one), view type, item view type, name. The block by blockId or by uuid; a block a linked zone or a shared layout shows is refused (change that layout). explayouts_ui_api/edit.',
                'args' => array( 'layoutId' => $layoutId,
                                 'blockId' => array( 'type' => Type::int(), 'description' => 'The id of a block of the draft (an id of the published layout names the same block of the draft).' ),
                                 'uuid' => array( 'type' => Type::string(), 'description' => 'The uuid of the block (LayoutBlock.uuid), the same in the draft and the published layout.' ),
                                 'parameters' => array( 'type' => Type::listOf( Type::nonNull( $this->parameterInputType( $types ) ) ),
                                                        'description' => 'Parameters to set; the others keep their value.' ),
                                 'viewType' => array( 'type' => Type::string(), 'description' => 'A view type of the block\'s definition.' ),
                                 'itemViewType' => array( 'type' => Type::string(), 'description' => 'An item view type of the block\'s definition.' ),
                                 'name' => array( 'type' => Type::string(), 'description' => 'The name of the block in the editor.' ) ),
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source, $guard, $mayEdit ) {
                    $guard( $ctx );
                    return expGraphQLMutations::run( 'updateLayoutBlock', $ctx, $args, array( 'type' => 'layout', 'id' => (int)$args['layoutId'] ),
                        function () use ( $source, $ctx, $args, $mayEdit ) {
                            $mayEdit( $ctx );
                            return expGraphQLLayoutsExtension::updateBlock( $source, $args );
                        }, true, false );
                },
            ),
            'publishLayout' => array(
                'type' => $draftPayload,
                'description' => 'Publishes the draft of a layout (status PUBLISHED; the draft is gone, published is the layout now). Notes the event layout.publish. explayouts_ui_api/edit.',
                'args' => array( 'id' => $layoutId ),
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source, $guard, $mayEdit ) {
                    $guard( $ctx );
                    return expGraphQLMutations::run( 'publishLayout', $ctx, $args, array( 'type' => 'layout', 'id' => (int)$args['id'] ),
                        function () use ( $source, $ctx, $args, $mayEdit ) {
                            $mayEdit( $ctx );
                            $draft = $source->draft( (int)$args['id'] );
                            if ( $draft === null )
                                throw $source->exists( (int)$args['id'] ) ? expGraphQLLayoutsExtension::noDraft() : expGraphQLLayoutsExtension::notFound();
                            $published = $source->publishDraft( (int)$draft['id'] );
                            if ( $published === null )
                                throw new expGraphQLError( expGraphQLMessage::tr( 'Internal server error' ), expGraphQLError::INTERNAL );
                            expGraphQLLayoutsExtension::layoutPublished( $published );
                            return array( 'status' => expGraphQLWriter::PUBLISHED, 'layoutId' => $published['id'], 'publishedId' => $published['id'],
                                          'layout' => null, 'published' => $published );
                        }, true, false );
                },
            ),
            'discardLayoutDraft' => array(
                'type' => $draftPayload,
                'description' => 'Removes the draft of a layout (status DELETED; published is the layout as it stays). A layout never published keeps its draft. explayouts_ui_api/edit.',
                'args' => array( 'id' => $layoutId ),
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source, $guard, $mayEdit ) {
                    $guard( $ctx );
                    return expGraphQLMutations::run( 'discardLayoutDraft', $ctx, $args, array( 'type' => 'layout', 'id' => (int)$args['id'] ),
                        function () use ( $source, $ctx, $args, $mayEdit ) {
                            $mayEdit( $ctx );
                            $draft = $source->draft( (int)$args['id'] );
                            if ( $draft === null )
                                throw $source->exists( (int)$args['id'] ) ? expGraphQLLayoutsExtension::noDraft() : expGraphQLLayoutsExtension::notFound();
                            if ( $draft['publishedId'] === null )
                                throw new expGraphQLError( expGraphQLMessage::tr( 'The layout was never published: its draft is all there is.' ), expGraphQLError::BAD_USER_INPUT );
                            $published = $source->discardDraft( (int)$draft['id'] );
                            if ( $published === null )
                                throw new expGraphQLError( expGraphQLMessage::tr( 'Internal server error' ), expGraphQLError::INTERNAL );
                            return array( 'status' => expGraphQLWriter::DELETED, 'layoutId' => $draft['id'], 'publishedId' => $published['id'],
                                          'layout' => null, 'published' => $published );
                        }, true, false );
                },
            ),
            'createLayoutPreviewToken' => array(
                'type' => $this->previewTokenType( $types ),
                'description' => 'A short-lived token to read a layout with layoutPreview(token:), also without signing in: its draft (else the published layout) and, in place of the published content, the versions named (drafts the user may read). explayouts_ui_api/edit.',
                'args' => array( 'layoutId' => $layoutId,
                                 'contents' => array( 'type' => Type::listOf( Type::nonNull( $this->previewVersionInputType( $types ) ) ),
                                                      'description' => 'Content versions (drafts) to show in place of the published ones, at most 50.' ),
                                 'ttl' => array( 'type' => Type::int(), 'description' => 'Seconds the token is valid (graphql.ini PreviewTokenTtl, at most MaxPreviewTokenTtl).' ) ),
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source, $guard, $mayEdit ) {
                    $guard( $ctx );
                    return expGraphQLMutations::run( 'createLayoutPreviewToken', $ctx, $args, array( 'type' => 'layout', 'id' => (int)$args['layoutId'] ),
                        function () use ( $source, $ctx, $args, $mayEdit ) {
                            $mayEdit( $ctx );
                            return expGraphQLLayoutsExtension::previewToken( $source, $ctx, $args );
                        }, false, false );
                },
            ),
        );
    }

    /**
     * The change of updateLayoutBlock.
     *
     * @param expGraphQLLayoutsSource $source
     * @param array $args
     * @return array the answer (LayoutBlockPayload)
     */
    public static function updateBlock( expGraphQLLayoutsSource $source, array $args )
    {
        $given = ( isset( $args['blockId'] ) ? 1 : 0 ) + ( isset( $args['uuid'] ) && (string)$args['uuid'] !== '' ? 1 : 0 );
        if ( $given !== 1 )
            throw new expGraphQLError( expGraphQLMessage::tr( 'updateLayoutBlock needs exactly one of blockId and uuid.' ), expGraphQLError::BAD_USER_INPUT );
        $draft = $source->draft( (int)$args['layoutId'] );
        if ( $draft === null )
            throw $source->exists( (int)$args['layoutId'] ) ? self::noDraft() : self::notFound();
        $found = $source->draftBlock( $draft, isset( $args['blockId'] ) ? (int)$args['blockId'] : null, isset( $args['uuid'] ) ? (string)$args['uuid'] : null );
        if ( $found === null )
            throw new expGraphQLError( expGraphQLMessage::tr( 'The block is not in the draft of this layout.' ), expGraphQLError::NOT_FOUND );
        if ( $found['owner'] !== 'own' )
            throw new expGraphQLError( expGraphQLMessage::tr( 'This block belongs to a shared layout: change it in the draft of that layout.' ), expGraphQLError::FORBIDDEN );
        $block = $found['block'];
        $change = array();
        $definition = $source->definition( $block['definition'] );
        foreach ( array( 'viewType' => 'viewTypes', 'itemViewType' => 'itemViewTypes' ) as $key => $list )
        {
            if ( !array_key_exists( $key, $args ) || $args[$key] === null )
                continue;
            $value = trim( (string)$args[$key] );
            if ( $definition !== null && $definition[$list] && !in_array( $value, $definition[$list], true ) )
                throw new expGraphQLError( expGraphQLMessage::tr( '%value is not a %field of the block definition %definition.',
                                                                  array( '%value' => $value, '%field' => $key, '%definition' => $block['definition'] ) ),
                                           expGraphQLError::BAD_USER_INPUT );
            $change[$key] = $value;
        }
        if ( array_key_exists( 'name', $args ) && $args['name'] !== null )
        {
            if ( mb_strlen( (string)$args['name'] ) > 255 )
                throw new expGraphQLError( expGraphQLMessage::tr( 'The name is longer than 255 characters.' ), expGraphQLError::BAD_USER_INPUT );
            $change['name'] = trim( (string)$args['name'] );
        }
        $parameters = isset( $args['parameters'] ) ? (array)$args['parameters'] : array();
        if ( count( $parameters ) > self::MAX_PARAMETERS )
            throw new expGraphQLError( expGraphQLMessage::tr( 'At most %count parameters at once.', array( '%count' => self::MAX_PARAMETERS ) ), expGraphQLError::BAD_USER_INPUT );
        foreach ( $parameters as $parameter )
        {
            $name = isset( $parameter['name'] ) ? (string)$parameter['name'] : '';
            if ( !preg_match( '/^[A-Za-z][A-Za-z0-9_.-]{0,99}$/', $name ) )
                throw new expGraphQLError( expGraphQLMessage::tr( 'The parameter name %name is not one (letters, digits, _ . -, starting with a letter).', array( '%name' => $name ) ),
                                           expGraphQLError::BAD_USER_INPUT );
            $value = isset( $parameter['value'] ) ? (string)$parameter['value'] : null;
            if ( $value !== null && strlen( $value ) > self::MAX_VALUE )
                throw new expGraphQLError( expGraphQLMessage::tr( 'The value of the parameter %name is too long.', array( '%name' => $name ) ), expGraphQLError::BAD_USER_INPUT );
            $change['parameters'][$name] = $value;
        }
        if ( !$change )
            throw new expGraphQLError( expGraphQLMessage::tr( 'Give at least one of parameters, viewType, itemViewType and name.' ), expGraphQLError::BAD_USER_INPUT );
        $block = $source->updateBlock( $block['id'], $change );
        return array( 'status' => expGraphQLWriter::DRAFT, 'layoutId' => $draft['id'], 'blockId' => $block['id'], 'block' => $block,
                      'layout' => $source->draft( $draft['id'] ) );
    }

    /**
     * The answer of createLayoutPreviewToken.
     *
     * @param expGraphQLLayoutsSource $source
     * @param expGraphQLContext $ctx
     * @param array $args
     * @return array token, expires, layoutId, contents
     */
    public static function previewToken( expGraphQLLayoutsSource $source, expGraphQLContext $ctx, array $args )
    {
        $layout = $source->draftOrPublishedById( (int)$args['layoutId'] );
        if ( $layout === null )
            throw self::notFound();
        $contents = array();
        $list = isset( $args['contents'] ) ? (array)$args['contents'] : array();
        if ( count( $list ) > self::MAX_PREVIEW_CONTENTS )
            throw new expGraphQLError( expGraphQLMessage::tr( 'At most %count content versions in one layout preview.', array( '%count' => self::MAX_PREVIEW_CONTENTS ) ),
                                       expGraphQLError::BAD_USER_INPUT );
        foreach ( $list as $content )
        {
            // a version the user may read (content/versionread, or a draft of the user's own), else NOT_FOUND
            $target = $ctx->writer()->previewTarget( (int)$content['id'], (int)$content['version'], null );
            $contents[(int)$target['objectId']] = (int)$target['version'];
        }
        $tokens = $ctx->previewTokens();
        if ( $tokens === null )
            throw new expGraphQLError( expGraphQLMessage::tr( 'Internal server error' ), expGraphQLError::INTERNAL );
        $expires = time() + expGraphQLPreviewToken::lifetime( isset( $args['ttl'] ) ? (int)$args['ttl'] : null );
        $userId = $ctx->user instanceof eZUser ? (int)$ctx->user->attribute( 'contentobject_id' ) : 0;
        $pairs = array();
        foreach ( $contents as $id => $version )
            $pairs[] = array( 'id' => $id, 'version' => $version );
        return array( 'token' => $tokens->issueLayout( $layout['identifier'], $contents, $userId, $expires ), 'expires' => expGraphQLTypes::isoDate( $expires ),
                      'layoutId' => $layout['id'], 'contents' => $pairs, 'status' => expGraphQLWriter::DONE );
    }

    // --------------------------------------------------------------------------------------------------- the types

    /**
     * @param expGraphQLTypes $types
     * @param bool $draft the fields of LayoutDraft (publishedId)
     * @return array
     */
    protected function layoutFields( expGraphQLTypes $types, $draft )
    {
        $source = $this->source;
        $zone = $this->zoneType( $types );
        $value = function ( $key ) { return function ( array $v ) use ( $key ) { return $v[$key]; }; };
        $zones = function ( array $v, expGraphQLContext $ctx ) use ( $source ) {
            $status = isset( $v['status'] ) ? (int)$v['status'] : expGraphQLLayoutsSource::PUBLISHED;
            $list = array();
            foreach ( $source->zones( $v['id'], $status ) as $z )
            {
                // the layouts a published layout's linked zones show: their publish changes this answer
                if ( $status === expGraphQLLayoutsSource::PUBLISHED && !isset( $v['preview'] ) )
                {
                    foreach ( array( 'linkedLayoutId', 'sourceLayoutId' ) as $key )
                        if ( !empty( $z[$key] ) && (int)$z[$key] !== (int)$v['id'] )
                            $ctx->noteCacheTags( array( 'lay' . (int)$z[$key] ) );
                }
                if ( isset( $v['preview'] ) )
                    $z += array( 'preview' => $v['preview'], 'language' => $v['language'] );
                if ( !empty( $v['pageNodeId'] ) )
                    $z['pageNodeId'] = (int)$v['pageNodeId'];
                $list[] = $z;
            }
            return $list;
        };
        $fields = array(
            'id' => array( 'type' => Type::nonNull( Type::int() ), 'resolve' => $value( 'id' ) ),
            'identifier' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $value( 'identifier' ) ),
            'name' => array( 'type' => Type::string(), 'resolve' => $value( 'name' ) ),
            'type' => array( 'type' => Type::string(), 'description' => 'The layout type (explayouts.ini [LayoutType_*]).', 'resolve' => $value( 'type' ) ),
            'shared' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'Its zones are linked into other layouts (a header, a footer).',
                               'resolve' => $value( 'shared' ) ),
            'modified' => array( 'type' => Type::string(), 'resolve' => function ( array $v ) { return expGraphQLTypes::isoDate( $v['modified'] ); } ),
            'zones' => array( 'type' => Type::nonNull( Type::listOf( Type::nonNull( $zone ) ) ),
                              'resolve' => function ( array $v, $args, expGraphQLContext $ctx ) use ( $zones ) { return $zones( $v, $ctx ); } ),
            'zone' => array( 'type' => $zone, 'args' => array( 'identifier' => array( 'type' => Type::nonNull( Type::string() ) ) ),
                             'description' => 'One zone, by its identifier (main, left ...).',
                             'resolve' => function ( array $v, $args, expGraphQLContext $ctx ) use ( $zones ) {
                                 foreach ( $zones( $v, $ctx ) as $z )
                                     if ( $z['identifier'] === $args['identifier'] )
                                         return $z;
                                 return null;
                             } ),
        );
        if ( $draft )
            $fields['publishedId'] = array( 'type' => Type::int(), 'description' => 'The id of the published layout (null: never published).',
                                            'resolve' => function ( array $v ) { return isset( $v['publishedId'] ) ? $v['publishedId'] : null; } );
        return $fields;
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    public function layoutType( expGraphQLTypes $types )
    {
        $extension = $this;
        return $types->register( 'Layout', function () use ( $extension, $types ) {
            return new ObjectType( array(
                'name' => 'Layout',
                'description' => 'A published layout of the page builder (explayouts): its zones and their blocks.',
                'fields' => function () use ( $extension, $types ) { return $extension->layoutFieldsOf( $types, false ); },
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    public function draftType( expGraphQLTypes $types )
    {
        $extension = $this;
        return $types->register( 'LayoutDraft', function () use ( $extension, $types ) {
            return new ObjectType( array(
                'name' => 'LayoutDraft',
                'description' => 'The draft of a layout of the layout editor: the fields of Layout, and the id of the published layout.',
                'fields' => function () use ( $extension, $types ) { return $extension->layoutFieldsOf( $types, true ); },
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @param bool $draft
     * @return array
     */
    public function layoutFieldsOf( expGraphQLTypes $types, $draft )
    {
        return $this->layoutFields( $types, $draft );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function zoneType( expGraphQLTypes $types )
    {
        $source = $this->source;
        $block = $this->blockType( $types );
        return $types->register( 'LayoutZone', function () use ( $source, $block ) {
            $value = function ( $key ) { return function ( array $v ) use ( $key ) { return isset( $v[$key] ) ? $v[$key] : null; }; };
            return new ObjectType( array(
                'name' => 'LayoutZone',
                'description' => 'A zone of a layout and its blocks; a zone linked to a zone of a shared layout shows the blocks of the zone at the end of the link chain.',
                'fields' => array(
                    'identifier' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $value( 'identifier' ) ),
                    'linkedLayoutId' => array( 'type' => Type::int(), 'description' => 'The shared layout it is linked to (the first link, as stored).', 'resolve' => $value( 'linkedLayoutId' ) ),
                    'linkedZone' => array( 'type' => Type::string(), 'description' => 'The zone of the shared layout it is linked to (the first link, as stored).', 'resolve' => $value( 'linkedZone' ) ),
                    'sourceLayoutId' => array( 'type' => Type::int(), 'description' => 'The layout that owns the blocks it shows: the end of its link chain, else its own layout.',
                                               'resolve' => function ( array $v ) { return isset( $v['sourceLayoutId'] ) ? $v['sourceLayoutId'] : ( isset( $v['layoutId'] ) ? $v['layoutId'] : null ); } ),
                    'sourceZone' => array( 'type' => Type::string(), 'description' => 'The zone whose blocks it shows: the end of its link chain, else itself.',
                                           'resolve' => function ( array $v ) { return isset( $v['sourceZone'] ) ? $v['sourceZone'] : $v['identifier']; } ),
                    'blocks' => array( 'type' => Type::nonNull( Type::listOf( Type::nonNull( $block ) ) ),
                                       'resolve' => function ( array $v ) use ( $source ) {
                                           $blocks = $source->blocks( $v['sourceZoneId'], isset( $v['sourceStatus'] ) ? (int)$v['sourceStatus'] : expGraphQLLayoutsSource::PUBLISHED );
                                           return expGraphQLLayoutsExtension::carry( $blocks, $v );
                                       } ),
                ),
            ) );
        } );
    }

    /**
     * The blocks of a zone or a block with what a preview carries (the versions of its token, the language) and the
     * page they are shown on (pageNodeId, for the dynamic collections that follow the page).
     *
     * @param array[] $blocks
     * @param array $from the zone or the block
     * @return array[]
     */
    public static function carry( array $blocks, array $from )
    {
        $carried = array();
        if ( isset( $from['preview'] ) )
            $carried += array( 'preview' => $from['preview'], 'language' => $from['language'] );
        if ( !empty( $from['pageNodeId'] ) )
            $carried['pageNodeId'] = (int)$from['pageNodeId'];
        if ( !$carried )
            return $blocks;
        foreach ( $blocks as $i => $b )
            $blocks[$i] += $carried;
        return $blocks;
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function blockType( expGraphQLTypes $types )
    {
        $source = $this->source;
        return $types->register( 'LayoutBlock', function () use ( $source, $types ) {
            $parameters = function ( expGraphQLContext $ctx ) use ( $source ) {
                return $ctx->loader( 'layoutBlockParameters', false, function ( array $ids ) use ( $source ) { return $source->parametersOf( $ids ); } );
            };
            // one batch per page: a dynamic collection that follows the page answers for that page
            $collections = function ( expGraphQLContext $ctx, $pageNodeId ) use ( $source ) {
                return $ctx->loader( 'layoutBlockCollections', $pageNodeId ? 'page' . (int)$pageNodeId : false,
                                     function ( array $ids ) use ( $source, $pageNodeId ) { return $source->collectionsOf( $ids, $pageNodeId ?: null ); } );
            };
            return new ObjectType( array(
                'name' => 'LayoutBlock',
                'description' => 'A block of a zone: what it shows (its definition and view type), its parameters, the content of its collection, and the blocks in it.',
                'fields' => function () use ( $source, $types, $parameters, $collections ) {
                    $block = $types->register( 'LayoutBlock', function () {} );
                    $parameter = $types->register( 'LayoutBlockParameter', function () {
                        return new ObjectType( array( 'name' => 'LayoutBlockParameter', 'description' => 'A parameter of a block: its name and its value as stored.',
                                                      'fields' => array( 'name' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => function ( array $p ) { return $p['name']; } ),
                                                                         'value' => array( 'type' => Type::string(), 'resolve' => function ( array $p ) { return $p['value']; } ) ) ) );
                    } );
                    $value = function ( $key ) { return function ( array $v ) use ( $key ) { return $v[$key] !== '' ? $v[$key] : null; }; };
                    $collection = function ( array $b, expGraphQLContext $ctx, callable $then ) use ( $collections ) {
                        $loader = $collections( $ctx, !empty( $b['pageNodeId'] ) ? (int)$b['pageNodeId'] : 0 );
                        $loader->want( $b['id'] );
                        return new \GraphQL\Deferred( function () use ( $loader, $b, $then ) { return $then( $loader->value( $b['id'] ) ); } );
                    };
                    return array(
                        'id' => array( 'type' => Type::nonNull( Type::int() ), 'description' => 'The id of the row: a draft and every publish have rows of their own (see uuid).',
                                       'resolve' => function ( array $b ) { return $b['id']; } ),
                        'uuid' => array( 'type' => Type::nonNull( Type::string() ),
                                         'description' => 'The identity of the block, the same in the draft and after the publish (explayouts 1.4.58; a block stored before it and not yet given one answers block-<id>, which changes on publish).',
                                         'resolve' => function ( array $b ) { return isset( $b['uuid'] ) && $b['uuid'] !== '' ? $b['uuid'] : 'block-' . (int)$b['id']; } ),
                        'definition' => array( 'type' => Type::nonNull( Type::string() ), 'description' => 'The block definition (explayouts.ini [BlockDefinition_*]): list, title, html ...',
                                               'resolve' => function ( array $b ) { return $b['definition']; } ),
                        'viewType' => array( 'type' => Type::string(), 'resolve' => $value( 'viewType' ) ),
                        'itemViewType' => array( 'type' => Type::string(), 'description' => 'How the block shows each of its items.', 'resolve' => $value( 'itemViewType' ) ),
                        'name' => array( 'type' => Type::string(), 'resolve' => $value( 'name' ) ),
                        'position' => array( 'type' => Type::int(), 'resolve' => function ( array $b ) { return $b['position']; } ),
                        'placeholder' => array( 'type' => Type::string(), 'description' => 'The placeholder of its parent container it sits in.', 'resolve' => $value( 'placeholder' ) ),
                        'parameters' => array( 'type' => Type::nonNull( Type::listOf( Type::nonNull( $parameter ) ) ),
                                               'resolve' => function ( array $b, $args, expGraphQLContext $ctx ) use ( $parameters ) {
                                                   $loader = $parameters( $ctx );
                                                   $loader->want( $b['id'] );
                                                   return new \GraphQL\Deferred( function () use ( $loader, $b ) {
                                                       $list = array();
                                                       foreach ( (array)$loader->value( $b['id'] ) as $name => $value )
                                                           $list[] = array( 'name' => (string)$name, 'value' => $value );
                                                       return $list;
                                                   } );
                                               } ),
                        'parameter' => array( 'type' => Type::string(), 'args' => array( 'name' => array( 'type' => Type::nonNull( Type::string() ) ) ),
                                              'description' => 'One parameter\'s value, by its name.',
                                              'resolve' => function ( array $b, $args, expGraphQLContext $ctx ) use ( $parameters ) {
                                                  $loader = $parameters( $ctx );
                                                  $loader->want( $b['id'] );
                                                  return new \GraphQL\Deferred( function () use ( $loader, $b, $args ) {
                                                      $all = (array)$loader->value( $b['id'] );
                                                      return isset( $all[$args['name']] ) ? $all[$args['name']] : null;
                                                  } );
                                              } ),
                        'collectionType' => array( 'type' => Type::string(), 'description' => 'manual or dynamic; null for a block without a collection.',
                                                   'resolve' => function ( array $b, $args, expGraphQLContext $ctx ) use ( $collection ) {
                                                       return $collection( $b, $ctx, function ( $c ) { return $c ? $c['type'] : null; } );
                                                   } ),
                        'totalCount' => array( 'type' => Type::int(),
                                               'description' => 'How many items the collection has in all, for paging: every result of a dynamic collection\'s query (items holds one page of them, its limit), the items placed by hand of a manual one; null for a block without a collection.',
                                               'resolve' => function ( array $b, $args, expGraphQLContext $ctx ) use ( $collection ) {
                                                   return $collection( $b, $ctx, function ( $c ) { return $c ? (int)$c['total'] : null; } );
                                               } ),
                        'items' => array( 'type' => Type::nonNull( Type::listOf( Type::nonNull( $types->content() ) ) ),
                                          'description' => 'The content of the block\'s collection at their locations, as the user may read it: the items placed by hand, or the result of a dynamic collection\'s query as the page renders it (offset, limit, pinned items); in a layout preview, the versions its token names.',
                                          'resolve' => function ( array $b, $args, expGraphQLContext $ctx ) use ( $collection, $source ) {
                                              return $collection( $b, $ctx, function ( $c ) use ( $ctx, $b, $source ) {
                                                  $language = isset( $b['language'] ) ? $b['language'] : false;
                                                  $loader = $ctx->loader( 'node', $language );
                                                  $ids = $c ? $c['nodeIds'] : array();
                                                  // a query's result can change with any content change
                                                  if ( $c && $c['type'] === 'dynamic' )
                                                      $ctx->noteCacheTags( array( 'dq' ) );
                                                  // asked for now, read later: the items of every block of a level are read together
                                                  foreach ( $ids as $id )
                                                      $loader->want( $id );
                                                  return new \GraphQL\Deferred( function () use ( $loader, $ids, $b, $source, $language ) {
                                                      $items = array();
                                                      foreach ( $ids as $id )
                                                      {
                                                          $item = $loader->value( $id );
                                                          if ( $item === null )
                                                              continue;
                                                          if ( isset( $b['preview'][$item->id()] ) )
                                                              $item = $source->previewItem( $item, $b['preview'][$item->id()], $language );
                                                          $items[] = $item;
                                                      }
                                                      return $items;
                                                  } );
                                              } );
                                          } ),
                        'children' => array( 'type' => Type::nonNull( Type::listOf( Type::nonNull( $block ) ) ), 'description' => 'The blocks inside it (a container).',
                                             'resolve' => function ( array $b ) use ( $source ) {
                                                 // read with the zone's blocks (expGraphQLLayoutsSource::blockTree()), else one query
                                                 $children = isset( $b['childBlocks'] ) ? $b['childBlocks']
                                                     : $source->children( $b['id'], isset( $b['status'] ) ? (int)$b['status'] : expGraphQLLayoutsSource::PUBLISHED );
                                                 return expGraphQLLayoutsExtension::carry( $children, $b );
                                             } ),
                    );
                },
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return InputObjectType
     */
    protected function parameterInputType( expGraphQLTypes $types )
    {
        return $types->register( 'LayoutBlockParameterInput', function () {
            return new InputObjectType( array(
                'name' => 'LayoutBlockParameterInput',
                'description' => 'A parameter of a block to set: its name and its value as stored (null removes it).',
                'fields' => array( 'name' => array( 'type' => Type::nonNull( Type::string() ) ),
                                   'value' => array( 'type' => Type::string() ) ),
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return InputObjectType
     */
    protected function previewVersionInputType( expGraphQLTypes $types )
    {
        return $types->register( 'PreviewVersionInput', function () {
            return new InputObjectType( array(
                'name' => 'PreviewVersionInput',
                'description' => 'A version of a content object (a draft) to show in a layout preview.',
                'fields' => array( 'id' => array( 'type' => Type::nonNull( Type::int() ), 'description' => 'The content object id.' ),
                                   'version' => array( 'type' => Type::nonNull( Type::int() ), 'description' => 'The version number.' ) ),
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function draftPayloadType( expGraphQLTypes $types )
    {
        $extension = $this;
        return $types->register( 'LayoutDraftPayload', function () use ( $extension, $types ) {
            return new ObjectType( array(
                'name' => 'LayoutDraftPayload',
                'description' => 'The answer of a layout draft mutation: what it did, the draft and the published layout.',
                'fields' => function () use ( $extension, $types ) {
                    return array(
                        'status' => array( 'type' => Type::nonNull( expGraphQLMutations::statusType( $types ) ), 'resolve' => function ( array $a ) { return $a['status']; } ),
                        'layoutId' => array( 'type' => Type::int(), 'description' => 'The layout changed: the draft (DRAFT, DELETED), the published layout (PUBLISHED).',
                                             'resolve' => function ( array $a ) { return $a['layoutId']; } ),
                        'publishedId' => array( 'type' => Type::int(), 'description' => 'The id of the published layout (null: never published).',
                                                'resolve' => function ( array $a ) { return $a['publishedId']; } ),
                        'layout' => array( 'type' => $extension->draftType( $types ), 'description' => 'The draft; null after a publish or a discard.',
                                           'resolve' => function ( array $a ) { return $a['layout']; } ),
                        'published' => array( 'type' => $extension->layoutType( $types ), 'description' => 'The published layout after a publish or a discard.',
                                              'resolve' => function ( array $a ) { return $a['published']; } ),
                    );
                },
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function blockPayloadType( expGraphQLTypes $types )
    {
        $extension = $this;
        $block = $this->blockType( $types );
        return $types->register( 'LayoutBlockPayload', function () use ( $extension, $types, $block ) {
            return new ObjectType( array(
                'name' => 'LayoutBlockPayload',
                'description' => 'The answer of updateLayoutBlock: the block of the draft as it is now, and the draft.',
                'fields' => function () use ( $extension, $types, $block ) {
                    return array(
                        'status' => array( 'type' => Type::nonNull( expGraphQLMutations::statusType( $types ) ), 'resolve' => function ( array $a ) { return $a['status']; } ),
                        'block' => array( 'type' => $block, 'resolve' => function ( array $a ) { return $a['block']; } ),
                        'layout' => array( 'type' => $extension->draftType( $types ), 'resolve' => function ( array $a ) { return $a['layout']; } ),
                    );
                },
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function previewTokenType( expGraphQLTypes $types )
    {
        return $types->register( 'LayoutPreviewToken', function () {
            return new ObjectType( array(
                'name' => 'LayoutPreviewToken',
                'description' => 'A token to read a layout with layoutPreview(token:) until it expires.',
                'fields' => array(
                    'token' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => function ( array $a ) { return $a['token']; } ),
                    'expires' => array( 'type' => Type::nonNull( Type::string() ), 'description' => 'When it expires, ISO 8601.', 'resolve' => function ( array $a ) { return $a['expires']; } ),
                    'layoutId' => array( 'type' => Type::nonNull( Type::int() ), 'description' => 'The layout it shows now (the draft, else the published layout).',
                                         'resolve' => function ( array $a ) { return $a['layoutId']; } ),
                    'contents' => array( 'type' => Type::nonNull( Type::listOf( Type::nonNull( new ObjectType( array(
                                             'name' => 'PreviewVersion', 'description' => 'A content version a layout preview shows.',
                                             'fields' => array( 'id' => array( 'type' => Type::nonNull( Type::int() ), 'resolve' => function ( array $p ) { return $p['id']; } ),
                                                                'version' => array( 'type' => Type::nonNull( Type::int() ), 'resolve' => function ( array $p ) { return $p['version']; } ) ) ) ) ) ) ),
                                         'resolve' => function ( array $a ) { return $a['contents']; } ),
                ),
            ) );
        } );
    }
}

?>
