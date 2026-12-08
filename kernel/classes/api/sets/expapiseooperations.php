<?php
/**
 * The set seo (doc/eng-us/headless/seo-and-routing.md): routing and search engine data for front ends, on the
 * contract.
 *
 *   GET /api/content/v1/seo/resolve?path=           seoResolve      what the site does with an address: content,
 *                                                                   redirect (with status and target), module, not found
 *   GET /api/content/v1/seo/alternates/{nodeId}     seoAlternates   the address of a location in each of its languages
 *   GET /api/content/v1/seo/sitemap                 seoSitemap      the locations of a subtree, paged, for sitemaps
 *   GET /api/content/v1/seo/redirects               seoRedirects    the redirects of exp_url_redirect (urltranslator)
 *
 * seo.resolve answers in the order a web request is answered: a redirect of exp_url_redirect, then the URL aliases
 * (a moved or redirecting alias answers 301 to its current address), then the wildcards. A front end that routes every
 * path through it behaves as the site does, and never learns of content the requester may not read (not found).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiSeoOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'seo';
    }

    public function description()
    {
        return 'Routing and search engine data: resolve an address as the site does, alternates per language, sitemap entries, redirects.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        $int = array( 'type' => 'integer' );
        return array(
            'SeoResolution' => array( 'type' => 'object',
                                      'required' => array( 'path', 'kind', 'status', 'location', 'nodeId', 'contentId', 'classIdentifier', 'canonical' ),
                                      'properties' => array(
                                          'path' => array( 'type' => 'string', 'description' => 'The address asked for, normalized.' ),
                                          'kind' => array( 'type' => 'string', 'enum' => array( 'content', 'redirect', 'module', 'forbidden', 'notFound' ) ),
                                          'status' => array( 'type' => 'integer', 'description' => 'The HTTP status the site answers: 200, 301, 302, 303, 307, 308, 403 or 404.' ),
                                          'location' => $nullableString + array( 'description' => 'redirect: the target, an address of the site (leading slash) or a full URL.' ),
                                          'nodeId' => $nullableInt, 'contentId' => $nullableInt, 'classIdentifier' => $nullableString,
                                          'canonical' => $nullableString + array( 'description' => 'content: the main address of the location (leading slash).' ),
                                          'kernelError' => $nullableInt + array( 'description' => 'The kernel error the site shows for the address (eZError kernel numbers): 1 access denied (forbidden), 3 not available (no such location), 20 module not found (nothing at the address); null for every other answer.' ),
                                      ) ),
            'SeoAlternate' => array( 'type' => 'object', 'required' => array( 'locale', 'path' ),
                                     'properties' => array( 'locale' => $string, 'path' => array( 'type' => 'string', 'description' => 'Leading slash, inside the siteaccess.' ) ) ),
            'SeoAlternates' => array( 'type' => 'object', 'required' => array( 'nodeId', 'canonical', 'alternates' ),
                                      'properties' => array( 'nodeId' => $int, 'canonical' => $string,
                                                             'alternates' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SeoAlternate' ) ) ) ),
            'SeoSitemapEntry' => array( 'type' => 'object', 'required' => array( 'nodeId', 'contentId', 'path', 'classIdentifier', 'modified', 'depth' ),
                                        'properties' => array( 'nodeId' => $int, 'contentId' => $int, 'path' => $string, 'classIdentifier' => $string,
                                                               'modified' => array( 'type' => 'string', 'description' => 'ISO 8601 (lastmod).' ), 'depth' => $int ) ),
            'SeoSitemap' => array( 'type' => 'object', 'required' => array( 'subtree', 'total', 'offset', 'limit', 'entries' ),
                                   'properties' => array( 'subtree' => $int, 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                          'entries' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SeoSitemapEntry' ) ) ) ),
            'SeoRedirect' => array( 'type' => 'object', 'required' => array( 'id', 'source', 'target', 'status', 'siteaccess', 'language', 'modified' ),
                                    'properties' => array( 'id' => $int, 'source' => $string, 'target' => $string, 'status' => $int,
                                                           'siteaccess' => array( 'type' => 'string', 'description' => 'Empty: every siteaccess.' ),
                                                           'language' => $string, 'modified' => $string ) ),
            'SeoRedirects' => array( 'type' => 'object', 'required' => array( 'total', 'items' ),
                                     'properties' => array( 'total' => $int, 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SeoRedirect' ) ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'seo.resolve', 'http' => array( 'GET', '/resolve' ),
                   'summary' => 'What the site does with an address: content, a redirect with its status and target, a module, or not found.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'path' ), 'properties' => array(
                       'path' => array( 'type' => 'string', 'maxLength' => 2000, 'description' => 'The path inside the siteaccess (/about/company); / is the start page.' ),
                       'query' => array( 'type' => 'string', 'maxLength' => 2000, 'description' => 'The query of the address, for redirects of old addresses with one (id=12).' ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SeoResolution' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'resolve' ) ),
            array( 'id' => 'seo.alternates', 'http' => array( 'GET', '/alternates/{nodeId}' ),
                   'summary' => 'The address of a location in each language it is translated into (hreflang).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ),
                                     'properties' => array( 'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/SeoAlternates' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'alternates' ) ),
            array( 'id' => 'seo.sitemap', 'http' => array( 'GET', '/sitemap' ),
                   'summary' => 'The visible locations of a subtree the requester may read, paged, with address and last change.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'subtree' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'A node id (default: the root node of the siteaccess).' ),
                       'classes' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]+$' ) ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 1000, 'default' => 500 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SeoSitemap' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'sitemap' ) ),
            array( 'id' => 'seo.redirects', 'http' => array( 'GET', '/redirects' ),
                   'summary' => 'The redirects of old addresses (exp_url_redirect), newest change first.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 500, 'default' => 100 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/SeoRedirects' ), 'policy' => array( 'content', 'urltranslator' ),
                   'internal' => true, 'handler' => array( __CLASS__, 'redirects' ) ),
        );
    }

    // ------------------------------------------------------------------ seo.resolve

    public static function resolve( array $input, expApiOperationCall $call )
    {
        $path = self::normalizePath( (string)$input['path'] );
        $query = isset( $input['query'] ) ? ltrim( (string)$input['query'], '?' ) : '';
        $siteaccess = class_exists( 'expGraphQL' ) ? (string)expGraphQL::currentSiteAccess() : '';
        $call->addTags( array( 'exp-routing' ) );
        // 1. the redirects of old addresses
        if ( expUrlRedirect::tableExists() )
        {
            $entry = expUrlRedirect::match( $siteaccess, array( $path ), $query );
            if ( $entry !== null )
                return self::answer( $path, 'redirect', (int)$entry['status'], self::targetLocation( expUrlRedirect::location( $entry['target'] ) ) );
        }
        // 2. the URL aliases, 3. the wildcards
        $uri = ltrim( $path, '/' );
        if ( $uri === '' )
            $internal = 'content/view/full/' . (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'RootNode' );
        else
        {
            $translated = $uri;
            $result = eZURLAliasML::translate( $translated );
            if ( is_string( $result ) )
                return self::answer( $path, 'redirect', 301, '/' . ltrim( $result, '/' ) );
            if ( $result !== true )
            {
                $translated = $uri;
                $wildcard = eZURLWildcard::translate( $translated );
                if ( is_string( $wildcard ) )
                    return self::answer( $path, 'redirect', 301, '/' . ltrim( $wildcard, '/' ) );
                if ( $wildcard !== true )
                {
                    // a system address (content/view/full/101, user/login) is served by its module
                    $segments = explode( '/', $uri );
                    if ( self::nodeOfAction( $uri ) === null && !( preg_match( '/^[a-z][a-z0-9_]*$/', $segments[0] ) && self::moduleExists( $segments[0] ) ) )
                        return self::answer( $path, 'notFound', 404, null, 20 );
                    $translated = $uri;
                }
                // a forwarding wildcard names an alias or a system address
                $again = $translated;
                if ( eZURLAliasML::translate( $again ) === true )
                    $translated = $again;
            }
            $internal = (string)$translated;
        }
        $nodeId = self::nodeOfAction( $internal );
        if ( $nodeId === null )
            return self::answer( $path, 'module', 200, null );
        $node = eZContentObjectTreeNode::fetch( $nodeId );
        $catalogue = expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public );
        // a location the requester may not read: forbidden, as the web kernel answers it (403), without its node
        $exists = $node instanceof eZContentObjectTreeNode;
        $readable = $exists && $node->canRead();
        $kind = expApiViewOperations::kindOf( $exists, true, $readable,
                                              $readable && $catalogue->classByIdentifier( (string)$node->attribute( 'class_identifier' ) ) !== null );
        if ( $kind !== 'content' )
            return self::answer( $path, $kind, expApiViewOperations::statusOf( $kind ), null, expApiViewOperations::errorOf( $kind, $exists ) );
        $answer = self::answer( $path, 'content', 200, null );
        $answer['nodeId'] = (int)$node->attribute( 'node_id' );
        $answer['contentId'] = (int)$node->attribute( 'contentobject_id' );
        $answer['classIdentifier'] = (string)$node->attribute( 'class_identifier' );
        $answer['canonical'] = '/' . ltrim( (string)$node->urlAlias(), '/' );
        $call->addTags( array( 'exp-content-' . $answer['contentId'] ) );
        return $answer;
    }

    /**
     * @param string $path
     * @return string one leading slash, no trailing slash, no empty or dot segments; / for the start page
     */
    public static function normalizePath( $path )
    {
        $path = (string)parse_url( '/' . ltrim( $path, '/' ), PHP_URL_PATH );
        $segments = array();
        foreach ( explode( '/', $path ) as $segment )
        {
            if ( $segment === '' || $segment === '.' )
                continue;
            if ( $segment === '..' )
                array_pop( $segments );
            else
                $segments[] = $segment;
        }
        return '/' . implode( '/', $segments );
    }

    /**
     * @param string $internal a system address (content/view/full/123)
     * @return int|null the node id of a content view address
     */
    public static function nodeOfAction( $internal )
    {
        return preg_match( '#^/?content/view/[a-z_]+/(\d+)(?:/|$)#', (string)$internal, $m ) ? (int)$m[1] : null;
    }

    /**
     * @param string $location expUrlRedirect::location(): a system address, a path, or a full URL
     * @return string a full URL, or an address of the site with a leading slash (a node's system address as its alias)
     */
    protected static function targetLocation( $location )
    {
        if ( preg_match( '#^(?:[a-z][a-z0-9+.\-]*:|//)#i', $location ) )
            return $location;
        $nodeId = self::nodeOfAction( $location );
        if ( $nodeId !== null )
        {
            $node = eZContentObjectTreeNode::fetch( $nodeId );
            if ( $node instanceof eZContentObjectTreeNode )
                return '/' . ltrim( (string)$node->urlAlias(), '/' );
        }
        return '/' . ltrim( $location, '/' );
    }

    /**
     * @return array a SeoResolution without content
     */
    public static function answer( $path, $kind, $status, $location, $kernelError = null )
    {
        return array( 'path' => (string)$path, 'kind' => (string)$kind, 'status' => (int)$status, 'location' => $location,
                      'nodeId' => null, 'contentId' => null, 'classIdentifier' => null, 'canonical' => null,
                      'kernelError' => $kernelError !== null ? (int)$kernelError : null );
    }

    // ------------------------------------------------------------------ seo.alternates

    public static function alternates( array $input, expApiOperationCall $call )
    {
        $node = self::readableNode( (int)$input['nodeId'], $call );
        $object = $node->object();
        $translations = array();
        foreach ( (array)$object->languages() as $locale => $language )
            $translations[(string)$locale] = (int)$language->attribute( 'id' );
        $elements = array();
        foreach ( (array)eZURLAliasML::fetchByAction( 'eznode', (int)$node->attribute( 'node_id' ) ) as $element )
        {
            if ( $element instanceof eZURLAliasML && !$element->attribute( 'is_alias' ) )
                $elements[] = $element;
        }
        $prefix = (string)eZURLAliasML::getPathPrefix();
        $alternates = array();
        foreach ( $translations as $locale => $languageId )
        {
            foreach ( $elements as $element )
            {
                if ( ( (int)$element->attribute( 'lang_mask' ) & $languageId ) === 0 )
                    continue;
                $copy = clone $element;
                $alternates[] = array( 'locale' => $locale, 'path' => self::withoutPrefix( (string)$copy->getPath( $locale, array( $locale ) ), $prefix ) );
                break;
            }
        }
        $call->addTags( array( 'exp-content-' . (int)$node->attribute( 'contentobject_id' ) ) );
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'canonical' => '/' . ltrim( (string)$node->urlAlias(), '/' ), 'alternates' => $alternates );
    }

    /**
     * @param string $name
     * @return bool a module of that name is there (the module repositories of the kernel and the active extensions)
     */
    protected static function moduleExists( $name )
    {
        if ( !eZModule::globalPathList() )
            eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        return eZModule::exists( $name ) instanceof eZModule;
    }

    /**
     * @param string $path a full alias path
     * @param string $prefix the siteaccess's PathPrefix (site.ini [SiteAccessSettings]), '' for none
     * @return string the path inside the siteaccess, with a leading slash (as the site links it)
     */
    public static function withoutPrefix( $path, $prefix )
    {
        $path = trim( (string)$path, '/' );
        $prefix = trim( (string)$prefix, '/' );
        if ( $prefix !== '' )
        {
            if ( strcasecmp( $path, $prefix ) === 0 )
                $path = '';
            else if ( strncasecmp( $path, $prefix . '/', strlen( $prefix ) + 1 ) === 0 )
                $path = substr( $path, strlen( $prefix ) + 1 );
        }
        return '/' . $path;
    }

    /**
     * @return eZContentObjectTreeNode
     * @throws expApiProblem 404
     */
    protected static function readableNode( $nodeId, expApiOperationCall $call )
    {
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        $catalogue = expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() || $catalogue->classByIdentifier( (string)$node->attribute( 'class_identifier' ) ) === null )
            throw new expApiProblem( 404, 'There is no location ' . (int)$nodeId . ' this request may read.' );
        return $node;
    }

    // ------------------------------------------------------------------ seo.sitemap

    public static function sitemap( array $input, expApiOperationCall $call )
    {
        $subtree = isset( $input['subtree'] ) ? (int)$input['subtree'] : (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'RootNode' );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 500;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $root = self::readableNode( $subtree, $call );
        $catalogue = expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public );
        $classes = !empty( $input['classes'] ) ? array_values( array_filter( (array)$input['classes'], function ( $identifier ) use ( $catalogue ) {
            return $catalogue->classByIdentifier( $identifier ) !== null; } ) ) : $catalogue->identifiers();
        $answer = array( 'subtree' => $subtree, 'total' => 0, 'offset' => $offset, 'limit' => $limit, 'entries' => array() );
        if ( !$classes )
            return $answer;
        $params = array( 'ClassFilterType' => 'include', 'ClassFilterArray' => array_values( $classes ), 'Depth' => false, 'MainNodeOnly' => true );
        // the subtree node itself comes first, then its descendants
        $withRoot = in_array( (string)$root->attribute( 'class_identifier' ), $classes, true ) ? 1 : 0;
        $answer['total'] = (int)eZContentObjectTreeNode::subTreeCountByNodeID( $params, $subtree ) + $withRoot;
        if ( $withRoot && $offset === 0 )
            $answer['entries'][] = self::sitemapEntry( $root );
        $subLimit = $limit - count( $answer['entries'] );
        $nodes = $subLimit > 0 ? eZContentObjectTreeNode::subTreeByNodeID( $params + array( 'Limit' => $subLimit, 'Offset' => max( 0, $offset - $withRoot ), 'SortBy' => array( 'path', true ) ), $subtree ) : array();
        foreach ( is_array( $nodes ) ? $nodes : array() as $node )
        {
            if ( $node instanceof eZContentObjectTreeNode )
                $answer['entries'][] = self::sitemapEntry( $node );
        }
        $call->addTags( array( 'exp-routing' ) );
        return $answer;
    }

    /**
     * @param eZContentObjectTreeNode $node
     * @return array SeoSitemapEntry
     */
    protected static function sitemapEntry( eZContentObjectTreeNode $node )
    {
        $object = $node->object();
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'contentId' => (int)$node->attribute( 'contentobject_id' ),
                      'path' => '/' . ltrim( (string)$node->urlAlias(), '/' ), 'classIdentifier' => (string)$node->attribute( 'class_identifier' ),
                      'modified' => gmdate( 'c', $object instanceof eZContentObject ? (int)$object->attribute( 'modified' ) : 0 ),
                      'depth' => (int)$node->attribute( 'depth' ) );
    }

    // ------------------------------------------------------------------ seo.redirects

    public static function redirects( array $input, expApiOperationCall $call )
    {
        if ( !expUrlRedirect::tableExists() )
            return array( 'total' => 0, 'items' => array() );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 100;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $rows = eZPersistentObject::fetchObjectList( expUrlRedirect::definition(), null, null, array( 'modified' => 'desc', 'id' => 'desc' ),
                                                     array( 'offset' => $offset, 'limit' => $limit ), true );
        $items = array();
        foreach ( (array)$rows as $redirect )
        {
            if ( !$redirect instanceof expUrlRedirect )
                continue;
            $items[] = array( 'id' => (int)$redirect->attribute( 'id' ), 'source' => $redirect->source(), 'target' => (string)$redirect->attribute( 'target' ),
                              'status' => (int)$redirect->attribute( 'status' ), 'siteaccess' => (string)$redirect->attribute( 'siteaccess' ),
                              'language' => (string)$redirect->attribute( 'language' ), 'modified' => gmdate( 'c', (int)$redirect->attribute( 'modified' ) ) );
        }
        return array( 'total' => (int)eZPersistentObject::count( expUrlRedirect::definition() ), 'items' => $items );
    }
}

?>
