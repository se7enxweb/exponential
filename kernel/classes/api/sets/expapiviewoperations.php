<?php
/**
 * The set view (doc/eng-us/headless/view-resolve.md): what the site's own design does with a request, on the contract.
 *
 *   GET /api/content/v1/view/resolve?path=&nodeId=&viewMode=     viewResolve    the location, the view mode, the
 *                                                                               template override content/view picks
 *                                                                               and the view parameters of an address
 *
 * A front end that copies a design (a React or Node copy of the media design, say) asks this for every address: it
 * routes as seo.resolve does (redirects, aliases, wildcards, not found), and for content it names the override of
 * override.ini that content/view would render, matched with the same design keys (eZNodeviewfunctions::nodeViewKeys())
 * and the same matching (eZTemplateDesignResource::matchingOverride()) in the settings of the request's siteaccess
 * (the host, or the header X-Siteaccess as for every request of the contract).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiViewOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'view';
    }

    public function description()
    {
        return 'The view of an address as the site\'s design renders it: location, view mode, template override, view parameters.';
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
        $int = array( 'type' => 'integer' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        return array(
            'ViewResolution' => array( 'type' => 'object',
                                       'required' => array( 'path', 'kind', 'status', 'location', 'siteaccess', 'node', 'viewMode', 'override', 'template', 'viewParameters' ),
                                       'properties' => array(
                                           'path' => array( 'type' => 'string', 'description' => 'The address asked for, normalized, without its view parameters; for nodeId the address of the location.' ),
                                           'kind' => array( 'type' => 'string', 'enum' => array( 'content', 'redirect', 'module', 'forbidden', 'notFound' ) ),
                                           'status' => array( 'type' => 'integer', 'description' => 'The HTTP status the site answers: 200, 301, 302, 303, 307, 308, 403 or 404.' ),
                                           'location' => $nullableString + array( 'description' => 'redirect: the target, an address of the site (leading slash, with the view parameters) or a full URL.' ),
                                           'siteaccess' => array( 'type' => 'string', 'description' => 'The siteaccess the answer was made in (its aliases, override.ini and designs).' ),
                                           'node' => array( 'oneOf' => array( array( 'type' => 'null' ), array( '$ref' => '#/components/schemas/ViewNode' ) ) ),
                                           'viewMode' => array( 'type' => 'string' ),
                                           'override' => array( 'oneOf' => array( array( 'type' => 'null' ), array( '$ref' => '#/components/schemas/ViewOverride' ) ),
                                                                'description' => 'content: the override.ini rule content/view picks; null when the template itself is used.' ),
                                           'template' => array( 'oneOf' => array( array( 'type' => 'null' ), array( '$ref' => '#/components/schemas/ViewTemplate' ) ),
                                                                'description' => 'content: the template file content/view renders (the override, else the template itself).' ),
                                           'viewParameters' => array( 'type' => 'object', 'additionalProperties' => array( 'type' => array( 'string', 'integer' ) ),
                                                                      'description' => 'The view parameters of the address, /(offset)/10 as {"offset":10}.' ),
                                           'kernelError' => array( 'type' => array( 'integer', 'null' ),
                                                                   'description' => 'The kernel error the site shows for the address (eZError kernel numbers), so a front end can draw the same error page: 1 access denied (forbidden), 3 not available (no such location), 20 module not found (nothing at the address; the site names the first part of the address). Null for content, redirects, modules, and the notFound answers the site does not show as one of these (a hidden location, a class the contract does not show).' ),
                                       ) ),
            'ViewNode' => array( 'type' => 'object',
                                 'required' => array( 'id', 'contentId', 'remoteId', 'name', 'classIdentifier', 'parentNodeId', 'depth', 'urlAlias', 'languageCode', 'mainNodeId', 'modified' ),
                                 'properties' => array(
                                     'id' => $int, 'contentId' => $int, 'remoteId' => $string, 'name' => $string, 'classIdentifier' => $string,
                                     'parentNodeId' => $int, 'depth' => $int,
                                     'urlAlias' => array( 'type' => 'string', 'description' => 'The address of the location inside the siteaccess (leading slash).' ),
                                     'languageCode' => $string, 'mainNodeId' => $int,
                                     'modified' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                 ) ),
            'ViewOverride' => array( 'type' => 'object', 'required' => array( 'block', 'source', 'matchFile', 'file', 'design', 'conditions' ),
                                     'properties' => array(
                                         'block' => array( 'type' => 'string', 'description' => 'The block of override.ini (full_frontpage).' ),
                                         'source' => array( 'type' => 'string', 'description' => 'The template it overrides (node/view/full.tpl).' ),
                                         'matchFile' => array( 'type' => 'string', 'description' => 'MatchFile of the block, below override/templates (full/frontpage.tpl).' ),
                                         'file' => $nullableString + array( 'description' => 'The file found, from the installation root; null when no design has it.' ),
                                         'design' => $nullableString + array( 'description' => 'The design the file was found in (media, standard).' ),
                                         'conditions' => array( 'type' => 'object', 'additionalProperties' => array( 'type' => 'string' ),
                                                                'description' => 'The Match[] conditions of the block ({"class_identifier":"frontpage"}).' ),
                                     ) ),
            'ViewTemplate' => array( 'type' => 'object', 'required' => array( 'source', 'file', 'design', 'overridden' ),
                                     'properties' => array(
                                         'source' => $string,
                                         'file' => $nullableString + array( 'description' => 'From the installation root; null when no design has the template.' ),
                                         'design' => $nullableString,
                                         'overridden' => array( 'type' => 'boolean' ),
                                     ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'view.resolve', 'http' => array( 'GET', '/resolve' ),
                   'summary' => 'The view of an address or a location as the site renders it: the location, the view mode, the template override content/view picks, the view parameters; redirects and not found as seo.resolve.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'path' => array( 'type' => 'string', 'maxLength' => 2000, 'description' => 'The path inside the siteaccess, with view parameters if any (/about/(offset)/10); / is the start page.' ),
                       'nodeId' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'A location instead of a path.' ),
                       'viewMode' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_]*$', 'maxLength' => 64,
                                            'description' => 'The view mode (full, line, embed ...); default full, or the mode a path content/view/<mode>/<id> names.' ),
                       'query' => array( 'type' => 'string', 'maxLength' => 2000, 'description' => 'The query of the address, for redirects of old addresses with one.' ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/ViewResolution' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'resolve' ) ),
        );
    }

    // ------------------------------------------------------------------ view.resolve

    public static function resolve( array $input, expApiOperationCall $call )
    {
        $siteaccess = class_exists( 'expGraphQL' ) ? (string)expGraphQL::currentSiteAccess() : '';
        $viewMode = isset( $input['viewMode'] ) && $input['viewMode'] !== '' ? (string)$input['viewMode'] : null;
        $call->addTags( array( 'exp-routing' ) );
        if ( isset( $input['nodeId'] ) )
        {
            $viewMode = $viewMode !== null ? $viewMode : 'full';
            $node = eZContentObjectTreeNode::fetch( (int)$input['nodeId'] );
            $kind = self::viewability( $node, $call );
            if ( $kind !== 'content' )
                return self::answer( '/content/view/' . $viewMode . '/' . (int)$input['nodeId'], $kind, self::statusOf( $kind ), null, $siteaccess, $viewMode,
                                     array(), self::errorOf( $kind, self::exists( $node ) ) );
            return self::content( $node, '/' . ltrim( (string)$node->urlAlias(), '/' ), $viewMode, array(), $siteaccess, $call );
        }
        if ( !isset( $input['path'] ) )
            throw new expApiProblem( 422, 'Give path or nodeId.', 'invalid', array( 'errors' => array( '/path: required unless nodeId is given' ) ) );

        list( $path, $viewParameters ) = self::splitViewParameters( (string)$input['path'] );
        // a system address names its view mode: content/view/line/12
        if ( $viewMode === null && preg_match( '#^/content/view/([a-z][a-z0-9_]*)/\d+$#', $path, $m ) )
            $viewMode = $m[1];
        $viewMode = $viewMode !== null ? $viewMode : 'full';

        $routing = array( 'path' => $path );
        if ( isset( $input['query'] ) )
            $routing['query'] = (string)$input['query'];
        $routed = expApiSeoOperations::resolve( $routing, $call );
        if ( $routed['kind'] === 'redirect' )
        {
            $location = self::withViewParameters( $routed['location'], $viewParameters );
            return self::answer( $routed['path'], 'redirect', $routed['status'], $location, $siteaccess, $viewMode, $viewParameters );
        }
        if ( $routed['kind'] !== 'content' )
            return self::answer( $routed['path'], $routed['kind'], $routed['status'], null, $siteaccess, $viewMode, $viewParameters,
                                 isset( $routed['kernelError'] ) ? $routed['kernelError'] : null );
        $node = eZContentObjectTreeNode::fetch( (int)$routed['nodeId'] );
        $kind = self::viewability( $node, $call );
        if ( $kind !== 'content' )
            return self::answer( $routed['path'], $kind, self::statusOf( $kind ), null, $siteaccess, $viewMode, $viewParameters,
                                 self::errorOf( $kind, self::exists( $node ) ) );
        return self::content( $node, $routed['path'], $viewMode, $viewParameters, $siteaccess, $call );
    }

    /**
     * @param eZContentObjectTreeNode $node a location the requester may view
     * @return array a ViewResolution of kind content
     */
    protected static function content( eZContentObjectTreeNode $node, $path, $viewMode, array $viewParameters, $siteaccess, expApiOperationCall $call )
    {
        $object = $node->object();
        $offset = isset( $viewParameters['offset'] ) ? (int)$viewParameters['offset'] : 0;
        $keys = array( 'layout' => '' );
        foreach ( eZNodeviewfunctions::nodeViewKeys( $node, $object, $viewMode, $offset ) as $key )
            $keys[$key[0]] = $key[1];

        $source = 'node/view/' . $viewMode . '.tpl';
        $overrides = eZTemplateDesignResource::overrideArray();
        $entry = isset( $overrides['/' . $source] ) ? $overrides['/' . $source] : array();
        $match = isset( $entry['custom_match'] ) && is_array( $entry['custom_match'] )
                 ? eZTemplateDesignResource::matchingOverride( $entry['custom_match'], $keys ) : null;

        $answer = self::answer( $path, 'content', 200, null, $siteaccess, $viewMode, $viewParameters );
        $answer['node'] = self::node( $node, $object );
        $answer['override'] = $match !== null ? self::override( $match, $source ) : null;
        $answer['template'] = self::template( $entry, $match, $source );
        $call->addTags( array( 'exp-content-' . (int)$object->attribute( 'id' ) ) );
        return $answer;
    }

    /**
     * @param mixed $node
     * @return string content (there, readable by the requester, of a class the contract shows, and not hidden unless
     *                the siteaccess shows hidden locations: content/view's own checks), forbidden or notFound
     */
    protected static function viewability( $node, expApiOperationCall $call )
    {
        if ( !$node instanceof eZContentObjectTreeNode || !$node->object() instanceof eZContentObject )
            return self::kindOf( false, false, false, false );
        $visible = !$node->attribute( 'is_invisible' ) || eZContentObjectTreeNode::showInvisibleNodes();
        $readable = $visible && $node->canRead();
        $shown = $readable && expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public )
                                  ->classByIdentifier( (string)$node->attribute( 'class_identifier' ) ) !== null;
        return self::kindOf( true, $visible, $readable, $shown );
    }

    /**
     * What content/view answers for a location, as a kind: a location the requester may not read is forbidden, as the
     * web kernel answers it (403, the sign-in page), and nothing more is told of it (no node, no class); a missing
     * location, a hidden one where the siteaccess does not show hidden locations (the kernel's 404), and one of a
     * class the contract does not show are notFound.
     *
     * @return string content, forbidden or notFound
     */
    public static function kindOf( $exists, $visible, $readable, $shown )
    {
        if ( !$exists || !$visible )
            return 'notFound';
        if ( !$readable )
            return 'forbidden';
        return $shown ? 'content' : 'notFound';
    }

    /**
     * The kernel error the site shows for a location that is not content, by content/view's own checks: a location
     * the requester may not read is kernel 1 (access denied, the sign-in page), a missing one kernel 3 (not
     * available). A hidden location and one of a class the contract does not show get null: the contract does not
     * say what the site draws for them.
     *
     * @param string $kind forbidden or notFound (kindOf())
     * @param bool $exists the location and its object are there
     * @return int|null
     */
    public static function errorOf( $kind, $exists )
    {
        if ( $kind === 'forbidden' )
            return 1;
        if ( $kind === 'notFound' && !$exists )
            return 3;
        return null;
    }

    /**
     * @param mixed $node
     * @return bool a location with its object
     */
    protected static function exists( $node )
    {
        return $node instanceof eZContentObjectTreeNode && $node->object() instanceof eZContentObject;
    }

    /**
     * @param string $kind
     * @return int the HTTP status of a kind without content
     */
    public static function statusOf( $kind )
    {
        return $kind === 'forbidden' ? 403 : ( $kind === 'content' ? 200 : 404 );
    }

    /**
     * @return array ViewNode
     */
    protected static function node( eZContentObjectTreeNode $node, eZContentObject $object )
    {
        $language = $node->currentLanguage();
        if ( !$language )
            $language = $object->currentLanguage();
        if ( !$language )
            $language = (string)$object->attribute( 'initial_language_code' );
        return array( 'id' => (int)$node->attribute( 'node_id' ), 'contentId' => (int)$object->attribute( 'id' ),
                      'remoteId' => (string)$node->attribute( 'remote_id' ), 'name' => (string)$node->attribute( 'name' ),
                      'classIdentifier' => (string)$node->attribute( 'class_identifier' ),
                      'parentNodeId' => (int)$node->attribute( 'parent_node_id' ), 'depth' => (int)$node->attribute( 'depth' ),
                      'urlAlias' => '/' . ltrim( (string)$node->urlAlias(), '/' ), 'languageCode' => (string)$language,
                      'mainNodeId' => (int)$node->attribute( 'main_node_id' ),
                      'modified' => gmdate( 'c', (int)$object->attribute( 'modified' ) ) );
    }

    /**
     * @param array $match a custom_match entry of eZTemplateDesignResource::overrideArray()
     * @param string $source node/view/full.tpl
     * @return array ViewOverride
     */
    public static function override( array $match, $source )
    {
        $file = isset( $match['match_file'] ) && is_string( $match['match_file'] ) && $match['match_file'] !== '' ? $match['match_file'] : null;
        $conditions = array();
        foreach ( isset( $match['conditions'] ) && is_array( $match['conditions'] ) ? $match['conditions'] : array() as $key => $value )
            $conditions[(string)$key] = is_scalar( $value ) ? (string)$value : json_encode( $value );
        return array( 'block' => isset( $match['override_name'] ) ? (string)$match['override_name'] : '',
                      'source' => (string)$source,
                      'matchFile' => isset( $match['match_file_raw'] ) ? (string)$match['match_file_raw'] : '',
                      'file' => $file,
                      'design' => $file !== null ? self::designOf( $file ) : null,
                      'conditions' => (object)$conditions );
    }

    /**
     * @param array $entry the entry of the source in eZTemplateDesignResource::overrideArray() (base_dir, template)
     * @param array|null $match the override picked, if any
     * @return array ViewTemplate
     */
    public static function template( array $entry, $match, $source )
    {
        if ( $match !== null )
        {
            $file = isset( $match['match_file'] ) && is_string( $match['match_file'] ) && $match['match_file'] !== '' ? $match['match_file'] : null;
            return array( 'source' => (string)$source, 'file' => $file, 'design' => $file !== null ? self::designOf( $file ) : null, 'overridden' => true );
        }
        if ( isset( $entry['base_dir'], $entry['template'] ) )
        {
            $file = $entry['base_dir'] . $entry['template'];
            return array( 'source' => (string)$source, 'file' => $file, 'design' => self::designOf( $file ), 'overridden' => false );
        }
        return array( 'source' => (string)$source, 'file' => null, 'design' => null, 'overridden' => false );
    }

    /**
     * @param string $file a template file from the installation root: <design base>/templates/... or
     *                     <design base>/override/templates/...
     * @return string|null the name of its design (the last directory of the design base)
     */
    public static function designOf( $file )
    {
        $file = (string)$file;
        foreach ( array( '/override/templates/', '/templates/' ) as $marker )
        {
            $at = strpos( $file, $marker );
            if ( $at !== false )
                return basename( substr( $file, 0, $at ) );
        }
        return null;
    }

    /**
     * The view parameters of an address, read as the web kernel reads them (eZURI: (name)/value pairs, nothing when
     * template.ini [ControlSettings] AllowUserVariables is false).
     *
     * @param string $path
     * @return array array( the normalized path without them, name => value ); offset is a number, as content/view uses it
     */
    public static function splitViewParameters( $path )
    {
        $normalized = expApiSeoOperations::normalizePath( $path );
        $uri = new eZURI( ltrim( $normalized, '/' ), false );
        $parameters = array();
        foreach ( (array)$uri->userParameters() as $name => $value )
            $parameters[(string)$name] = ( $name === 'offset' && is_numeric( $value ) ) ? (int)$value : (string)$value;
        return array( expApiSeoOperations::normalizePath( (string)$uri->uriString() ), $parameters );
    }

    /**
     * @param string|null $location a redirect target
     * @param array $viewParameters
     * @return string|null an address of the site keeps the view parameters, as the web kernel does for a moved alias
     */
    public static function withViewParameters( $location, array $viewParameters )
    {
        if ( $location === null || !$viewParameters || !is_string( $location ) || $location === '' || $location[0] !== '/' || strpos( $location, '//' ) === 0 )
            return $location;
        $suffix = '';
        foreach ( $viewParameters as $name => $value )
            $suffix .= '/(' . $name . ')/' . $value;
        return rtrim( $location, '/' ) . $suffix;
    }

    /**
     * @return array a ViewResolution without content
     */
    public static function answer( $path, $kind, $status, $location, $siteaccess, $viewMode, array $viewParameters = array(), $kernelError = null )
    {
        return array( 'path' => (string)$path, 'kind' => (string)$kind, 'status' => (int)$status, 'location' => $location,
                      'siteaccess' => (string)$siteaccess, 'node' => null, 'viewMode' => (string)$viewMode,
                      'override' => null, 'template' => null, 'viewParameters' => (object)$viewParameters,
                      'kernelError' => $kernelError !== null ? (int)$kernelError : null );
    }
}

?>
