<?php
/**
 * The set community (doc/eng-us/headless/community.md): comments on content, reviews of products with their stars, and
 * the results of polls (the classes of expservices.ini [Community]: comment, review, poll by default).
 *
 *   GET  /api/content/v1/community/comments                    communityCommentsList      the comments below a node
 *   POST /api/content/v1/community/comments                    communityCommentsAdd       comment on a node
 *   POST /api/content/v1/community/comments/{nodeId}/moderate  communityCommentsModerate  hide or reveal a comment or review
 *   GET  /api/content/v1/community/reviews                     communityReviewsList       the reviews of a product with the stars
 *   POST /api/content/v1/community/reviews                     communityReviewsAdd        review a product (rating 1 to 5)
 *   GET  /api/content/v1/community/polls/{nodeId}/results      communityPollsResults      the votes per choice
 *
 * Comments and reviews are content objects below the node they belong to: reading follows content/read (a hidden
 * comment is gone for those who do not see hidden nodes), writing needs content/create of the class below the node
 * (canCreateClassList(), anonymous users when their role has it), moderating content/hide. A vote on a poll is a
 * submission of the poll's form: the set forms (forms.submit), not a second shape here.
 *
 * Needs the extension expservices (expCommunityBase, expCommerceExport), shipped with the kernel.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiCommunityOperations implements expApiOperationProvider
{
    /** The datatypes a comment or review takes from the API */
    const TEXT_TYPES = array( 'ezstring', 'eztext', 'ezboolean', 'ezinteger', 'ezfloat', 'ezemail', 'ezxmltext' );

    public function set()
    {
        return 'community';
    }

    public function description()
    {
        return 'Comments, reviews with stars, and poll results.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expCommunityBase' ) && class_exists( 'expCommerceExport' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $entries = array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommunityEntry' ) );
        return array(
            'CommunityEntry' => array( 'type' => 'object', 'required' => array( 'nodeId', 'objectId', 'name', 'author', 'mine', 'hidden', 'published', 'fields' ),
                                       'properties' => array( 'nodeId' => $int, 'objectId' => $int, 'name' => $string,
                                                              'author' => array( 'type' => 'string', 'description' => 'The name of the user who wrote it (the anonymous user\'s for a guest).' ),
                                                              'mine' => array( 'type' => 'boolean', 'description' => 'The requester wrote it (signed in).' ),
                                                              'hidden' => array( 'type' => 'boolean', 'description' => 'Hidden by a moderator (shown to those who see hidden nodes).' ),
                                                              'published' => $nullableString,
                                                              'fields' => array( 'type' => 'object', 'description' => 'The text fields by attribute identifier (subject, author, message, rating ...).' ) ) ),
            'CommunityEntries' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                         'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int, 'items' => $entries ) ),
            'CommunityStars' => array( 'type' => 'object', 'required' => array( 'average', 'count', 'stars' ),
                                       'properties' => array( 'average' => array( 'type' => array( 'number', 'null' ) ), 'count' => $int,
                                                              'stars' => array( 'type' => 'array', 'description' => 'The number of reviews with 1, 2, 3, 4 and 5 stars.',
                                                                                'items' => array( 'type' => 'integer' ) ) ) ),
            'CommunityReviews' => array( 'type' => 'object', 'required' => array( 'summary', 'items' ),
                                         'properties' => array( 'summary' => array( '$ref' => '#/components/schemas/CommunityStars' ), 'items' => $entries ) ),
            'CommunityChoice' => array( 'type' => 'object', 'required' => array( 'id', 'value', 'votes', 'percent' ),
                                        'properties' => array( 'id' => $int, 'value' => $string, 'votes' => $int, 'percent' => array( 'type' => 'number' ) ) ),
            'CommunityPollResults' => array( 'type' => 'object', 'required' => array( 'nodeId', 'question', 'total', 'choices' ),
                                             'properties' => array( 'nodeId' => $int, 'question' => $string, 'total' => $int,
                                                                    'choices' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/CommunityChoice' ) ) ) ),
        );
    }

    public function operations()
    {
        $nodeId = array( 'type' => 'integer', 'minimum' => 1 );
        $fields = array( 'type' => 'object', 'description' => 'Attribute identifier => text (the text fields of the class: subject, author, message ...).' );
        $entry = array( '$ref' => '#/components/schemas/CommunityEntry' );
        return array(
            array( 'id' => 'community.comments.list', 'http' => array( 'GET', '/comments' ), 'summary' => 'The comments below a node, oldest or newest first.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => $nodeId, 'order' => array( 'type' => 'string', 'enum' => array( 'oldest', 'newest' ), 'default' => 'oldest' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/CommunityEntries' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'comments' ) ),
            array( 'id' => 'community.comments.add', 'kind' => 'mutation', 'http' => array( 'POST', '/comments' ), 'summary' => 'Comments on a node, as the requester (anonymous when the anonymous role may).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId', 'fields' ), 'properties' => array( 'nodeId' => $nodeId, 'fields' => $fields ) ),
                   'output' => $entry, 'policy' => array( 'content', 'create' ), 'handler' => array( __CLASS__, 'addComment' ) ),
            array( 'id' => 'community.comments.moderate', 'kind' => 'mutation', 'http' => array( 'POST', '/comments/{nodeId}/moderate' ),
                   'summary' => 'Hides or reveals a comment or a review (moderation).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId', 'action' ), 'properties' => array(
                       'nodeId' => $nodeId, 'action' => array( 'type' => 'string', 'enum' => array( 'hide', 'reveal' ) ) ) ),
                   'output' => $entry, 'policy' => array( 'content', 'hide' ), 'internal' => true, 'handler' => array( __CLASS__, 'moderate' ) ),
            array( 'id' => 'community.reviews.list', 'http' => array( 'GET', '/reviews' ), 'summary' => 'The reviews of a product, newest first, with the average and the stars.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => $nodeId, 'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/CommunityReviews' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'reviews' ) ),
            array( 'id' => 'community.reviews.add', 'kind' => 'mutation', 'http' => array( 'POST', '/reviews' ), 'summary' => 'Reviews a product: the fields of the review class, rating 1 to 5.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId', 'fields' ), 'properties' => array( 'nodeId' => $nodeId, 'fields' => $fields ) ),
                   'output' => $entry, 'policy' => array( 'content', 'create' ), 'handler' => array( __CLASS__, 'addReview' ) ),
            array( 'id' => 'community.polls.results', 'http' => array( 'GET', '/polls/{nodeId}/results' ), 'summary' => 'The votes of a poll per choice; vote with forms.submit.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array( 'nodeId' => $nodeId ) ),
                   'output' => array( '$ref' => '#/components/schemas/CommunityPollResults' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'pollResults' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * The stars of review entries (pure).
     *
     * @param array[] $entries with fields.rating
     * @return array average, count, stars (1 to 5)
     */
    public static function stars( array $entries )
    {
        $stars = array( 0, 0, 0, 0, 0 );
        $sum = 0;
        $n = 0;
        foreach ( $entries as $entry )
        {
            $rating = isset( $entry['fields']['rating'] ) ? (int)$entry['fields']['rating'] : 0;
            if ( $rating >= 1 && $rating <= 5 )
            {
                $stars[$rating - 1]++;
                $sum += $rating;
                $n++;
            }
        }
        return array( 'average' => $n ? round( $sum / $n, 2 ) : null, 'count' => $n, 'stars' => $stars );
    }

    /**
     * The attribute values to store (pure): only text fields of the class, as strings; rich text as paragraphs.
     *
     * @param array $given identifier => value
     * @param array $types identifier => datatype of the class's text fields
     * @return array( values, errors: list of field, message )
     */
    public static function values( array $given, array $types )
    {
        $values = array();
        $errors = array();
        foreach ( $given as $id => $value )
        {
            $id = (string)$id;
            if ( !isset( $types[$id] ) )
            {
                $errors[] = array( 'field' => $id, 'message' => 'Not a text field of the class (' . implode( ', ', array_keys( $types ) ) . ').' );
                continue;
            }
            if ( !is_scalar( $value ) )
            {
                $errors[] = array( 'field' => $id, 'message' => 'Text, a number or a boolean.' );
                continue;
            }
            $text = $types[$id] === 'ezboolean' ? ( $value && $value !== 'false' && $value !== '0' ? '1' : '0' ) : trim( (string)$value );
            if ( mb_strlen( $text ) > 65000 )
            {
                $errors[] = array( 'field' => $id, 'message' => 'Too long.' );
                continue;
            }
            if ( $types[$id] === 'ezxmltext' )
            {
                $paragraphs = array();
                foreach ( preg_split( '/\R{2,}/', $text ) as $p )
                    if ( trim( $p ) !== '' )
                        $paragraphs[] = '<paragraph>' . htmlspecialchars( trim( $p ), ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</paragraph>';
                $text = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">'
                      . implode( '', $paragraphs ) . '</section>';
            }
            $values[$id] = $text;
        }
        return array( $values, $errors );
    }

    // ------------------------------------------------------------------ handlers

    protected static function readable( $nodeId )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            throw new expApiProblem( 404, 'There is no node ' . (int)$nodeId . '.' );
        return $node;
    }

    protected static function entry( eZContentObjectTreeNode $node, expApiOperationCall $call )
    {
        $item = expCommerceExport::contentItem( $node );
        $fields = array();
        $map = (array)$node->attribute( 'data_map' );
        // graphql.ini HiddenFieldList[], HiddenDatatypeList[] and the e-mail rule: an anonymous reader never gets the
        // address of a commenter (expApiOperationCall::showsField())
        $shown = function ( $id ) use ( $map, $call ) { return !isset( $map[$id] ) || $call->showsField( $map[$id] ); };
        foreach ( (array)$item['fields'] as $id => $value )
            if ( $shown( $id ) )
                $fields[(string)$id] = (string)$value;
        foreach ( $map as $id => $attribute )
            if ( $attribute->attribute( 'data_type_string' ) === 'ezxmltext' && $attribute->hasContent() && $shown( $id ) )
                $fields[(string)$id] = trim( strip_tags( str_replace( '</paragraph>', "\n\n", (string)$attribute->attribute( 'data_text' ) ) ) );
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        return array( 'nodeId' => (int)$item['node_id'], 'objectId' => (int)$item['object_id'], 'name' => (string)$item['name'], 'author' => (string)$item['owner_name'],
                      'mine' => !$call->user->isAnonymous() && (int)$item['owner_id'] === $userId, 'hidden' => (bool)$item['is_hidden'], 'published' => $item['published'],
                      'fields' => $fields ? $fields : new stdClass() );
    }

    protected static function textTypes( $classIdentifier )
    {
        $class = eZContentClass::fetchByIdentifier( $classIdentifier );
        if ( !$class )
            throw new expApiProblem( 404, "This site has no class $classIdentifier (expservices.ini [Community]).", 'no_class' );
        $types = array();
        foreach ( $class->fetchAttributes() as $attribute )
            if ( in_array( $attribute->attribute( 'data_type_string' ), self::TEXT_TYPES, true ) )
                $types[(string)$attribute->attribute( 'identifier' )] = (string)$attribute->attribute( 'data_type_string' );
        return array( $class, $types );
    }

    protected static function create( eZContentObjectTreeNode $parent, $classIdentifier, array $given, expApiOperationCall $call )
    {
        list( $class, $types ) = self::textTypes( $classIdentifier );
        $allowed = false;
        foreach ( (array)$parent->canCreateClassList( true ) as $creatable )
            if ( (int)( is_object( $creatable ) ? $creatable->attribute( 'id' ) : $creatable['id'] ) === (int)$class->attribute( 'id' ) )
                $allowed = true;
        if ( !$allowed )
            throw new expApiProblem( 403, "This user may not create a $classIdentifier here.", 'forbidden' );
        list( $values, $errors ) = self::values( $given, $types );
        if ( $errors || !$values )
            throw new expApiProblem( 422, $errors ? 'Some fields were refused.' : 'Send at least one field.', 'invalid', $errors ? array( 'errors' => $errors ) : array() );
        // the REST entry point does not set the module paths the publish operation is looked up in
        if ( !eZModule::globalPathList() )
            eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => (int)$parent->attribute( 'node_id' ), 'class_identifier' => $classIdentifier,
                                                                    'creator_id' => (int)$call->user->attribute( 'contentobject_id' ), 'attributes' => $values ) );
        if ( !$object instanceof eZContentObject || !$object->attribute( 'main_node_id' ) )
            throw new expApiProblem( 422, "The $classIdentifier could not be published.", 'invalid' );
        return self::entry( eZContentObjectTreeNode::fetch( (int)$object->attribute( 'main_node_id' ) ), $call );
    }

    protected static function children( eZContentObjectTreeNode $parent, $class, $newestFirst, $limit, $offset )
    {
        $params = array( 'ClassFilterType' => 'include', 'ClassFilterArray' => array( $class ), 'Depth' => 1, 'DepthOperator' => 'eq',
                         'SortBy' => array( array( 'published', !$newestFirst ), array( 'node_id', !$newestFirst ) ) );
        return array( (array)eZContentObjectTreeNode::subTreeByNodeID( $params + array( 'Limit' => $limit, 'Offset' => $offset ), (int)$parent->attribute( 'node_id' ) ),
                      (int)eZContentObjectTreeNode::subTreeCountByNodeID( $params, (int)$parent->attribute( 'node_id' ) ) );
    }

    public static function comments( array $input, expApiOperationCall $call )
    {
        $parent = self::readable( $input['nodeId'] );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 25;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        list( $nodes, $total ) = self::children( $parent, expCommunityBase::classOf( 'comment' ), isset( $input['order'] ) && $input['order'] === 'newest', $limit, $offset );
        $call->addTags( array( 'pl' . (int)$parent->attribute( 'node_id' ) ) );
        $items = array();
        foreach ( $nodes as $node )
            $items[] = self::entry( $node, $call );
        return array( 'total' => $total, 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }

    public static function addComment( array $input, expApiOperationCall $call )
    {
        return self::create( self::readable( $input['nodeId'] ), expCommunityBase::classOf( 'comment' ), is_array( $input['fields'] ) ? $input['fields'] : array(), $call );
    }

    public static function moderate( array $input, expApiOperationCall $call )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$input['nodeId'] );
        $classes = array( expCommunityBase::classOf( 'comment' ), expCommunityBase::classOf( 'review' ) );
        if ( !$node instanceof eZContentObjectTreeNode || !in_array( (string)$node->attribute( 'class_identifier' ), $classes, true ) || !$node->canRead() )
            throw new expApiProblem( 404, 'There is no comment or review at node ' . (int)$input['nodeId'] . '.' );
        if ( !$node->canHide() )
            throw new expApiProblem( 403, 'This user may not hide it.', 'forbidden' );
        if ( $input['action'] === 'hide' )
            eZContentObjectTreeNode::hideSubTree( $node );
        else
            eZContentObjectTreeNode::unhideSubTree( $node );
        return self::entry( eZContentObjectTreeNode::fetch( (int)$node->attribute( 'node_id' ) ), $call );
    }

    public static function reviews( array $input, expApiOperationCall $call )
    {
        $product = self::readable( $input['nodeId'] );
        list( $all ) = self::children( $product, expCommunityBase::classOf( 'review' ), true, 1000, 0 );
        $entries = array();
        foreach ( $all as $node )
            $entries[] = self::entry( $node, $call );
        $call->addTags( array( 'pl' . (int)$product->attribute( 'node_id' ) ) );
        return array( 'summary' => self::stars( json_decode( json_encode( $entries ), true ) ),
                      'items' => array_slice( $entries, 0, isset( $input['limit'] ) ? (int)$input['limit'] : 25 ) );
    }

    public static function addReview( array $input, expApiOperationCall $call )
    {
        $fields = is_array( $input['fields'] ) ? $input['fields'] : array();
        if ( isset( $fields['rating'] ) && ( !is_numeric( $fields['rating'] ) || (int)$fields['rating'] < 1 || (int)$fields['rating'] > 5 ) )
            throw new expApiProblem( 422, 'The rating is 1 to 5.', 'invalid', array( 'errors' => array( array( 'field' => 'rating', 'message' => 'The rating is 1 to 5.' ) ) ) );
        return self::create( self::readable( $input['nodeId'] ), expCommunityBase::classOf( 'review' ), $fields, $call );
    }

    public static function pollResults( array $input, expApiOperationCall $call )
    {
        $node = self::readable( $input['nodeId'] );
        $option = null;
        if ( (string)$node->attribute( 'class_identifier' ) === expCommunityBase::classOf( 'poll' ) )
            foreach ( $node->attribute( 'object' )->currentVersion()->contentObjectAttributes() as $attribute )
                if ( $attribute->attribute( 'data_type_string' ) === 'ezoption' && $attribute->contentClassAttributeIsInformationCollector() )
                    $option = $attribute;
        if ( !$option )
            throw new expApiProblem( 404, 'There is no poll at node ' . (int)$input['nodeId'] . '.' );
        $counts = eZInformationCollection::fetchCountList( $option->attribute( 'id' ) );
        $total = array_sum( array_map( 'intval', (array)$counts ) );
        $choices = array();
        foreach ( (array)$option->content()->attribute( 'option_list' ) as $choice )
        {
            $votes = isset( $counts[$choice['id']] ) ? (int)$counts[$choice['id']] : 0;
            $choices[] = array( 'id' => (int)$choice['id'], 'value' => (string)$choice['value'], 'votes' => $votes, 'percent' => $total ? round( $votes * 100 / $total, 1 ) : 0.0 );
        }
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'question' => (string)$option->content()->attribute( 'name' ), 'total' => $total, 'choices' => $choices );
    }
}

?>
