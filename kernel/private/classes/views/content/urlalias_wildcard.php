<?php
/**
 * The code of kernel/content/urlalias_wildcard.php, moved into a class (#207 stage 1). The file kernel/content/urlalias_wildcard.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/content/urlalias_wildcard.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Content
{

class UrlaliasWildcard extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $Module =& $Params['Module'];
        $http = \eZHTTPTool::instance();

        // the search form without scripts (POST): to the canonical /(q)/ address, the kind kept (view parameters only)
        if ( \expViewParameters::redirectsPost( $_POST, array( 'q' ) ) )
        {
            $userParameters = isset( $scope['Params']['UserParameters'] ) ? (array)$scope['Params']['UserParameters'] : array();
            $kind = UrlaliasGlobal::kindKey( isset( $userParameters['kind'] ) ? $userParameters['kind'] : '' );
            return \expViewParameters::redirect( 'content/urlwildcards' . ( $kind !== 'all' ? '/(kind)/' . $kind : '' )
                . \expViewParameters::suffix( array( 'q' => \Exponential\View\Kernel\Url\ListView::searchText( \expViewParameters::posted( $_POST, 'q' ) ) ) ) );
        }

        $Offset = $Params['Offset'];
        if ( $Module->hasActionParameter( 'Offset' ) )
        {
            $Offset = $Module->actionParameter( 'Offset' );
        }

        $tpl = \eZTemplate::factory();
        $limit = 20;

        $infoCode = 'no-errors'; // This will be modified if info/warning is given to user.
        $infoData = array(); // Extra parameters can be added to this array
        $wildcardSrcText = false;
        $wildcardDstText = false;
        $wildcardType = false;

        if ( $Module->isCurrentAction( 'RemoveAllWildcards' ) )
        {
            $infoCode = self::removeWildcards( null );
        }
        else if ( $Module->isCurrentAction( 'RemoveWildcard' ) )
        {
            if ( $http->hasPostVariable( 'WildcardIDList' ) )
                $infoCode = self::removeWildcards( $http->postVariable( 'WildcardIDList' ) );
        }
        else if ( $Module->isCurrentAction( 'NewWildcard' ) )
        {
            $wildcardSrcText = ltrim( trim( $Module->actionParameter( 'WildcardSourceText' ) ), '/' );
            $wildcardDstText = trim( $Module->actionParameter( 'WildcardDestinationText' ) );
            $wildcardType = $http->hasPostVariable( 'WildcardType' ) && strlen( trim( $http->postVariable( 'WildcardType' ) ) ) > 0;
            list( $infoCode, $infoData ) = self::createWildcard( $wildcardSrcText, $wildcardDstText, $wildcardType );
            // the form keeps the texts unless the wildcard was made
            if ( $infoCode === 'feedback-wildcard-created' )
            {
                $wildcardSrcText = false;
                $wildcardDstText = false;
                $wildcardType = false;
            }
        }

        self::audit( $infoCode, $infoData );

        // User preferences
        $limitList = array( array( 'id'    => 1,
                                   'value' => 10 ),
                            array( 'id'    => 2,
                                   'value' => 25 ),
                            array( 'id'    => 3,
                                   'value' => 50 ),
                            array( 'id'    => 4,
                                   'value' => 100 ) );
        $limitID = \eZPreferences::value( 'admin_urlwildcard_list_limit' );
        $limitValues = array();
        foreach ( $limitList as $limitEntry )
        {
            $limitIDs[]                     = $limitEntry['id'];
            $limitValues[$limitEntry['id']] = $limitEntry['value'];
        }
        if ( !in_array( $limitID, $limitIDs ) )
        {
            $limitID = 2;
        }

        // A search over pattern and destination and the kind of wildcard, both off the address
        $search = \Exponential\View\Kernel\Url\ListView::searchText( \expViewParameters::text( $scope['Params'], 'q', 'Query' ) );
        $userParameters = isset( $scope['Params']['UserParameters'] ) ? (array)$scope['Params']['UserParameters'] : array();
        $kind = UrlaliasGlobal::kindKey( isset( $userParameters['kind'] ) ? $userParameters['kind'] : '' );
        // An address to try against the wildcards, and what it gives: posted by the Try form and answered on the page
        // (an address holds "/", which a view parameter cannot carry; it changes nothing, so it needs no redirect)
        $testText = \Exponential\View\Kernel\Url\ListView::searchText( $http->hasPostVariable( 'test' ) ? $http->postVariable( 'test' ) : '' );
        $testResult = false;

        // Fetch wildcads
        $wildcardsLimit = $limitValues[$limitID];
        $wildcardsCount = \eZURLWildcard::fetchListCount();
        $wildcardsTotalCount = (int)$wildcardsCount;
        if ( !is_numeric( $Offset ) || $Offset < 0 )
            $Offset = 0;
        $Offset = (int)$Offset;
        if ( $search === '' && $kind === 'all' )
        {
            // check offset, it can be out of range if some wildcards were removed.
            if ( $Offset >= $wildcardsCount )
            {
                $Offset = 0;
            }
            $wildcardList = \eZURLWildcard::fetchList( $Offset, $wildcardsLimit );
        }
        else
        {
            // the search and the kind are conditions of the query: one count and one page query
            $type = self::typeOfKind( $kind );
            $wildcardsCount = \eZURLWildcard::fetchFilteredListCount( $search !== '' ? $search : null, $type );
            if ( $Offset >= $wildcardsCount )
                $Offset = 0;
            $wildcardList = \eZURLWildcard::fetchFilteredList( $Offset, $wildcardsLimit, $search !== '' ? $search : null, $type );
        }

        if ( $testText !== '' )
        {
            $rows = \eZURLWildcard::fetchList( false, false, false );
            $testResult = self::firstMatch( is_array( $rows ) ? $rows : array(), $testText );
            if ( $testResult )
            {
                $resolved = \eZURLAliasML::urlToAction( $testResult['destination'] );
                if ( !$resolved )
                {
                    $elements = \eZURLAliasML::fetchByPath( $testResult['destination'] );
                    $resolved = $elements ? $elements[0]->attribute( 'action' ) : false;
                }
                $testResult['resolves'] = $resolved ? \eZURLAliasML::actionToUrl( $resolved ) : false;
                $testResult['external'] = (bool)preg_match( '#^[a-z][a-z0-9+.-]*://#i', $testResult['destination'] );
            }
        }

        $viewParameters = array( 'offset' => $Offset );
        if ( $kind !== 'all' )
            $viewParameters['kind'] = $kind;


        $path = array();
        $path[] = array( 'url'  => false,
                         'text' => \ezpI18n::tr( 'kernel/content/urlalias_wildcard', 'URL wildcard aliases' ) );

        $tpl->setVariable( 'wildcard_list', $wildcardList );
        $tpl->setVariable( 'wildcards_limit', $wildcardsLimit );
        $tpl->setVariable( 'wildcards_count', $wildcardsCount );
        $tpl->setVariable( 'info_code', $infoCode );
        $tpl->setVariable( 'info_data', $infoData );
        $tpl->setVariable( 'wildcardSourceText', $wildcardSrcText );
        $tpl->setVariable( 'wildcardDestinationText', $wildcardDstText );
        $tpl->setVariable( 'wildcardType', $wildcardType );
        $tpl->setVariable( 'limitList', $limitList );
        $tpl->setVariable( 'limitID', $limitID );
        $tpl->setVariable( 'view_parameters', $viewParameters );
        // since 6.0.15: the search, the kind, how many there are in all and the address tried
        $tpl->setVariable( 'wildcards_total_count', $wildcardsTotalCount );
        $tpl->setVariable( 'wildcard_search', $search );
        $tpl->setVariable( 'wildcard_search_suffix', \expViewParameters::suffix( array( 'q' => $search ) ) );
        $tpl->setVariable( 'wildcard_kind', $kind );
        $tpl->setVariable( 'wildcard_test', $testText );
        $tpl->setVariable( 'wildcard_test_result', $testResult );

        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:content/urlalias_wildcard.tpl' );
        $Result['path'] = $path;

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }

    /**
     * The placeholders of a destination ({1}, {2} ...) that the pattern has no * for, in ascending order. Each *
     * of the pattern is one placeholder, counted from 1.
     *
     * @param string $source
     * @param string $destination
     * @return int[]
     */
    public static function unknownPlaceholders( $source, $destination )
    {
        $stars = substr_count( (string)$source, '*' );
        preg_match_all( '#{([0-9]+)}#', (string)$destination, $matches );
        $unknown = array();
        foreach ( $matches[1] as $number )
        {
            $number = (int)$number;
            if ( ( $number < 1 || $number > $stars ) && !in_array( $number, $unknown, true ) )
                $unknown[] = $number;
        }
        sort( $unknown );
        return $unknown;
    }

    /**
     * The regular expression a wildcard pattern is matched with, as eZURLWildcard builds it: each * is any text,
     * the rest is literal, matched from the start of the address without regard to case.
     *
     * @param string $source
     * @return string
     */
    public static function patternRegexp( $source )
    {
        $parts = array();
        foreach ( explode( '*', (string)$source ) as $part )
            $parts[] = preg_quote( $part, '#' );
        return '#^' . implode( '(.*)', $parts ) . '#i';
    }

    /**
     * The replacement a destination becomes, as eZURLWildcard builds it: {n} is the text of the n-th *.
     *
     * @param string $destination
     * @return string
     */
    public static function destinationReplacement( $destination )
    {
        $pieces = preg_split( '#{([0-9]+)}#', (string)$destination, -1, PREG_SPLIT_DELIM_CAPTURE );
        $replacement = '';
        foreach ( $pieces as $index => $piece )
            $replacement .= ( $index % 2 ) == 0 ? $piece : '${' . $piece . '}';
        return $replacement;
    }

    /**
     * The first wildcard an address matches, in the order the wildcard cache tries them (the database's), and
     * the address it is turned into. The address is cleaned the way requests are: no leading or trailing slash.
     *
     * @param array $wildcards rows with id, source_url, destination_url, type
     * @param string $address
     * @return array|false id, source, destination (the translated address), type, pattern_destination
     */
    public static function firstMatch( array $wildcards, $address )
    {
        $address = trim( (string)$address, '/ ' );
        foreach ( $wildcards as $wildcard )
        {
            $regexp = self::patternRegexp( $wildcard['source_url'] );
            if ( preg_match( $regexp, $address ) )
            {
                return array( 'id' => (int)$wildcard['id'],
                              'source' => (string)$wildcard['source_url'],
                              'pattern_destination' => (string)$wildcard['destination_url'],
                              'destination' => preg_replace( $regexp, self::destinationReplacement( $wildcard['destination_url'] ), $address ),
                              'type' => (int)$wildcard['type'] );
            }
        }
        return false;
    }

    /**
     * The wildcard types of a kind: the forward types (301 and the temporary 302) for redirect, TYPE_DIRECT for
     * direct, null for all.
     *
     * @param string $kind see UrlaliasGlobal::kindKey()
     * @return int|int[]|null
     */
    public static function typeOfKind( $kind )
    {
        if ( $kind === 'redirect' )
            return array( \eZURLWildcard::TYPE_FORWARD, \eZURLWildcard::TYPE_FORWARD_TEMPORARY );
        if ( $kind === 'direct' )
            return \eZURLWildcard::TYPE_DIRECT;
        return null;
    }
    /**
     * Removes wildcards, as "Remove selected" and "Remove all" of the page do (also the API's
     * urlaliases.wildcards.remove), and expires the wildcard cache.
     *
     * @param array|null $ids wildcard ids; null: every wildcard
     * @return string feedback-wildcard-removed-all or feedback-wildcard-removed
     */
    public static function removeWildcards( $ids )
    {
        if ( $ids === null )
        {
            \eZURLWildcard::removeAll();
            \eZURLWildcard::expireCache();
            return "feedback-wildcard-removed-all";
        }
        \eZURLWildcard::removeByIDs( $ids );
        \eZURLWildcard::expireCache();
        return "feedback-wildcard-removed";
    }

    /**
     * Creates a wildcard, as "Create" of the page does (also the API's urlaliases.wildcards.add), and expires the
     * wildcard cache.
     *
     * @param string $source the pattern, without a leading /
     * @param string $destination
     * @param bool $redirect forward (the visitor is redirected) instead of direct
     * @return array( info code, info data ): feedback-wildcard-created, feedback-wildcard-exists (wildcard_src_url,
     *               wildcard_dst_url), error-no-wildcard-text, error-no-wildcard-destination-text,
     *               error-wildcard-placeholder (placeholders, stars)
     */
    public static function createWildcard( $source, $destination, $redirect )
    {
        $infoData = array();
        $source = ltrim( trim( (string)$source ), '/' );
        $destination = trim( (string)$destination );
        if ( strlen( $source ) == 0 )
            return array( "error-no-wildcard-text", $infoData );
        if ( strlen( $destination ) == 0 )
            return array( "error-no-wildcard-destination-text", $infoData );
        if ( $unknown = self::unknownPlaceholders( $source, $destination ) )
        {
            // {3} with two * in the pattern is replaced by nothing: the wildcard would send visitors to a
            // destination with a part missing
            $infoData['placeholders'] = '{' . implode( '}, {', $unknown ) . '}';
            $infoData['stars'] = substr_count( $source, '*' );
            return array( "error-wildcard-placeholder", $infoData );
        }
        $wildcard = \eZURLWildcard::fetchBySourceURL( $source, false );
        if ( $wildcard )
        {
            $infoData['wildcard_src_url'] = $source;
            $infoData['wildcard_dst_url'] = $wildcard['destination_url'];
            return array( "feedback-wildcard-exists", $infoData );
        }
        $row = array(
            'source_url' => $source,
            'destination_url' => $destination,
            'type' => $redirect ? \eZURLWildcard::TYPE_FORWARD : \eZURLWildcard::TYPE_DIRECT );

        $wildcard = new \eZURLWildcard( $row );
        $wildcard->store();

        \eZURLWildcard::expireCache();

        $infoData['wildcard_src_url'] = $source;
        $infoData['wildcard_dst_url'] = $destination;
        return array( "feedback-wildcard-created", $infoData );
    }

    /**
     * Audit (doc/eng-us/bc/6.0/audit.md, content.urlalias.change): a wildcard added or removed.
     *
     * @param string $infoCode
     * @param array $infoData
     */
    public static function audit( $infoCode, array $infoData )
    {
        if ( class_exists( 'expAuditHook' ) && in_array( $infoCode, array( 'feedback-removed-all', 'feedback-removed', 'feedback-alias-created',
                                                                           'feedback-alias-cleanup', 'feedback-wildcard-removed-all',
                                                                           'feedback-wildcard-removed', 'feedback-wildcard-created' ), true ) )
            \expAuditHook::emit( 'content.urlalias.change', function () use ( $infoCode, $infoData ) {
                $removed = strpos( $infoCode, 'removed' ) !== false;
                $alias = isset( $infoData['wildcard_src_url'] ) ? (string)$infoData['wildcard_src_url'] : null;
                return array( 'object' => array( 'type' => 'wildcard', 'id' => $alias !== null ? $alias : $infoCode ),
                              'target' => null,
                              'verb' => $removed ? 'remove' : 'add',
                              'before' => $removed ? array( 'removed' => $infoCode === 'feedback-removed-all' || $infoCode === 'feedback-wildcard-removed-all' ? 'all' : 'selected' ) : null,
                              'after' => $removed ? null : array( 'alias' => $alias,
                                                                  'cleaned_from' => isset( $infoData['orig_alias'] ) ? (string)$infoData['orig_alias'] : null ) );
            } );
    }
}

}
