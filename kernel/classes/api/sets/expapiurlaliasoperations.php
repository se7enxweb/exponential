<?php
/**
 * The set urlaliases (doc/eng-us/headless/url-aliases.md): the addresses of a node (generated per language and custom
 * aliases) and the URL wildcards, read and managed as the URL alias pages of the administration manage them.
 *
 *   GET    /api/content/v1/urlaliases/nodes/{nodeId}                urlaliasesNode              generated and custom aliases
 *   POST   /api/content/v1/urlaliases/nodes/{nodeId}/aliases        urlaliasesNodeAdd           adds a custom alias
 *   DELETE /api/content/v1/urlaliases/nodes/{nodeId}/aliases/{key}  urlaliasesNodeRemove        removes one custom alias
 *   GET    /api/content/v1/urlaliases/wildcards                     urlaliasesWildcards         wildcards by text and kind
 *   POST   /api/content/v1/urlaliases/wildcards                     urlaliasesWildcardsAdd      creates a wildcard
 *   DELETE /api/content/v1/urlaliases/wildcards/{id}                urlaliasesWildcardsRemove   removes one wildcard
 *
 * The changes run through the code of the pages themselves (Exponential\View\Kernel\Content\Urlalias::addAlias(),
 * removeAliases(), audit(); UrlaliasWildcard::createWildcard(), removeWildcards(), audit()): the same cleanup of the
 * text, the same caches cleared, the same audit event content.urlalias.change. "Remove all" is not offered: it stays a
 * button of the administration. Policy content/urltranslator, never a public request.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Exponential\View\Kernel\Content\Urlalias;
use Exponential\View\Kernel\Content\UrlaliasWildcard;

class expApiUrlAliasOperations implements expApiOperationProvider
{
    /** wildcard kinds as the wildcard page filters them (UrlaliasWildcard::typeOfKind()) */
    const KINDS = array( 'all', 'redirect', 'direct' );

    /** the key of a custom alias, as the page's checkboxes carry it: <parent>.<text md5>.<locale> */
    const KEY_PATTERN = '^[0-9]+\.[a-fA-F0-9]{32}\.[a-zA-Z0-9-]+$';

    public function set()
    {
        return 'urlaliases';
    }

    public function description()
    {
        return 'The addresses of a node (generated and custom aliases) and the URL wildcards, read and managed as the URL alias pages manage them.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'eZURLAliasML' ) && class_exists( 'eZURLWildcard' ) && class_exists( Urlalias::class ) && class_exists( UrlaliasWildcard::class );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        $bool = array( 'type' => 'boolean' );
        $list = function ( $name ) { return array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/' . $name ) ); };
        return array(
            'UrlaliasesName' => array( 'type' => 'object', 'required' => array( 'path', 'language' ),
                                       'properties' => array( 'path' => array( 'type' => 'string', 'description' => 'Without a leading /.' ),
                                                              'language' => $string ) ),
            'UrlaliasesAlias' => array( 'type' => 'object', 'required' => array( 'key', 'path', 'language', 'redirects' ),
                                        'properties' => array( 'key' => array( 'type' => 'string', 'description' => 'What urlaliases.node.remove takes.' ),
                                                               'path' => $string, 'language' => $string,
                                                               'redirects' => array( 'type' => 'boolean', 'description' => 'The alias redirects to the node\'s address instead of showing it.' ) ) ),
            'UrlaliasesNode' => array( 'type' => 'object', 'required' => array( 'nodeId', 'names', 'total', 'offset', 'limit', 'aliases' ),
                                       'properties' => array( 'nodeId' => $int, 'names' => $list( 'UrlaliasesName' ),
                                                              'total' => array( 'type' => 'integer', 'description' => 'The number of custom aliases.' ),
                                                              'offset' => $int, 'limit' => $int, 'aliases' => $list( 'UrlaliasesAlias' ) ) ),
            'UrlaliasesAdded' => array( 'type' => 'object', 'required' => array( 'nodeId', 'path', 'cleanedFrom' ),
                                        'properties' => array( 'nodeId' => $int, 'path' => $string,
                                                               'cleanedFrom' => array( 'type' => array( 'string', 'null' ), 'description' => 'The text asked for, when the cleanup changed it.' ) ) ),
            'UrlaliasesRemoved' => array( 'type' => 'object', 'required' => array( 'removed' ), 'properties' => array( 'removed' => $bool ) ),
            'UrlaliasesWildcard' => array( 'type' => 'object', 'required' => array( 'id', 'source', 'destination', 'kind', 'temporary' ),
                                           'properties' => array( 'id' => $int, 'source' => array( 'type' => 'string', 'description' => '* is any text.' ),
                                                                  'destination' => array( 'type' => 'string', 'description' => '{n} is the text of the n-th *.' ),
                                                                  'kind' => array( 'type' => 'string', 'enum' => array( 'redirect', 'direct' ) ),
                                                                  'temporary' => array( 'type' => 'boolean', 'description' => 'A redirect with 302 instead of 301.' ) ) ),
            'UrlaliasesWildcards' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                            'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int, 'items' => $list( 'UrlaliasesWildcard' ) ) ),
        );
    }

    public function operations()
    {
        $nodeId = array( 'type' => 'integer', 'minimum' => 1 );
        $common = array( 'policy' => array( 'content', 'urltranslator' ), 'internal' => true );
        $write = array( 'kind' => 'mutation', 'scope' => 'edit' );
        return array(
            array( 'id' => 'urlaliases.node', 'http' => array( 'GET', '/nodes/{nodeId}' ),
                   'summary' => 'The addresses of a node: the generated one per language and its custom aliases, paged.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => $nodeId,
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/UrlaliasesNode' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'node' ) ) + $common,
            array( 'id' => 'urlaliases.node.add', 'http' => array( 'POST', '/nodes/{nodeId}/aliases' ),
                   'summary' => 'Adds a custom alias to a node, as the URL alias page does; the text is cleaned up the same way.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId', 'alias', 'language' ), 'properties' => array(
                       'nodeId' => $nodeId,
                       'alias' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 1000 ),
                       'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{2,3}-[A-Z]{2}$', 'description' => 'A locale, e.g. eng-US.' ),
                       'atRoot' => array( 'type' => 'boolean', 'default' => false, 'description' => 'Place the alias at the top instead of below the node\'s parent.' ),
                       'redirects' => array( 'type' => 'boolean', 'default' => false ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/UrlaliasesAdded' ),
                   'problems' => array( 400 => array( 'invalid_language' ), 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'alias_taken' ) ),
                   'handler' => array( __CLASS__, 'addAlias' ) ) + $write + $common,
            array( 'id' => 'urlaliases.node.remove', 'http' => array( 'DELETE', '/nodes/{nodeId}/aliases/{key}' ),
                   'summary' => 'Removes one custom alias of a node.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId', 'key' ), 'properties' => array(
                       'nodeId' => $nodeId, 'key' => array( 'type' => 'string', 'pattern' => self::KEY_PATTERN ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/UrlaliasesRemoved' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'removeAlias' ) ) + $write + $common,
            array( 'id' => 'urlaliases.wildcards', 'http' => array( 'GET', '/wildcards' ), 'summary' => 'The URL wildcards, by text and kind, as the wildcard page lists them.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'q' => array( 'type' => 'string', 'maxLength' => 200, 'description' => 'Text the pattern or the destination contains.' ),
                       'kind' => array( 'type' => 'string', 'enum' => self::KINDS, 'default' => 'all' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/UrlaliasesWildcards' ),
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'wildcards' ) ) + $common,
            array( 'id' => 'urlaliases.wildcards.add', 'http' => array( 'POST', '/wildcards' ),
                   'summary' => 'Creates a wildcard, as the wildcard page does: every {n} of the destination needs its n-th * in the pattern.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'source', 'destination' ), 'properties' => array(
                       'source' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 1000 ),
                       'destination' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 1000 ),
                       'redirect' => array( 'type' => 'boolean', 'default' => false, 'description' => 'true: the visitor is redirected (301); false: the destination is shown at the address.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/UrlaliasesWildcard' ),
                   'problems' => array( 400 => array( 'invalid_placeholder' ), 403 => array( 'forbidden' ), 409 => array( 'wildcard_exists' ) ),
                   'handler' => array( __CLASS__, 'addWildcard' ) ) + $write + $common,
            array( 'id' => 'urlaliases.wildcards.remove', 'http' => array( 'DELETE', '/wildcards/{id}' ), 'summary' => 'Removes one wildcard.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array( 'id' => $nodeId ) ),
                   'output' => array( '$ref' => '#/components/schemas/UrlaliasesRemoved' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'removeWildcard' ) ) + $write + $common,
        );
    }

    // ------------------------------------------------------------------ shapes (pure)

    /**
     * @param array $row a wildcard row (source_url, destination_url, type, id)
     * @return array a UrlaliasesWildcard
     */
    public static function wildcardShape( array $row )
    {
        $type = (int)$row['type'];
        return array( 'id' => (int)$row['id'], 'source' => (string)$row['source_url'], 'destination' => (string)$row['destination_url'],
                      'kind' => $type === eZURLWildcard::TYPE_DIRECT ? 'direct' : 'redirect', 'temporary' => $type === eZURLWildcard::TYPE_FORWARD_TEMPORARY );
    }

    /**
     * The problem an info code of the pages stands for, or null when the change was made.
     *
     * @param string $infoCode
     * @param array $infoData
     * @return expApiProblem|null
     */
    public static function problemOf( $infoCode, array $infoData )
    {
        switch ( $infoCode )
        {
            case 'feedback-alias-created':
            case 'feedback-alias-cleanup':
            case 'feedback-wildcard-created':
                return null;
            case 'error-invalid-language':
                return new expApiProblem( 400, 'There is no language ' . ( isset( $infoData['language'] ) ? $infoData['language'] : '' ) . '.', 'invalid_language' );
            case 'error-wildcard-placeholder':
                return new expApiProblem( 400, 'The destination uses ' . $infoData['placeholders'] . ', but the pattern has ' . (int)$infoData['stars'] . ' *.', 'invalid_placeholder' );
            case 'feedback-alias-exists':
                return new expApiProblem( 409, 'The address ' . $infoData['new_alias'] . ' is taken by ' . $infoData['action_url'] . '.', 'alias_taken' );
            case 'feedback-wildcard-exists':
                return new expApiProblem( 409, 'There is a wildcard for ' . $infoData['wildcard_src_url'] . ' already.', 'wildcard_exists' );
        }
        return new expApiProblem( 400, 'The text is empty.', 'bad_request' );
    }

    // ------------------------------------------------------------------ handlers

    public static function node( array $input, expApiOperationCall $call )
    {
        $node = self::fetchNode( $input['nodeId'] );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 25;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        // as the URL alias page reads them
        $filter = new eZURLAliasQuery();
        $filter->actions = array( 'eznode:' . (int)$node->attribute( 'node_id' ) );
        $filter->type = 'name';
        $filter->limit = false;
        $names = array();
        foreach ( (array)$filter->fetchAll() as $element )
            $names[] = array( 'path' => (string)$element->attribute( 'path' ), 'language' => self::locale( $element ) );
        $filter->prepare();
        $filter->actions = array( 'eznode:' . (int)$node->attribute( 'node_id' ) );
        $filter->type = 'alias';
        $filter->offset = $offset;
        $filter->limit = $limit;
        $total = (int)$filter->count();
        $aliases = array();
        foreach ( (array)$filter->fetchAll() as $element )
            $aliases[] = array( 'key' => self::keyOf( $element ), 'path' => (string)$element->attribute( 'path' ), 'language' => self::locale( $element ),
                                'redirects' => (bool)$element->attribute( 'alias_redirects' ) );
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'names' => $names, 'total' => $total, 'offset' => $offset, 'limit' => $limit, 'aliases' => $aliases );
    }

    public static function addAlias( array $input, expApiOperationCall $call )
    {
        $node = self::fetchNode( $input['nodeId'] );
        list( $infoCode, $infoData ) = Urlalias::addAlias( $node, (string)$input['alias'], (string)$input['language'],
                                                           !empty( $input['atRoot'] ), !empty( $input['redirects'] ) );
        $problem = self::problemOf( $infoCode, $infoData );
        if ( $problem )
            throw $problem;
        Urlalias::audit( $infoCode, $infoData, $node );
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'path' => (string)$infoData['new_alias'],
                      'cleanedFrom' => isset( $infoData['orig_alias'] ) ? (string)$infoData['orig_alias'] : null );
    }

    public static function removeAlias( array $input, expApiOperationCall $call )
    {
        $node = self::fetchNode( $input['nodeId'] );
        // only a custom alias of this node: the page's checkboxes never offer another one
        $filter = new eZURLAliasQuery();
        $filter->actions = array( 'eznode:' . (int)$node->attribute( 'node_id' ) );
        $filter->type = 'alias';
        $filter->limit = false;
        $found = false;
        foreach ( (array)$filter->fetchAll() as $element )
            $found = $found || self::keyOf( $element ) === (string)$input['key'];
        if ( !$found )
            throw new expApiProblem( 404, 'Node ' . (int)$input['nodeId'] . ' has no custom alias ' . $input['key'] . '.' );
        $infoCode = Urlalias::removeAliases( $node, array( (string)$input['key'] ) );
        Urlalias::audit( $infoCode, array(), $node );
        return array( 'removed' => true );
    }

    public static function wildcards( array $input, expApiOperationCall $call )
    {
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 25;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $search = isset( $input['q'] ) ? trim( (string)$input['q'] ) : '';
        $type = UrlaliasWildcard::typeOfKind( isset( $input['kind'] ) ? (string)$input['kind'] : 'all' );
        $rows = eZURLWildcard::fetchFilteredList( $offset, $limit, $search !== '' ? $search : null, $type, false );
        $items = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $items[] = self::wildcardShape( is_object( $row ) ? self::rowOf( $row ) : (array)$row );
        return array( 'total' => (int)eZURLWildcard::fetchFilteredListCount( $search !== '' ? $search : null, $type ), 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }

    public static function addWildcard( array $input, expApiOperationCall $call )
    {
        list( $infoCode, $infoData ) = UrlaliasWildcard::createWildcard( (string)$input['source'], (string)$input['destination'], !empty( $input['redirect'] ) );
        $problem = self::problemOf( $infoCode, $infoData );
        if ( $problem )
            throw $problem;
        UrlaliasWildcard::audit( $infoCode, $infoData );
        $row = eZURLWildcard::fetchBySourceURL( $infoData['wildcard_src_url'], false );
        return self::wildcardShape( is_object( $row ) ? self::rowOf( $row ) : (array)$row );
    }

    public static function removeWildcard( array $input, expApiOperationCall $call )
    {
        if ( !eZURLWildcard::fetch( (int)$input['id'] ) )
            throw new expApiProblem( 404, 'There is no wildcard ' . (int)$input['id'] . '.' );
        $infoCode = UrlaliasWildcard::removeWildcards( array( (int)$input['id'] ) );
        UrlaliasWildcard::audit( $infoCode, array() );
        return array( 'removed' => true );
    }

    // ------------------------------------------------------------------ helpers

    protected static function keyOf( $element )
    {
        return (int)$element->attribute( 'parent' ) . '.' . (string)$element->attribute( 'text_md5' ) . '.' . self::locale( $element );
    }

    protected static function locale( $element )
    {
        $language = $element->attribute( 'language_object' );
        return is_object( $language ) ? (string)$language->attribute( 'locale' ) : '';
    }

    protected static function rowOf( $wildcard )
    {
        return array( 'id' => $wildcard->attribute( 'id' ), 'source_url' => $wildcard->attribute( 'source_url' ),
                      'destination_url' => $wildcard->attribute( 'destination_url' ), 'type' => $wildcard->attribute( 'type' ) );
    }

    /**
     * @return eZContentObjectTreeNode a node the requester may read
     * @throws expApiProblem 404
     */
    protected static function fetchNode( $nodeId )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            throw new expApiProblem( 404, 'There is no node ' . (int)$nodeId . ' this user may read.' );
        return $node;
    }
}

?>
