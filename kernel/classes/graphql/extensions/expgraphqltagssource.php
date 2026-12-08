<?php
/**
 * Where the tags schema extension (expGraphQLTagsExtension) reads tags from: eztags (eZTagsObject), as plain arrays
 * the types read. A test extends it to answer without a database.
 *
 * A tag: id, parentId, mainTagId, keyword, remoteId, depth, pathString, modified, url (the module address of the tag,
 * tags/view/<keywords>), language (the translation of the keyword), languages.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLTagsSource
{
    /**
     * @return bool eztags is active here
     */
    public function isAvailable()
    {
        return class_exists( 'eZTagsObject' ) && class_exists( 'eZTags' );
    }

    /**
     * @param eZTagsObject $tag
     * @param string|false $language
     * @return array
     */
    public function value( $tag, $language = false )
    {
        $keyword = (string)$tag->getKeyword( $language ? $language : false );
        if ( $keyword === '' )
            $keyword = (string)$tag->getKeyword();
        return array( 'id' => (int)$tag->attribute( 'id' ), 'parentId' => (int)$tag->attribute( 'parent_id' ),
                      'mainTagId' => (int)$tag->attribute( 'main_tag_id' ), 'keyword' => $keyword,
                      'remoteId' => (string)$tag->attribute( 'remote_id' ), 'depth' => (int)$tag->attribute( 'depth' ),
                      'pathString' => (string)$tag->attribute( 'path_string' ), 'modified' => (int)$tag->attribute( 'modified' ),
                      'url' => (string)$tag->getUrl(), 'language' => $language,
                      'languages' => array_values( array_map( 'strval', (array)$tag->getAvailableLanguages() ) ) );
    }

    /**
     * @param array $tags eZTagsObject[]
     * @param string|false $language
     * @return array[]
     */
    protected function values( $tags, $language )
    {
        $values = array();
        foreach ( is_array( $tags ) ? $tags : array() as $tag )
        {
            if ( $tag instanceof eZTagsObject )
                $values[] = $this->value( $tag, $language );
        }
        return $values;
    }

    /**
     * @param int $id
     * @param string|false $language
     * @return array|null
     */
    public function byId( $id, $language = false )
    {
        $tag = (int)$id > 0 ? eZTagsObject::fetch( (int)$id ) : null;
        return $tag instanceof eZTagsObject ? $this->value( $tag, $language ) : null;
    }

    /**
     * @param int[] $ids
     * @param string|false $language
     * @return array id => tag (a batch: parents, main tags)
     */
    public function byIds( array $ids, $language = false )
    {
        $ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
        $answer = array_fill_keys( $ids, null );
        if ( !$ids )
            return $answer;
        foreach ( $this->values( eZTagsObject::fetchList( array( 'id' => array( $ids ) ) ), $language ) as $tag )
            $answer[$tag['id']] = $tag;
        return $answer;
    }

    /**
     * @param string $remoteId
     * @param string|false $language
     * @return array|null
     */
    public function byRemoteId( $remoteId, $language = false )
    {
        $tag = eZTagsObject::fetchByRemoteID( (string)$remoteId );
        return $tag instanceof eZTagsObject ? $this->value( $tag, $language ) : null;
    }

    /**
     * @param string $path the keywords from the top, food/pasta
     * @param string|false $language
     * @return array|null
     */
    public function byPath( $path, $language = false )
    {
        $tag = eZTagsObject::fetchByUrl( trim( (string)$path, '/' ) );
        return $tag instanceof eZTagsObject ? $this->value( $tag, $language ) : null;
    }

    /**
     * @param string $keyword
     * @param string|false $language
     * @return array[] every tag with this keyword
     */
    public function byKeyword( $keyword, $language = false )
    {
        return $this->values( eZTagsObject::fetchByKeyword( (string)$keyword ), $language );
    }

    /**
     * @param int $parentId 0: the top tags
     * @param int $limit
     * @param int $offset
     * @param string|false $language
     * @return array[]
     */
    public function children( $parentId, $limit, $offset, $language = false )
    {
        return $this->values( eZTagsObject::fetchByParentID( (int)$parentId, (int)$offset, (int)$limit ), $language );
    }

    /**
     * @param int $parentId
     * @return int
     */
    public function childrenCount( $parentId )
    {
        return (int)eZTagsObject::childrenCountByParentID( (int)$parentId );
    }

    /**
     * @param int $mainTagId
     * @param string|false $language
     * @return array[]
     */
    public function synonyms( $mainTagId, $language = false )
    {
        return $this->values( eZTagsObject::fetchSynonyms( (int)$mainTagId ), $language );
    }

    /**
     * @param eZContentObjectAttribute $field an eztags field
     * @return array[] its tags, in the translation of the field
     */
    public function tagsOfField( eZContentObjectAttribute $field )
    {
        $tags = $field->hasContent() ? $field->content() : null;
        return is_object( $tags ) ? $this->values( $tags->tags(), $field->attribute( 'language_code' ) ) : array();
    }

    /**
     * The tags of the content below a node, each with how many objects use it: what eztags' template operator
     * eztagscloud() lists (the same query: published objects at their main node, the current version, visible nodes,
     * the content languages, as the current user may read them; the node itself left out).
     *
     * @param int $parentNodeId
     * @param string $classIdentifier '' for every class
     * @param string $sortBy keyword, keyword_desc, count or count_desc
     * @param int $limit
     * @param int $offset
     * @param string|false $language
     * @return array[] each array( 'tag' => a tag, 'count' => int ), in the order asked for
     */
    public function cloud( $parentNodeId, $classIdentifier, $sortBy, $limit, $offset, $language = false )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$parentNodeId );
        if ( !$node instanceof eZContentObjectTreeNode )
            return array();
        $db = eZDB::instance();
        $classSQL = '';
        if ( $classIdentifier !== '' )
        {
            $classId = eZContentObjectTreeNode::classIDByIdentifier( $classIdentifier );
            if ( !$classId )
                return array();
            $classSQL = 'AND ezcontentobject.contentclass_id = ' . (int)$classId;
        }
        $orders = array( 'keyword' => 'eztags.keyword ASC', 'keyword_desc' => 'eztags.keyword DESC',
                         'count' => 'keyword_count ASC', 'count_desc' => 'keyword_count DESC' );
        $orderBy = isset( $orders[$sortBy] ) ? $orders[$sortBy] : $orders['keyword'];
        $limitation = false;
        $permission = eZContentObjectTreeNode::createPermissionCheckingSQL( eZContentObjectTreeNode::getLimitationList( $limitation ) );
        $rows = $db->arrayQuery( "SELECT eztags.id, eztags.keyword, COUNT(DISTINCT ezcontentobject.id) AS keyword_count
                                  FROM eztags_attribute_link
                                  LEFT JOIN ezcontentobject_attribute
                                      ON eztags_attribute_link.objectattribute_id = ezcontentobject_attribute.id
                                      AND eztags_attribute_link.objectattribute_version = ezcontentobject_attribute.version
                                  LEFT JOIN ezcontentobject
                                      ON ezcontentobject_attribute.contentobject_id = ezcontentobject.id
                                  LEFT JOIN ezcontentobject_tree
                                      ON ezcontentobject_attribute.contentobject_id = ezcontentobject_tree.contentobject_id
                                  LEFT JOIN eztags
                                      ON eztags.id = eztags_attribute_link.keyword_id
                                  LEFT JOIN eztags_keyword
                                      ON eztags.id = eztags_keyword.keyword_id
                                  $permission[from]
                                  WHERE " . eZContentLanguage::languagesSQLFilter( 'eztags' ) . "
                                      AND " . eZContentLanguage::sqlFilter( 'eztags_keyword', 'eztags' ) . "
                                      AND ezcontentobject.status = " . eZContentObject::STATUS_PUBLISHED . "
                                      AND ezcontentobject_attribute.version = ezcontentobject.current_version
                                      AND ezcontentobject_tree.main_node_id = ezcontentobject_tree.node_id
                                      AND ezcontentobject_tree.path_string LIKE '" . $db->escapeString( $node->attribute( 'path_string' ) ) . "%'
                                      AND ezcontentobject_tree.node_id != " . (int)$node->attribute( 'node_id' ) . "
                                      $classSQL
                                      " . eZContentObjectTreeNode::createShowInvisibleSQLString( true, false ) . "
                                      $permission[where]
                                      AND " . eZContentLanguage::languagesSQLFilter( 'ezcontentobject' ) . "
                                      AND " . eZContentLanguage::languagesSQLFilter( 'ezcontentobject_attribute', 'language_id' ) . "
                                  GROUP BY eztags.id, eztags.keyword
                                  ORDER BY $orderBy", array( 'limit' => (int)$limit, 'offset' => (int)$offset ) );
        $counts = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $counts[(int)$row['id']] = (int)$row['keyword_count'];
        $tags = $this->byIds( array_keys( $counts ), $language );
        $cloud = array();
        foreach ( $counts as $id => $count )
        {
            if ( isset( $tags[$id] ) )
                $cloud[] = array( 'tag' => $tags[$id], 'count' => $count );
        }
        return $cloud;
    }

    /**
     * @param eZUser|null $user
     * @return bool the user may read tags (the policy tags/read)
     */
    public function mayRead( $user )
    {
        if ( !$user instanceof eZUser )
            return false;
        $access = $user->hasAccessTo( 'tags', 'read' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }
}

?>
