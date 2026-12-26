<?php
/**
 * The shared part of the pages of Setup > Custom tags (customtag/catalog, tag, usage, presets): the scope a page
 * shows and writes, the messages carried over a redirect, and the page's result.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Customtag
{

abstract class Page extends \Exponential\Runnable\ModuleView
{
    /** The session key of the messages shown once after a redirect */
    const MESSAGES = 'ExpCustomTagMessages';

    /**
     * The scope of a request: the (scope) view parameter when it is known, else the first siteaccess that is not
     * an admin siteaccess, else settings/override.
     *
     * @param array $Params
     * @param array $scopes \expCustomTagAdmin::scopes()
     * @return string
     */
    public static function scopeOf( array $Params, array $scopes )
    {
        $asked = (string)\expViewParameters::get( $Params, 'scope', 'Scope' );
        if ( isset( $scopes[$asked] ) )
            return $asked;
        return self::defaultScope( $scopes );
    }

    /**
     * @param array $scopes
     * @return string the first siteaccess scope that is not an admin siteaccess, else 'global'
     */
    public static function defaultScope( array $scopes )
    {
        $admins = array();
        $ini = \eZINI::instance();
        if ( $ini->hasVariable( 'SiteAccessSettings', 'AdminSiteAccessList' ) )
            $admins = (array)$ini->variable( 'SiteAccessSettings', 'AdminSiteAccessList' );
        foreach ( array_keys( $scopes ) as $key )
        {
            if ( strpos( $key, 'siteaccess:' ) === 0 && !in_array( substr( $key, 11 ), $admins, true ) )
                return $key;
        }
        return 'global';
    }

    /**
     * The siteaccess of a scope ('' for settings/override).
     *
     * @param string $scope
     * @return string
     */
    public static function siteAccessOf( $scope )
    {
        return strpos( (string)$scope, 'siteaccess:' ) === 0 ? substr( $scope, 11 ) : '';
    }

    /**
     * Keeps a message for the next page of this session.
     *
     * @param string $kind ok, warn or bad
     * @param string $text
     * @param string $diff the change written (shown under the message)
     */
    protected static function remember( $kind, $text, $diff = '' )
    {
        $http = \eZHTTPTool::instance();
        $messages = $http->hasSessionVariable( self::MESSAGES ) ? (array)$http->sessionVariable( self::MESSAGES ) : array();
        $messages[] = array( 'kind' => (string)$kind, 'text' => (string)$text, 'diff' => (string)$diff );
        $http->setSessionVariable( self::MESSAGES, array_slice( $messages, -5 ) );
    }

    /**
     * The messages kept, once.
     *
     * @return array[] kind, text, diff
     */
    protected static function messages()
    {
        $http = \eZHTTPTool::instance();
        if ( !$http->hasSessionVariable( self::MESSAGES ) )
            return array();
        $messages = (array)$http->sessionVariable( self::MESSAGES );
        $http->removeSessionVariable( self::MESSAGES );
        return $messages;
    }

    /**
     * The message of a write (\expCustomTagAdmin::write(), \expCustomTagPresets::write()).
     *
     * @param array $result
     * @param string $done what was done, for the message
     */
    protected static function rememberWrite( array $result, $done )
    {
        if ( !$result['ok'] )
            self::remember( 'bad', \ezpI18n::tr( 'kernel/customtag', 'Nothing was written: %reason', null, array( '%reason' => $result['error'] ) ) );
        else if ( isset( $result['changed'] ) && !$result['changed'] )
            self::remember( 'warn', \ezpI18n::tr( 'kernel/customtag', 'The settings already said so; nothing was written.' ) );
        else
            self::remember( 'ok', \ezpI18n::tr( 'kernel/customtag', '%done Written to %file.', null, array( '%done' => $done, '%file' => $result['file'] ) ),
                            isset( $result['diff'] ) ? $result['diff'] : '' );
    }

    /**
     * The names and main nodes of objects (the samples of a usage report), in the order given.
     *
     * @param int[] $ids
     * @return array[] id, name, node_id (0 when the object has no node)
     */
    protected static function objects( array $ids )
    {
        $ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
        if ( !$ids )
            return array();
        $rows = \eZDB::instance()->arrayQuery( 'SELECT o.id, o.name, t.node_id FROM ezcontentobject o LEFT JOIN ezcontentobject_tree t'
                                             . ' ON t.contentobject_id = o.id AND t.node_id = t.main_node_id WHERE o.id IN ( ' . implode( ', ', $ids ) . ' )' );
        $byID = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $byID[(int)$row['id']] = array( 'id' => (int)$row['id'], 'name' => (string)$row['name'], 'node_id' => (int)$row['node_id'] );
        $out = array();
        foreach ( $ids as $id )
            $out[] = isset( $byID[$id] ) ? $byID[$id] : array( 'id' => $id, 'name' => '#' . $id, 'node_id' => 0 );
        return $out;
    }

    /**
     * The view's result: the page in the Setup tab with its path.
     *
     * @param string $template
     * @param \eZTemplate $tpl
     * @param array $path list of array( url, text ) after "Custom tags"
     * @return array
     */
    protected static function page( $template, \eZTemplate $tpl, array $path = array() )
    {
        $tpl->setVariable( 'messages', self::messages() );
        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:customtag/' . $template . '.tpl' );
        $Result['path'] = array_merge( array( array( 'url' => $path ? 'customtag/catalog' : false,
                                                     'text' => \ezpI18n::tr( 'kernel/customtag', 'Custom tags' ) ) ), $path );
        return $Result;
    }
}

}
