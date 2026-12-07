<?php
/**
 * The stable address of the OpenAPI document of the content API: GET /api/openapi.json (the same document as
 * /api/content/v1/openapi.json, for tools that look for it at the root of the API).
 *
 * Registered in rest.ini [ApiProvider] ProviderClass[openapi.json]=expContentApiSpecProvider.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApiSpecProvider implements ezpRestProviderInterface
{
    public function getRoutes()
    {
        $openapi = array( 'http-get' => 'openapi' );
        return array(
            'expContentApiSpec' => new ezpMvcRailsRoute( '', 'expContentApiRestController', $openapi ),
            'expContentApiSpecSlash' => new ezpMvcRailsRoute( '/', 'expContentApiRestController', $openapi ),
        );
    }

    public function getViewController()
    {
        return new expGraphQLRestViewController();
    }
}

?>
