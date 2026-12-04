<?php
/**
 * The routes of the content REST API, version 1 (doc/eng-us/headless/rest-and-openapi.md):
 *
 *   GET /api/content/v1/version                      the API version, the kernel version, the schema hashes
 *   GET /api/content/v1/openapi.json                 the OpenAPI 3.1 document (also /api/openapi.json)
 *   GET /api/content/v1/classes[/<identifier>]       the content classes of the API
 *   GET /api/content/v1/classes/<identifier>/items   the items of one class
 *   GET /api/content/v1/content/<id>                 content by id; /content/remote/<remote id> by remote id
 *   GET /api/content/v1/locations/<id>[/children]    the content at a location, the content below it
 *   GET /api/content/v1/resolve?path=/about          the content at a URL alias
 *   GET /api/content/v1/search?q=                    search
 *
 * Registered in rest.ini [ApiProvider] ProviderClass[content]=expContentApiRestProvider; the routes answer anonymous
 * requests (rest.ini [RouteSettings] OptionalAuthentication[]).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApiRestProvider implements ezpRestProviderInterface
{
    public function getRoutes()
    {
        $get = function ( $action ) { return array( 'http-get' => $action ); };
        $routes = array(
            'expContentApiVersion' => array( '/version', 'version' ),
            'expContentApiOpenapi' => array( '/openapi.json', 'openapi' ),
            'expContentApiClasses' => array( '/classes', 'classes' ),
            'expContentApiClass' => array( '/classes/:identifier', 'class' ),
            'expContentApiClassItems' => array( '/classes/:identifier/items', 'classItems' ),
            'expContentApiContentRemote' => array( '/content/remote/:remoteId', 'contentByRemoteId' ),
            'expContentApiContent' => array( '/content/:contentId', 'content' ),
            'expContentApiLocation' => array( '/locations/:locationId', 'location' ),
            'expContentApiChildren' => array( '/locations/:locationId/children', 'children' ),
            'expContentApiResolve' => array( '/resolve', 'resolve' ),
            'expContentApiSearch' => array( '/search', 'search' ),
        );
        $answer = array();
        foreach ( $routes as $name => $route )
            $answer[$name] = new ezpRestVersionedRoute( new ezpMvcRailsRoute( $route[0], 'expContentApiRestController', $get( $route[1] ) ), expContentApi::VERSIONS );
        // the operations of the feature sets switched on (rest.ini [ApiOperationSettings])
        if ( class_exists( 'expApiOperationRestController' ) )
            $answer += expApiOperationRestController::routes();
        return $answer;
    }

    public function getViewController()
    {
        return new expGraphQLRestViewController();
    }
}

?>
