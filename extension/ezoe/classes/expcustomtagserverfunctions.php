<?php
/**
 * ezjscore server functions of the editors' custom tag catalog (expCustomTagEditorCatalog), called with
 * ezjscore/call (POST, form token):
 *
 *   expcustomtag::catalog[::<class>::<attribute>]    the tags of a field: { tags, families, color_tokens }
 *   expcustomtag::preview[::<class>::<attribute>]    POST tag, values (JSON object), text: { html, errors, stylesheets }
 *   expcustomtag::node::<node id>                    one node the user may read: [ node ]
 *   expcustomtag::nodes[::images]                    POST query: the nodes whose name contains it: [ node ]
 *
 * Only for signed-in users who may edit content. Guide: doc/eng-us/features/6.0/custom-tag-editors.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package ezoe
 */

class expCustomTagServerFunctions extends ezjscServerFunctions
{
    /**
     * @param array $args [ class identifier, attribute identifier ]
     * @return array
     */
    public static function catalog( $args )
    {
        self::requireEditor();
        return expCustomTagEditorCatalog::build( self::classAttribute( $args ) );
    }

    /**
     * @param array $args [ class identifier, attribute identifier ]
     * @return array
     */
    public static function preview( $args )
    {
        self::requireEditor();
        $http = eZHTTPTool::instance();
        $values = $http->hasPostVariable( 'values' ) ? json_decode( (string)$http->postVariable( 'values' ), true ) : array();
        $clean = array();
        foreach ( is_array( $values ) ? $values : array() as $name => $value )
        {
            if ( is_string( $name ) && ( is_scalar( $value ) || $value === null ) )
                $clean[$name] = (string)$value;
        }
        return expCustomTagEditorCatalog::preview(
            $http->hasPostVariable( 'tag' ) ? (string)$http->postVariable( 'tag' ) : '',
            $clean,
            $http->hasPostVariable( 'text' ) ? (string)$http->postVariable( 'text' ) : '',
            self::classAttribute( $args )
        );
    }

    /**
     * @param array $args [ node id ]
     * @return array
     */
    public static function node( $args )
    {
        self::requireEditor();
        return expCustomTagEditorCatalog::nodes( isset( $args[0] ) ? (string)(int)$args[0] : '' );
    }

    /**
     * @param array $args [ 'images' ] for image nodes only
     * @return array
     */
    public static function nodes( $args )
    {
        self::requireEditor();
        $http = eZHTTPTool::instance();
        $query = $http->hasPostVariable( 'query' ) ? (string)$http->postVariable( 'query' ) : '';
        if ( ctype_digit( trim( $query ) ) )
            $query = '';
        return expCustomTagEditorCatalog::nodes( $query, isset( $args[0] ) && $args[0] === 'images' );
    }

    /**
     * @param array $args
     * @return string|null
     */
    protected static function classAttribute( $args )
    {
        if ( isset( $args[0], $args[1] ) )
            return expCustomTagEditorCatalog::validClassAttribute( $args[0] . '/' . $args[1] );
        return null;
    }

    /**
     * Stops with an error for anyone who may not edit content.
     */
    protected static function requireEditor()
    {
        if ( !expCustomTagEditorCatalog::userMayUse() )
            throw new InvalidArgumentException( ezpI18n::tr( 'content/customtags', 'You may not use the custom tag catalog.' ) );
    }
}
