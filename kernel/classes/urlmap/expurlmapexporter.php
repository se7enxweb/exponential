<?php
/**
 * File containing the expUrlMapExporter class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The URL map of an installation as rows (expUrlMapRow), for every writer of expUrlMapFormats:
 *
 *   $rows = ( new expUrlMapExporter() )->export( array( 'kinds' => array( 'alias', 'wildcard', 'redirect' ) ) );
 *   expUrlMapFormats::writeFile( 'url-map.xlsx', $rows );
 *
 * - alias: the global URL aliases of the URL translator (is_alias, an action that is not a node's: module URLs and
 *   other addresses) as redirect or alias rows; with include_node_aliases also the custom aliases of nodes (target
 *   node:<id>). One row per language of the alias (its language column), "always available" ones without one.
 * - wildcard: every URL wildcard (wildcard-forward, wildcard-forward-temporary, wildcard-direct)
 * - redirect: the redirects of exp_url_redirect, with their siteaccess (* for one of every siteaccess), language and
 *   status
 *
 * Filters: kinds (alias, wildcard, redirect; default all), siteaccess and language (for redirects and aliases; the
 * aliases and wildcards themselves have no siteaccess). Import of the export gives the same entries again.
 *
 * Aliases are written as visitors use them: an alias stored below the PathPrefix of the siteaccess (the option
 * visitor_siteaccess, default the siteaccess filter, else the default siteaccess) is written without the prefix and
 * with that siteaccess in its siteaccess column, so importing it again stores it at the same place.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUrlMapExporter
{
    const KINDS = array( 'alias', 'wildcard', 'redirect' );

    /**
     * @param array $options kinds, siteaccess, language, include_node_aliases
     * @return expUrlMapRow[]
     */
    public function export( array $options = array() )
    {
        $options += array( 'kinds' => self::KINDS, 'siteaccess' => '', 'language' => '', 'include_node_aliases' => false, 'visitor_siteaccess' => null );
        $kinds = array_values( array_intersect( self::KINDS, (array)$options['kinds'] ) );
        $rows = array();
        if ( in_array( 'alias', $kinds, true ) )
        {
            $environment = new expUrlMapKernelEnvironment();
            $visitor = $options['visitor_siteaccess'] !== null ? (string)$options['visitor_siteaccess']
                     : ( (string)$options['siteaccess'] !== '' && $options['siteaccess'] !== '*' ? (string)$options['siteaccess'] : $environment->defaultSiteaccess() );
            $prefix = $visitor !== '' ? $environment->pathPrefix( $visitor ) : array( 'prefix' => '', 'exclude' => array() );
            foreach ( $this->aliases( (string)$options['language'], !empty( $options['include_node_aliases'] ) ) as $row )
                $rows[] = self::visitorRow( $row, $visitor, $prefix['prefix'], $prefix['exclude'] );
        }
        if ( in_array( 'wildcard', $kinds, true ) )
            $rows = array_merge( $rows, $this->wildcards() );
        if ( in_array( 'redirect', $kinds, true ) )
            $rows = array_merge( $rows, $this->redirects( (string)$options['siteaccess'], (string)$options['language'] ) );
        return $rows;
    }

    /**
     * @param string $language
     * @param bool $withNodeAliases
     * @return expUrlMapRow[]
     */
    protected function aliases( $language, $withNodeAliases )
    {
        $db = eZDB::instance();
        $types = $withNodeAliases ? "action_type <> 'nop'" : "action_type NOT IN ( 'nop', 'eznode' )";
        $list = $db->arrayQuery( "SELECT * FROM ezurlalias_ml WHERE is_alias = 1 AND is_original = 1 AND $types ORDER BY id" );
        $list = is_array( $list ) ? $list : array();
        if ( expExtraLanguageURLAlias::isOn() )
            $list = array_merge( $list, (array)$db->arrayQuery( "SELECT * FROM exp_urlalias WHERE is_alias = 1 AND is_original = 1 AND $types ORDER BY id" ) );
        $rows = array();
        foreach ( $list as $row )
        {
            list( $element ) = eZURLAliasML::objects( array( $row ) );
            $path = '/' . trim( (string)$element->getPath(), '/' );
            $action = (string)$row['action'];
            $nodeId = (int)eZURLAliasML::nodeIDFromAction( $action );
            $target = $nodeId ? 'node:' . $nodeId : '/' . ltrim( (string)eZURLAliasML::actionToUrl( $action ), '/' );
            $kind = (int)$row['alias_redirects'] ? expUrlMapRow::KIND_REDIRECT : expUrlMapRow::KIND_ALIAS;
            $locales = isset( $row['language_id'] ) ? array( eZContentLanguage::fetch( (int)$row['language_id'] )->attribute( 'locale' ) ) : self::locales( (int)$row['lang_mask'] );
            if ( $language !== '' )
                $locales = in_array( $language, $locales, true ) ? array( $language ) : array();
            foreach ( $locales ?: ( $language === '' ? array( '' ) : array() ) as $locale )
                $rows[] = new expUrlMapRow( $path, $target, $kind, '', $locale );
        }
        return $rows;
    }

    /**
     * An alias row in the visitor's form: below the siteaccess's PathPrefix, the path without it and the siteaccess
     * in its column; any other row as it is. Pure.
     *
     * @param expUrlMapRow $row
     * @param string $siteaccess
     * @param string $prefix
     * @param string[] $exclude
     * @return expUrlMapRow
     */
    public static function visitorRow( expUrlMapRow $row, $siteaccess, $prefix, array $exclude )
    {
        $path = $row->oldHost() === '' && $row->oldQuery() === '' && $row->siteaccess() === ''
              ? expUrlMapKernelEnvironment::unprefixedPath( $row->oldUrl(), $prefix, $exclude ) : null;
        if ( $path === null || $siteaccess === '' )
            return $row;
        return new expUrlMapRow( $path, $row->newUrl(), $row->kind(), $siteaccess, $row->language(), $row->note(), $row->line(), $row->status() );
    }

    /** @return expUrlMapRow[] */
    protected function wildcards()
    {
        $rows = array();
        foreach ( (array)eZURLWildcard::fetchList( false, false, false ) as $row )
        {
            $type = (int)$row['type'];
            $kind = $type === eZURLWildcard::TYPE_DIRECT ? expUrlMapRow::KIND_WILDCARD_DIRECT
                  : ( $type === eZURLWildcard::TYPE_FORWARD_TEMPORARY ? expUrlMapRow::KIND_WILDCARD_FORWARD_TEMPORARY : expUrlMapRow::KIND_WILDCARD_FORWARD );
            $destination = (string)$row['destination_url'];
            if ( !preg_match( '#^[a-z][a-z0-9+.\-]*://#i', $destination ) )
                $destination = '/' . ltrim( $destination, '/' );
            $rows[] = new expUrlMapRow( '/' . ltrim( (string)$row['source_url'], '/' ), $destination, $kind );
        }
        return $rows;
    }

    /**
     * @param string $siteaccess
     * @param string $language
     * @return expUrlMapRow[]
     */
    protected function redirects( $siteaccess, $language )
    {
        $conditions = array();
        if ( $siteaccess !== '' )
            $conditions['siteaccess'] = $siteaccess;
        if ( $language !== '' )
            $conditions['language'] = $language;
        $rows = array();
        foreach ( expUrlRedirect::fetchList( $conditions ) as $redirect )
        {
            $status = (int)$redirect->attribute( 'status' );
            $rows[] = new expUrlMapRow( $redirect->source(), (string)$redirect->attribute( 'target' ), expUrlMapRow::kindForStatus( false, $status ),
                                        ( (string)$redirect->attribute( 'siteaccess' ) !== '' ? (string)$redirect->attribute( 'siteaccess' ) : '*' ), (string)$redirect->attribute( 'language' ), '', 0,
                                        expUrlMapRow::statusColumn( $status ) );
        }
        return $rows;
    }

    /**
     * The locales of a language mask (without the always-available bit).
     *
     * @param int $mask
     * @return string[]
     */
    protected static function locales( $mask )
    {
        $out = array();
        foreach ( eZContentLanguage::fetchList() as $language )
        {
            if ( $mask & $language->mask() )
                $out[] = (string)$language->attribute( 'locale' );
        }
        return $out;
    }
}
