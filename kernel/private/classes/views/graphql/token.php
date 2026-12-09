<?php
/**
 * File containing the graphql/token view: the form token of the session, for a server that draws a page for the
 * session (the React design react_media) and then asks the session end point graphql/query with it. A POST of a
 * signed-in session needs the session's form token (ezformtoken checks every POST of a signed-in user); a page of
 * the site carries it in its forms and its csrf-token meta tag, and this view gives the same value to whoever holds
 * the session cookie, as JSON:
 *
 *   GET <siteaccess>/graphql/token   200 {"token": "...", "field": "ezxform_token"}
 *                                    token null: no token is needed (no session, an anonymous user, ezformtoken off)
 *   404  the API is switched off here (graphql.ini)      400  anything but GET (and HEAD)
 *
 * Policy graphql/query, as the end point it is for. Never stored by a cache (private, no-store) and never readable
 * by another site: no CORS headers, so a page of another origin cannot read the answer (the same protection the
 * csrf-token meta tag of the PHP pages has). Nothing changes: the token is the one ezformtoken already writes.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\GraphQL
{

class Token extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        $source = new \expGraphQLAccountFormsSource();
        list( $status, $body ) = self::answer( strtoupper( (string)\eZSys::serverVariable( 'REQUEST_METHOD', true ) ),
                                               \expGraphQL::isEnabled(),
                                               function () use ( $source ) { return $source->formToken(); },
                                               $source->formTokenField() );
        if ( $status !== 200 )
            http_response_code( $status );
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Cache-Control: private, no-store' );
        header( 'X-Content-Type-Options: nosniff' );
        echo json_encode( $body, JSON_UNESCAPED_SLASHES );
        \eZExecution::cleanExit();
        return null;
    }

    /**
     * The answer (pure): GET or HEAD while the API is on gives the token of the session (read only then) and the
     * name of its field.
     *
     * @param string $method the request method
     * @param bool $enabled the GraphQL API is on in this siteaccess
     * @param callable $token () => string|null, the session's form token
     * @param string $field the name of the form token's field
     * @return array( int status, array body )
     */
    public static function answer( $method, $enabled, callable $token, $field )
    {
        if ( !$enabled )
            return array( 404, array( 'error' => 'The GraphQL API is switched off in this siteaccess.' ) );
        if ( $method !== 'GET' && $method !== 'HEAD' )
            return array( 400, array( 'error' => 'Ask for the form token with GET.' ) );
        $value = $token();
        return array( 200, array( 'token' => is_string( $value ) && $value !== '' ? $value : null, 'field' => (string)$field ) );
    }
}

}
?>
