<?php
/**
 * The custom tags stored content uses (exp:customtag:scan, the usage report of the custom tag catalogue): for each tag
 * name its occurrences, the objects holding it, the attributes seen with sample values and a guessed type, and
 * whether the site defines it (listed, library tag, alias) — so unknown tags are found before they surprise anyone,
 * and an old tag can be turned into a library tag from what the content really holds. Reads only.
 *
 *   $scanner = new expCustomTagScanner();
 *   foreach ( $rows as $row ) $scanner->add( $row['data_text'], $row['contentobject_id'] );
 *   $report = $scanner->report();
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagScanner
{
    /** Sample values kept per attribute */
    const SAMPLES = 3;

    /** @var array name => array( occurrences, objects => (id => true), attributes => (name => (count, samples, types)) ) */
    protected $tags = array();

    /** @var int texts read */
    protected $texts = 0;

    /** @var int texts that could not be read */
    protected $unreadable = 0;

    /**
     * Counts the custom tags of one stored text (loaded without a DTD, entities or network access).
     *
     * @param string $xml
     * @param int $objectID
     */
    public function add( $xml, $objectID = 0 )
    {
        $this->texts++;
        if ( !is_string( $xml ) || strpos( $xml, '<custom' ) === false )
            return;
        $dom = new DOMDocument( '1.0', 'utf-8' );
        $previous = libxml_use_internal_errors( true );
        $ok = $dom->loadXML( $xml, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( !$ok || $dom->doctype )
        {
            $this->unreadable++;
            return;
        }
        foreach ( $dom->getElementsByTagName( 'custom' ) as $element )
        {
            $name = $element->getAttribute( 'name' );
            if ( !isset( $this->tags[$name] ) )
                $this->tags[$name] = array( 'occurrences' => 0, 'objects' => array(), 'attributes' => array() );
            $tag =& $this->tags[$name];
            $tag['occurrences']++;
            $tag['objects'][(int)$objectID] = true;
            foreach ( $element->attributes as $attribute )
            {
                if ( $attribute->prefix !== 'custom' )
                    continue;
                $attributeName = $attribute->localName;
                if ( !isset( $tag['attributes'][$attributeName] ) )
                    $tag['attributes'][$attributeName] = array( 'count' => 0, 'samples' => array(), 'types' => array() );
                $seen =& $tag['attributes'][$attributeName];
                $seen['count']++;
                $value = $attribute->value;
                if ( count( $seen['samples'] ) < self::SAMPLES && !in_array( $value, $seen['samples'], true ) )
                    $seen['samples'][] = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 60, 'UTF-8' ) : substr( $value, 0, 60 );
                $type = self::guessType( $value );
                $seen['types'][$type] = ( $seen['types'][$type] ?? 0 ) + 1;
                unset( $seen );
            }
            unset( $tag );
        }
    }

    /**
     * The report: tags sorted by occurrences, each with what the site defines for it.
     *
     * @param expCustomTagRegistry|null $registry
     * @param string[]|null $available [CustomTagSettings] AvailableCustomTags[] (content.ini's when null)
     * @return array( 'texts' => int, 'unreadable' => int, 'tags' => list of array( name, occurrences, objects, status,
     *               canonical, attributes => list of array( name, count, type, samples, declared ) ) )
     */
    public function report( $registry = null, $available = null )
    {
        if ( $available === null && class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'content.ini' );
            $available = $ini->hasVariable( 'CustomTagSettings', 'AvailableCustomTags' ) ? (array)$ini->variable( 'CustomTagSettings', 'AvailableCustomTags' ) : array();
        }
        $available = array_flip( array_map( 'strval', (array)$available ) );
        $registry = $registry instanceof expCustomTagRegistry ? $registry : ( class_exists( 'expCustomTagRegistry' ) ? expCustomTagRegistry::instance() : null );
        $rows = array();
        foreach ( $this->tags as $name => $tag )
        {
            $name = (string)$name;
            $definition = $registry ? $registry->resolve( $name ) : null;
            $canonical = $definition ? $definition->name() : null;
            $own = $registry ? $registry->definition( $name ) : null;
            if ( isset( $available[$name] ) )
                $status = $own && $own->isLibrary() ? 'library' : 'listed';
            else if ( $canonical !== null && $canonical !== $name )
                $status = 'alias';
            else
                $status = 'unknown';
            $declared = array();
            if ( $definition )
                $declared = $definition->isLibrary() ? $definition->storableAttributeNames() : (array)$definition->get( 'custom_attributes', array() );
            $attributes = array();
            foreach ( $tag['attributes'] as $attributeName => $seen )
            {
                arsort( $seen['types'] );
                $attributes[] = array( 'name' => (string)$attributeName, 'count' => $seen['count'], 'type' => (string)key( $seen['types'] ),
                                       'samples' => $seen['samples'], 'declared' => in_array( (string)$attributeName, $declared, true ) );
            }
            $rows[] = array( 'name' => $name, 'occurrences' => $tag['occurrences'], 'objects' => count( $tag['objects'] ),
                             'status' => $status, 'canonical' => $canonical, 'attributes' => $attributes );
        }
        usort( $rows, function ( $a, $b ) { return $b['occurrences'] <=> $a['occurrences'] ?: strcmp( $a['name'], $b['name'] ); } );
        return array( 'texts' => $this->texts, 'unreadable' => $this->unreadable, 'tags' => $rows );
    }

    /**
     * The attribute type a stored value looks like (expCustomTagAttribute::TYPES).
     *
     * @param string $value
     * @return string
     */
    public static function guessType( $value )
    {
        $value = trim( (string)$value );
        if ( in_array( expCustomTagEscaper::lower( $value ), array( 'true', 'false', 'yes', 'no', 'on', 'off' ), true ) )
            return 'boolean';
        if ( preg_match( '/^-?[0-9]+(\.[0-9]+)?$/', $value ) )
            return 'number';
        if ( preg_match( '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $value ) )
            return 'date';
        if ( preg_match( '#^(https?:|mailto:|/)#i', $value ) )
            return 'url';
        if ( strpos( $value, "\n" ) !== false || strlen( $value ) > 120 )
            return 'textarea';
        return 'text';
    }

    /**
     * Reads every current-version rich text of the database that holds a custom tag, in batches.
     *
     * @param int $batch
     * @return int texts read
     */
    public function scanDatabase( $batch = 500 )
    {
        $db = eZDB::instance();
        $lastID = 0;
        $read = 0;
        do
        {
            $rows = $db->arrayQuery( "SELECT a.id, a.contentobject_id, a.data_text
                                      FROM ezcontentobject_attribute a, ezcontentobject o
                                      WHERE a.contentobject_id = o.id AND a.version = o.current_version
                                        AND a.data_type_string = 'ezxmltext' AND a.data_text LIKE '%<custom%'
                                        AND a.id > " . (int)$lastID . "
                                      ORDER BY a.id", array( 'limit' => (int)$batch ) );
            foreach ( (array)$rows as $row )
            {
                $this->add( $row['data_text'], (int)$row['contentobject_id'] );
                $lastID = (int)$row['id'];
                $read++;
            }
        }
        while ( is_array( $rows ) && count( $rows ) === (int)$batch );
        return $read;
    }
}
