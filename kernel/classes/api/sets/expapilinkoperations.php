<?php
/**
 * The set links (doc/eng-us/headless/links.md): the external links of the content (eZURL, the list of Setup > URL
 * management) for an editor's link report: which addresses are broken, never checked or fine, and where they are used.
 *
 *   GET   /api/content/v1/links        linksList       links of published content: valid, never checked, by text
 *   GET   /api/content/v1/links/{id}   linksGet        one link and the content that uses it
 *   PATCH /api/content/v1/links/{id}   linksSetValid   marks a link valid or invalid, as the URL management does
 *
 * Only for the policy url/* (the URL management), never a public request. A use of a link names its content only when
 * the requester may read that content; the others are counted (hiddenUsages). The link check of the cronjob
 * linkcheck.php keeps valid and lastChecked up to date; setValid does what the list's "Set valid" and "Set invalid" do.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiLinkOperations implements expApiOperationProvider
{
    /** The sort orders of linksList (eZURL::listOrderSQL()) */
    const SORTS = array( 'address', 'checked', 'modified', 'id' );

    /** The most uses linksGet lists */
    const USAGE_LIMIT = 100;

    public function set()
    {
        return 'links';
    }

    public function description()
    {
        return 'The external links of the content: broken, never checked or fine, and the content that uses each.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'eZURL' ) && class_exists( 'eZURLObjectLink' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $link = array(
            'id' => $int, 'url' => array( 'type' => 'string' ),
            'valid' => array( 'type' => 'boolean', 'description' => 'false: the link check (or an editor) found it broken.' ),
            'lastChecked' => $nullableString + array( 'description' => 'ISO 8601; null: never checked.' ),
            'modified' => $nullableString + array( 'description' => 'ISO 8601: the last change of the address or its state.' ),
        );
        return array(
            'LinksLink' => array( 'type' => 'object', 'required' => array_keys( $link ), 'properties' => $link ),
            'LinksList' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                  'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                         'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/LinksLink' ) ) ) ),
            'LinksUsage' => array( 'type' => 'object', 'required' => array( 'contentId', 'version', 'name', 'nodeId', 'urlAlias' ),
                                   'properties' => array( 'contentId' => $int, 'version' => $int, 'name' => array( 'type' => 'string' ),
                                                          'nodeId' => array( 'type' => array( 'integer', 'null' ) ), 'urlAlias' => $nullableString ) ),
            'LinksDetail' => array( 'type' => 'object', 'required' => array_merge( array_keys( $link ), array( 'usages', 'hiddenUsages' ) ),
                                    'properties' => $link + array(
                                        'usages' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/LinksUsage' ),
                                                           'description' => 'Published versions that link to it, of content the requester may read.' ),
                                        'hiddenUsages' => array( 'type' => 'integer', 'description' => 'Uses in content the requester may not read.' ) ) ),
        );
    }

    public function operations()
    {
        $id = array( 'type' => 'integer', 'minimum' => 1 );
        $common = array( 'policy' => array( 'url', '*' ), 'internal' => true );
        return array(
            array( 'id' => 'links.list', 'http' => array( 'GET', '' ), 'summary' => 'The external links of published content, by state and text.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'valid' => array( 'type' => 'boolean', 'description' => 'true: only valid links; false: only broken ones.' ),
                       'checked' => array( 'type' => 'string', 'enum' => array( 'never', 'checked' ), 'description' => 'never: links the link check has not seen yet.' ),
                       'q' => array( 'type' => 'string', 'maxLength' => 200, 'description' => 'Text the address contains (any case).' ),
                       'sort' => array( 'type' => 'string', 'enum' => self::SORTS, 'default' => 'address' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 50 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/LinksList' ),
                   'problems' => array( 400 => array( 'bad_request' ), 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'listLinks' ) ) + $common,
            array( 'id' => 'links.get', 'http' => array( 'GET', '/{id}' ), 'summary' => 'One link and the content that uses it.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array( 'id' => $id ) ),
                   'output' => array( '$ref' => '#/components/schemas/LinksDetail' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'get' ) ) + $common,
            array( 'id' => 'links.setValid', 'kind' => 'mutation', 'http' => array( 'PATCH', '/{id}' ),
                   'summary' => 'Marks a link valid or invalid, as "Set valid" and "Set invalid" of the URL management do.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id', 'valid' ), 'properties' => array(
                       'id' => $id, 'valid' => array( 'type' => 'boolean' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/LinksLink' ), 'scope' => 'edit',
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'setValid' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ shapes (pure)

    /**
     * @param array $row a row of ezurl (id, url, is_valid, last_checked, modified)
     * @return array a LinksLink
     */
    public static function linkShape( array $row )
    {
        $time = function ( $value ) { return (int)$value > 0 ? gmdate( 'c', (int)$value ) : null; };
        return array( 'id' => (int)$row['id'], 'url' => (string)$row['url'], 'valid' => (bool)(int)$row['is_valid'],
                      'lastChecked' => $time( isset( $row['last_checked'] ) ? $row['last_checked'] : 0 ),
                      'modified' => $time( isset( $row['modified'] ) ? $row['modified'] : 0 ) );
    }

    /**
     * @param array $input the validated input of links.list
     * @return array the eZURL::fetchList() parameters (pure), always only links of published content
     */
    public static function listParameters( array $input )
    {
        $parameters = array( 'only_published' => true, 'as_object' => false,
                             'sort' => isset( $input['sort'] ) && in_array( $input['sort'], self::SORTS, true ) ? $input['sort'] : 'address' );
        if ( isset( $input['valid'] ) )
            $parameters['is_valid'] = (bool)$input['valid'];
        if ( isset( $input['checked'] ) )
            $parameters['last_checked'] = (string)$input['checked'];
        if ( isset( $input['q'] ) && trim( (string)$input['q'] ) !== '' )
            $parameters['search'] = trim( (string)$input['q'] );
        return $parameters;
    }

    // ------------------------------------------------------------------ handlers

    public static function listLinks( array $input, expApiOperationCall $call )
    {
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 50;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $parameters = self::listParameters( $input );
        $total = (int)eZURL::fetchListCount( $parameters );
        $items = array();
        foreach ( (array)eZURL::fetchList( $parameters + array( 'offset' => $offset, 'limit' => $limit ) ) as $row )
            $items[] = self::linkShape( $row instanceof eZURL ? self::row( $row ) : (array)$row );
        return array( 'total' => $total, 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        $url = self::fetch( $input['id'] );
        $answer = self::linkShape( self::row( $url ) ) + array( 'usages' => array(), 'hiddenUsages' => 0 );
        foreach ( (array)eZURLObjectLink::fetchObjectVersionList( (int)$input['id'], array( 'offset' => 0, 'length' => self::USAGE_LIMIT ) ) as $version )
        {
            if ( !$version instanceof eZContentObjectVersion || (int)$version->attribute( 'status' ) !== eZContentObjectVersion::STATUS_PUBLISHED )
                continue;
            $object = $version->contentObject();
            if ( !$object instanceof eZContentObject || !$object->canRead() )
            {
                $answer['hiddenUsages']++;
                continue;
            }
            $node = $object->mainNode();
            $answer['usages'][] = array( 'contentId' => (int)$object->attribute( 'id' ), 'version' => (int)$version->attribute( 'version' ),
                                         'name' => (string)$object->attribute( 'name' ),
                                         'nodeId' => $node instanceof eZContentObjectTreeNode ? (int)$node->attribute( 'node_id' ) : null,
                                         'urlAlias' => $node instanceof eZContentObjectTreeNode ? ltrim( (string)$node->attribute( 'url_alias' ), '/' ) : null );
        }
        return $answer;
    }

    public static function setValid( array $input, expApiOperationCall $call )
    {
        self::fetch( $input['id'] );
        eZURL::setIsValid( (int)$input['id'], !empty( $input['valid'] ) );
        return self::linkShape( self::row( self::fetch( $input['id'] ) ) );
    }

    /**
     * @return eZURL
     * @throws expApiProblem 404
     */
    protected static function fetch( $id )
    {
        $url = eZURL::fetch( (int)$id );
        if ( !$url instanceof eZURL )
            throw new expApiProblem( 404, 'There is no link ' . (int)$id . '.' );
        return $url;
    }

    protected static function row( eZURL $url )
    {
        return array( 'id' => $url->attribute( 'id' ), 'url' => $url->attribute( 'url' ), 'is_valid' => $url->attribute( 'is_valid' ),
                      'last_checked' => $url->attribute( 'last_checked' ), 'modified' => $url->attribute( 'modified' ) );
    }
}

?>
