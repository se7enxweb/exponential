<?php
/**
 * File containing the expCustomTagUsage class: which custom tags the published content uses (exp:customtag:scan and
 * the usage report of Setup > Custom tags).
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md ("Usage report")
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The scan reads the current version of every rich text (ezxmltext) attribute, in batches by attribute id, and counts
 * the <custom name="..."> elements in the stored XML. Read only: nothing is ever written to the content.
 *
 * The report says, per tag: how often it is used, in how many objects (and the first OBJECT_SAMPLE of them), whether
 * content.ini defines it (unknown tags render as plain text: a removed extension, a typo), the tag an alias resolves
 * to, and whether a library tag that is used is switched off (editors are no longer offered it; what is stored still
 * renders and stays editable).
 *
 * The last report is kept in the cache directory (customtags-usage.json) for the admin page; a scan from the page or
 * `./console exp:customtag:scan --save` writes it.
 */
class expCustomTagUsage
{
    /** The machine form of a report (--usage --json, the saved file) */
    const SCHEMA = 'exp-customtag-usage/1';

    /** Attributes read per database query */
    const BATCH = 500;

    /** Objects listed per tag */
    const OBJECT_SAMPLE = 20;

    /**
     * The tag names in a stored rich text with their counts.
     *
     * @param string $xml
     * @return int[] name => count
     */
    public static function tagsInXml( $xml )
    {
        $xml = (string)$xml;
        if ( strpos( $xml, '<custom' ) === false )
            return array();
        if ( !preg_match_all( '/<custom\b[^>]*?\bname="([^"]*)"/', $xml, $matches ) )
            return array();
        $out = array();
        foreach ( $matches[1] as $name )
        {
            $name = html_entity_decode( $name, ENT_QUOTES | ENT_XML1, 'UTF-8' );
            $out[$name] = isset( $out[$name] ) ? $out[$name] + 1 : 1;
        }
        return $out;
    }

    /**
     * A fresh collection of what a scan found.
     *
     * @return array
     */
    public static function start()
    {
        return array( 'tags' => array(), 'objects' => array(), 'attributes' => 0, 'attributes_with_tags' => 0 );
    }

    /**
     * Adds one attribute's text to a collection.
     *
     * @param array $found start()
     * @param int $objectID
     * @param string $xml
     */
    public static function add( array &$found, $objectID, $xml )
    {
        $found['attributes']++;
        $tags = self::tagsInXml( $xml );
        if ( !$tags )
            return;
        $found['attributes_with_tags']++;
        foreach ( $tags as $name => $count )
        {
            $found['tags'][$name] = ( isset( $found['tags'][$name] ) ? $found['tags'][$name] : 0 ) + $count;
            $found['objects'][$name][(int)$objectID] = true;
        }
    }

    /**
     * The report of a collection against the settings of a siteaccess.
     *
     * @param array $found start() after add()
     * @param expCustomTagRegistry $registry
     * @return array schema, scanned_at, attributes, attributes_with_tags, uses, tags (name => count),
     *               rows (name, count, objects, object_ids, defined, alias_of, library, off), unknown (names),
     *               off (names of library tags used and switched off)
     */
    public static function report( array $found, expCustomTagRegistry $registry )
    {
        $offered = $registry->offeredLibraryTags();
        $rows = array();
        $unknown = array();
        $off = array();
        arsort( $found['tags'] );
        foreach ( $found['tags'] as $name => $count )
        {
            $name = (string)$name;
            $definition = $registry->resolve( $name );
            $target = $registry->definition( $name ) ? null : $registry->aliasTarget( $name );
            // the registry knows exactly the tags of AvailableCustomTags[] and the aliases of library tags
            $defined = $definition !== null;
            $library = $defined && $definition->isLibrary();
            $isOff = $library && !in_array( $definition->name(), $offered, true );
            $ids = array_keys( isset( $found['objects'][$name] ) ? $found['objects'][$name] : array() );
            sort( $ids );
            $rows[$name] = array( 'name' => $name, 'count' => (int)$count, 'objects' => count( $ids ),
                                  'object_ids' => array_slice( $ids, 0, self::OBJECT_SAMPLE ), 'defined' => $defined,
                                  'alias_of' => $target !== null ? (string)$target : '', 'library' => $library, 'off' => $isOff );
            if ( !$defined )
                $unknown[] = $name;
            if ( $isOff )
                $off[] = $name;
        }
        return array( 'schema' => self::SCHEMA, 'scanned_at' => time(), 'attributes' => (int)$found['attributes'],
                      'attributes_with_tags' => (int)$found['attributes_with_tags'], 'uses' => array_sum( $found['tags'] ),
                      'tags' => array_map( 'intval', $found['tags'] ), 'rows' => $rows, 'unknown' => $unknown, 'off' => $off );
    }

    /**
     * Scans the current versions of every rich text attribute of the database.
     *
     * @param callable|null $progress called with the count of attributes read so far after each batch
     * @return array start() filled
     */
    public static function scanDatabase( $progress = null )
    {
        $db = eZDB::instance();
        $found = self::start();
        $lastID = 0;
        do
        {
            $rows = $db->arrayQuery( 'SELECT a.id, a.contentobject_id, a.data_text FROM ezcontentobject_attribute a, ezcontentobject o'
                                   . ' WHERE a.contentobject_id = o.id AND a.version = o.current_version'
                                   . " AND a.data_type_string = 'ezxmltext' AND a.id > " . (int)$lastID
                                   . ' ORDER BY a.id', array( 'limit' => self::BATCH, 'offset' => 0 ) );
            if ( !is_array( $rows ) )
                break;
            foreach ( $rows as $row )
            {
                $lastID = max( $lastID, (int)$row['id'] );
                self::add( $found, (int)$row['contentobject_id'], (string)$row['data_text'] );
            }
            if ( $progress !== null )
                call_user_func( $progress, $found['attributes'] );
        }
        while ( count( $rows ) === self::BATCH );
        return $found;
    }

    /**
     * Scans the database and reports against this request's content.ini.
     *
     * @return array report()
     */
    public static function scan()
    {
        return self::report( self::scanDatabase(), expCustomTagRegistry::instance() );
    }

    /**
     * @return string the file of the last report
     */
    public static function reportFile()
    {
        return rtrim( eZSys::cacheDirectory(), '/' ) . '/customtags-usage.json';
    }

    /**
     * Keeps a report for the admin page (atomically).
     *
     * @param array $report
     * @param string|null $file
     * @return bool
     */
    public static function save( array $report, $file = null )
    {
        $file = $file !== null ? $file : self::reportFile();
        $dir = dirname( $file );
        if ( !is_dir( $dir ) && !eZDir::mkdir( $dir, false, true ) && !is_dir( $dir ) )
            return false;
        $temporary = $file . '.' . getmypid() . '.tmp';
        if ( @file_put_contents( $temporary, json_encode( $report, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) === false )
            return false;
        return @rename( $temporary, $file );
    }

    /**
     * The last report kept, null when there is none (or it is not one).
     *
     * @param string|null $file
     * @return array|null
     */
    public static function load( $file = null )
    {
        $file = $file !== null ? $file : self::reportFile();
        if ( !is_file( $file ) )
            return null;
        $report = json_decode( (string)@file_get_contents( $file ), true );
        return is_array( $report ) && isset( $report['schema'] ) && $report['schema'] === self::SCHEMA ? $report : null;
    }
}
