<?php
//
// Definition of ezjscServerFunctionsJs class
//
// Created on: <16-Jun-2008 00:00:00 ar>
//
// ## BEGIN COPYRIGHT, LICENSE AND WARRANTY NOTICE ##
// SOFTWARE NAME: eZ JSCore extension for eZ Publish
// SOFTWARE RELEASE: 1.x
// COPYRIGHT NOTICE: Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
// COPYRIGHT NOTICE: Copyright (C) 1999-2014 eZ Systems AS
// SOFTWARE LICENSE: GNU General Public License v2.0
// NOTICE: >
//   This program is free software; you can redistribute it and/or
//   modify it under the terms of version 2.0  of the GNU General
//   Public License as published by the Free Software Foundation.
//
//   This program is distributed in the hope that it will be useful,
//   but WITHOUT ANY WARRANTY; without even the implied warranty of
//   MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
//   GNU General Public License for more details.
//
//   You should have received a copy of version 2.0 of the GNU General
//   Public License along with this program; if not, write to the Free
//   Software Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
//   MA 02110-1301, USA.
//
//
// ## END COPYRIGHT, LICENSE AND WARRANTY NOTICE ##
//

/*
 * Some ezjscServerFunctions
 */

class ezjscServerFunctionsJs extends ezjscServerFunctions
{
    /**
     * Per-request caches for getIndexDir() / getDesignFile(); null means "not computed".
     * Static properties rather than function statics, so a persistent worker resets
     * them between requests and each siteaccess gets its own index dir and design bases.
     */
    protected static $cachedIndexDir = null;
    protected static $cachedDesignBases = null;
    protected static $cachedWwwDir = null;

    /**
     * Example function for returning time stamp + first function argument if present
     *
     * @param array $args
     * @return int|string
     */
    public static function time( $args )
    {
        if ( $args && isset( $args[0] ) )
            return htmlspecialchars( $args[0], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 ) . '_' . time();
        return time();
    }

    /**
     * Figures out where to load jQuery files from and prepends them to $packerFiles
     *
     * @param array $args
     * @param array $packerFiles ByRef list of files to pack (by ezjscPacker)
     * @return string Empty string, this function only modifies $packerFiles
     */
    public static function jquery( $args, &$packerFiles )
    {
        $ezjscoreIni = eZINI::instance( 'ezjscore.ini' );
        $scriptFiles = $ezjscoreIni->variable( 'eZJSCore', $ezjscoreIni->variable( 'eZJSCore', 'LoadFromCDN' ) === 'enabled' ? 'ExternalScripts' : 'LocalScripts' );
        $files = array( $scriptFiles['jquery'] );
        // jQuery Migrate right after jQuery, when one is named (expui names jQuery 4's while code moves to it)
        if ( !empty( $scriptFiles['jqueryMigrate'] ) )
        {
            $files[] = $scriptFiles['jqueryMigrate'];
        }
        $packerFiles = array_merge( $files, $packerFiles );
        return '';
    }

    /**
     * Figures out where to load jQueryUI files from and prepends them to $packerFiles
     *
     * @param array $args
     * @param array $packerFiles ByRef list of files to pack (by ezjscPacker)
     * @return string Empty string, this function only modifies $packerFiles
     */
    public static function jqueryUI( $args, &$packerFiles )
    {
        $ezjscoreIni = eZINI::instance( 'ezjscore.ini' );
        if ( $ezjscoreIni->variable( 'eZJSCore', 'LoadFromCDN' ) === 'enabled' )
        {
            $scriptFiles = $ezjscoreIni->variable( 'eZJSCore', 'ExternalScripts' );
            $packerFiles = array_merge( array( $scriptFiles['jqueryUI'] ), $packerFiles );
        }
        else
        {
            $scriptFiles = $ezjscoreIni->variable( 'eZJSCore', 'LocalScripts' );
            $packerFiles = array_merge( array( $scriptFiles['jqueryUI'] ), $packerFiles );
        }
        return '';
    }

    /**
     * Generates the JavaScript needed to do server calls directly from JavaScript in jQuery
     *
     * @param array $args
     * @return string jQuery JavaScript plugin string
     */
    public static function jqueryio( $args )
    {
        $rootUrl = self::getIndexDir();
        // the same separator ezjscore/call splits on (ezjscServerRouter::splitCallList())
        $separator = ezjscServerRouter::CALL_SEPARATOR;
        return "
(function($) {
    var _rootUrl = '$rootUrl', _serverUrl = _rootUrl + 'ezjscore/', _seperator = '$separator',
        _prefUrl = _rootUrl + 'user/preferences';

    // FIX: Ajax is broken on IE8 / IE7 on jQuery 1.4.x as it's trying to use the broken window.XMLHttpRequest object
    if ( window.XMLHttpRequest && window.ActiveXObject )
        $.ajaxSettings.xhr = function() { try { return new window.ActiveXObject('Microsoft.XMLHTTP'); } catch(e) {} };

    // (static) jQuery.ez() uses jQuery.post() (Or jQuery.get() if post paramer is false)
    //
    // @param string callArgs
    // @param object|array|string|false post Optional post values, uses get request if false or undefined
    // @param function Optional callBack
    function _ez( callArgs, post, callBack )
    {
        callArgs = callArgs.join !== undefined ? callArgs.join( _seperator ) : callArgs;
        var url = _serverUrl + 'call/';
        if ( post )
        {
            var _token = '', _tokenNode = document.getElementById('ezxform_token_js');
            if ( _tokenNode ) _token = _tokenNode.getAttribute('title');
            if ( post.join !== undefined )// support serializeArray() format
            {
                post.push( { 'name': 'ezjscServer_function_arguments', 'value': callArgs } );
                post.push( { 'name': 'ezxform_token', 'value': _token } );
            }
            else if ( typeof(post) === 'string' )// string
            {
                post += ( post ? '&' : '' ) + 'ezjscServer_function_arguments=' + callArgs + '&ezxform_token=' + _token;
            }
            else // object
            {
                post['ezjscServer_function_arguments'] = callArgs;
                post['ezxform_token'] = _token;
            }
            return $.post( url, post, callBack, 'json' );
        }
        return $.get( url + encodeURIComponent( callArgs ), {}, callBack, 'json' );
    };
    _ez.url = _serverUrl;
    _ez.root_url = _rootUrl;
    _ez.seperator = _seperator;
    $.ez = _ez;

    $.ez.setPreference = function( name, value )
    {
        var param = {'Function': 'set_and_exit', 'Key': name, 'Value': value};
            _tokenNode = document.getElementById( 'ezxform_token_js' );
        if ( _tokenNode )
            param.ezxform_token = _tokenNode.getAttribute( 'title' );

        return $.post( _prefUrl, param );
    };

    // Method version, for loading response into elements
    // NB: Does not use json (not possible with .load), so ezjscore/call will return string
    function _ezLoad( callArgs, post, selector, callBack )
    {
        callArgs = callArgs.join !== undefined ? callArgs.join( _seperator ) : callArgs;
        var url = _serverUrl + 'call/';
        if ( post )
        {
            post['ezjscServer_function_arguments'] = callArgs;
            post['ezxform_token'] = jQuery('#ezxform_token_js').attr('title');
        }
        else
            url += encodeURIComponent( callArgs );

        return this.load( url + ( selector ? ' ' + selector : '' ), post, callBack );
    };
    $.fn.ez = _ezLoad;
})(jQuery);
        ";
    }

    /**
     * Returns search results based on given post params
     *
     * @param mixed $args Only used if post parameter is not set
     *              0 => SearchStr
     *              1 => SearchOffset
     *              2 => SearchLimit (10 by default, max 50)
     * @return array
     */
    public static function search( $args )
    {
        $http = eZHTTPTool::instance();

        $searchStr = '';
        if ( $http->hasPostVariable( 'SearchStr' ) )
            $searchStr = is_string( $http->postVariable( 'SearchStr' ) ) ? trim( $http->postVariable( 'SearchStr' ) ) : '';
        else if ( isset( $args[0] ) )
            $searchStr = trim( (string)$args[0] );

        if ( $http->hasPostVariable( 'SearchOffset' ))
            $searchOffset = (int) $http->postVariable( 'SearchOffset' );
        else if ( isset( $args[1] ) )
            $searchOffset = (int) $args[1];
        else
            $searchOffset = 0;
        // a negative offset makes the search engine fail
        if ( $searchOffset < 0 )
            $searchOffset = 0;

        if ( $http->hasPostVariable( 'SearchLimit' ))
            $searchLimit = (int) $http->postVariable( 'SearchLimit' );
        else if ( isset( $args[2] ) )
            $searchLimit = (int) $args[2];
        else
            $searchLimit = 10;
        if ( $searchLimit < 1 )
            $searchLimit = 10;

        // Do not allow to search for more then x items at a time
        $ini = eZINI::instance();
        $maximumSearchLimit = (int) $ini->variable( 'SearchSettings', 'MaximumSearchLimit' );
        if ( $searchLimit > $maximumSearchLimit )
            $searchLimit = $maximumSearchLimit;

        // Prepare node encoding parameters
        $encodeParams = array();
        if ( self::hasPostValue( $http, 'EncodingLoadImages' ) )
            $encodeParams['loadImages'] = true;

        if ( self::hasPostValue( $http, 'EncodingFetchChildrenCount' ) )
            $encodeParams['fetchChildrenCount'] = true;

        if ( self::hasPostValue( $http, 'EncodingFetchSection' ) )
            $encodeParams['fetchSection'] = true;

        if ( self::hasPostValue( $http, 'EncodingFormatDate' ) )
            $encodeParams['formatDate'] = $http->postVariable( 'EncodingFormatDate' );

        if ( self::hasPostValue( $http, 'EncodingDataMap' ) )
            $encodeParams['dataMap'] = $http->postVariable( 'EncodingDataMap' );

        // Prepare search parameters
        $params = array( 'SearchOffset' => $searchOffset,
                         'SearchLimit' => $searchLimit,
                         'SortArray' => array( 'published', 0 ), // Legacy search engine uses SortArray
                         'SortBy' => self::searchSortBy() // eZ Find search method implementation uses SortBy
        );

        if ( self::hasPostValue( $http, 'SearchContentClassAttributeID' ) )
        {
             $params['SearchContentClassAttributeID'] = self::makePostIDArray( $http, 'SearchContentClassAttributeID' );
        }
        else if ( self::hasPostValue( $http, 'SearchContentClassID' ) )
        {
             $params['SearchContentClassID'] = self::makePostClassIDArray( $http, 'SearchContentClassID' );
        }
        else if ( self::hasPostValue( $http, 'SearchContentClassIdentifier' ) )
        {
             $params['SearchContentClassID'] = self::makePostClassIDArray( $http, 'SearchContentClassIdentifier' );
        }

        if ( self::hasPostValue( $http, 'SearchSubTreeArray' ) )
        {
             $params['SearchSubTreeArray'] = self::makePostIDArray( $http, 'SearchSubTreeArray' );
        }

        if ( self::hasPostValue( $http, 'SearchSectionID' ) )
        {
             $params['SearchSectionID'] = self::makePostIDArray( $http, 'SearchSectionID' );
        }

        if ( self::hasPostValue( $http, 'SearchDate' ) )
        {
             $params['SearchDate'] = (int) $http->postVariable( 'SearchDate' );
        }
        else if ( self::hasPostValue( $http, 'SearchTimestamp' ) )
        {
            $params['SearchTimestamp'] = self::makePostIDArray( $http, 'SearchTimestamp' );
            if ( !$params['SearchTimestamp'] )
                unset( $params['SearchTimestamp'] );
            else if ( !isset( $params['SearchTimestamp'][1] ) )
                $params['SearchTimestamp'] = $params['SearchTimestamp'][0];
        }

        if ( self::hasPostValue( $http, 'EnableSpellCheck' ) || self::hasPostValue( $http, 'enable-spellcheck', '0' ) )
        {
            $params['SpellCheck'] = array( true );
        }

        if ( self::hasPostValue( $http, 'GetFacets' ) || self::hasPostValue( $http, 'show-facets', '0' ) )
        {
            $params['facet'] = eZFunctionHandler::execute( 'ezfind', 'getDefaultSearchFacets', array() );
        }

        $result = array( 'SearchOffset' => $searchOffset,
                         'SearchLimit' => $searchLimit,
                         'SearchResultCount' => 0,
                         'SearchCount' => 0,
                         'SearchResult' => array(),
                         'SearchString' => $searchStr,
                         'SearchExtras' => array()
        );

        // Possibility to keep track of callback reference for use in js callback function
        if ( $http->hasPostVariable( 'CallbackID' ) )
            $result['CallbackID'] = $http->postVariable( 'CallbackID' );

        // Only search if there is something to search for
        if ( $searchStr )
        {
            $searchList = eZSearch::search( $searchStr, $params );

            $result['SearchResultCount'] = $searchList['SearchResult'] !== false ? count( $searchList['SearchResult'] ) : 0;
            $result['SearchCount'] = (int) $searchList['SearchCount'];
            $result['SearchResult'] = ezjscAjaxContent::nodeEncode( $searchList['SearchResult'], $encodeParams, false );

            // ezfind stuff
            if ( isset( $searchList['SearchExtras'] ) && $searchList['SearchExtras'] instanceof ezfSearchResultInfo )
            {
                if ( isset( $params['SpellCheck'] ) )
                    $result['SearchExtras']['spellcheck'] = $searchList['SearchExtras']->attribute( 'spellcheck' );


                if ( isset( $params['facet'] ) )
                {
                    $facetInfo = array();
                    $retrievedFacets = $searchList['SearchExtras']->attribute( 'facet_fields' );
                    $baseSearchUrl = "/content/search/";
                    eZURI::transformURI( $baseSearchUrl, false, 'full' );

                    foreach ( $params['facet'] as $key => $defaultFacet )
                    {
                        $facetData       = $retrievedFacets[$key];
                        $facetInfo[$key] = array( 'name' => $defaultFacet['name'], 'list' => array() );
                        if ( $facetData !== null )
                        {
                            foreach ( $facetData['nameList'] as $key2 => $facetName )
                            {
                                if ( $key2 != '' )
                                {
                                    $tmp = array( 'value' => $facetName );
                                    $tmp['url'] = $baseSearchUrl . '?SearchText=' . $searchStr . '&filter[]=' . $facetData['queryLimit'][$key2] . '&activeFacets[' . $defaultFacet['field'] . ':' . $defaultFacet['name'] . ']=' . $facetName;
                                    $tmp['count'] = $facetData['countList'][$key2];
                                    $facetInfo[$key]['list'][] = $tmp;
                                }
                            }
                        }
                    }
                    $result['SearchExtras']['facets'] = $facetInfo;
                }
            }//$searchList['SearchExtras'] instanceof ezfSearchResultInfo
        }// $searchStr

        return $result;
    }

    /**
     * Creates an array out of a post parameter, return empty array if post parameter is not set.
     * Splits string on ',' in case of comma seperated values.
     *
     * @param eZHTTPTool $http
     * @param string $key
     * @return array
     */
    protected static function makePostArray( eZHTTPTool $http, $key )
    {
        if ( $http->hasPostVariable( $key ) && $http->postVariable( $key ) !== '' )
        {
            $value = $http->postVariable( $key );
            if ( is_array( $value ) )
                return $value;
            elseif( strpos($value, ',') === false )
                return array( $value );
            else
                return explode( ',', $value );
        }
        return array();
    }

    /**
     * makePostArray() for ids: every value cast to an integer, and only those above 0 kept. The ids end up in
     * the search engine's query (eZ Find writes them into its filter queries), so nothing but an integer may get
     * there.
     *
     * @param eZHTTPTool $http
     * @param string $key
     * @return int[]
     */
    protected static function makePostIDArray( eZHTTPTool $http, $key )
    {
        $idList = array();
        foreach ( self::makePostArray( $http, $key ) as $value )
        {
            $id = is_scalar( $value ) ? (int)$value : 0;
            if ( $id > 0 )
                $idList[] = $id;
        }
        return $idList;
    }

    /**
     * makePostArray() for classes: a number is a class id (kept when above 0), a class identifier is looked up to its
     * id, anything else is left out. SearchContentClassID has always taken identifiers too (eZ Find looked them up),
     * and the engine gets only integers.
     *
     * @param eZHTTPTool $http
     * @param string $key
     * @return int[]
     */
    protected static function makePostClassIDArray( eZHTTPTool $http, $key )
    {
        $idList = array();
        $identifiers = array();
        foreach ( self::makePostArray( $http, $key ) as $value )
        {
            if ( !is_scalar( $value ) )
                continue;
            $value = trim( (string)$value );
            if ( ctype_digit( $value ) && (int)$value > 0 )
                $idList[] = (int)$value;
            else if ( preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $value ) )
                $identifiers[] = $value;
        }
        if ( $identifiers )
        {
            foreach ( (array)static::classIDsByIdentifiers( $identifiers ) as $id )
            {
                if ( is_scalar( $id ) && ctype_digit( (string)$id ) && (int)$id > 0 )
                    $idList[] = (int)$id;
            }
        }
        return array_values( array_unique( $idList ) );
    }

    /**
     * The ids of the classes named by $identifiers (unknown ones left out).
     *
     * @param string[] $identifiers
     * @return array
     */
    protected static function classIDsByIdentifiers( array $identifiers )
    {
        return eZContentClass::classIDByIdentifier( $identifiers );
    }

    /**
     * The sort order of search() for eZ Find: ezfind.ini [SearchSettings] SortBy[] (field => asc|desc, several
     * fields in order), as eZ Find's own search reads it. ezjscore ships SortBy[published]=desc, the order
     * search() always used; without the setting (no ezfind.ini at all, or an empty list) that order stays.
     * An entry that is not a field name with asc or desc is left out with a warning.
     *
     * With thanks to Mugo Web: portions derived from LoveStack (mugoweb/ezpublish-legacy, commits 3d2d337b0d and
     * 3af1ec3aee), Copyright (C) Mugo Web, GPL v2
     *
     * @return array
     */
    protected static function searchSortBy()
    {
        $default = array( 'published' => 'desc' );
        $ini = eZINI::instance( 'ezfind.ini' );
        if ( !$ini->hasVariable( 'SearchSettings', 'SortBy' ) )
            return $default;
        $sortBy = array();
        foreach ( (array)$ini->variable( 'SearchSettings', 'SortBy' ) as $field => $order )
        {
            $order = strtolower( trim( (string)$order ) );
            $field = trim( (string)$field );
            if ( !preg_match( '#^[A-Za-z0-9_][A-Za-z0-9_./:-]*$#', $field ) || ( $order !== 'asc' && $order !== 'desc' ) )
            {
                eZDebug::writeWarning( "ezfind.ini [SearchSettings] SortBy: '$field' is not a field with asc or desc and is left out", __METHOD__ );
                continue;
            }
            $sortBy[$field] = $order;
        }
        return $sortBy ? $sortBy : $default;
    }

    /**
     * Checks if a post variable exitst and has a value
     *
     * @param eZHTTPTool $http
     * @param string $key
     * @return bool
     */
    protected static function hasPostValue( eZHTTPTool $http, $key, $falseValue = '' )
    {
        return $http->hasPostVariable( $key ) && $http->postVariable( $key ) !== $falseValue;
    }

    /**
     * Reimp
     *
     * @param string $fn FunctionName to get cache time for
     * @return int -1 if function does not support caching, eg: jquery & jqueryUI
     */
    public static function getCacheTime( $fn )
    {
        // Functions that always needs to be executed, since they append other files dynamically
        if ( $fn === 'jquery' || $fn === 'jqueryUI' )
            return -1;

        static $mtime = null;
        if ( $mtime === null )
        {
            $mtime = filemtime( __FILE__ );
        }
        return $mtime;
    }

    /**
     * Internal function to get current index dir
     *
     * @return string
     */
    protected static function getIndexDir()
    {
        if ( self::$cachedIndexDir === null )
        {
            self::$cachedIndexDir = eZSys::indexDir() . '/';
        }
        return self::$cachedIndexDir;
    }

    /**
     * Internal function to get current index dir
     *
     * @return string
     */
    protected static function getDesignFile( $file )
    {
        if ( self::$cachedDesignBases === null )
            self::$cachedDesignBases = eZTemplateDesignResource::allDesignBases();
        if ( self::$cachedWwwDir === null )
            self::$cachedWwwDir = eZSys::wwwDir() . '/';
        $wwwDir = self::$cachedWwwDir;

        $triedFiles = array();
        $match = eZTemplateDesignResource::fileMatch( self::$cachedDesignBases, '', $file, $triedFiles );
        if ( $match === false )
        {
            eZDebug::writeWarning( "Could not find: $file", __METHOD__ );
            return false;
        }
        return $wwwDir . htmlspecialchars( $match['path'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401 );
    }
}

?>
