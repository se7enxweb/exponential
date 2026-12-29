<?php
/**
 * File containing the expExtraLanguageFilter class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The conditions of eZContentLanguage::languagesSQLFilter() and sqlFilter() for a siteaccess that has an extra language
 * (expExtraLanguage). Every other siteaccess gets the bit arithmetic of eZContentLanguage and never comes here.
 *
 * An extra language has no bit, so the conditions need to know what a table holds, not only which column has the mask.
 * The kernel's own tables are known by name. A query that uses an alias names the kind of table (one of the constants);
 * without it the filter of the bits is used and a warning is written: the query works as before and leaves out what
 * exists in extra languages only.
 *
 * @package kernel
 */
final class expExtraLanguageFilter
{
    const OBJECT = 'object';
    const VERSION = 'version';
    const NAME = 'name';
    const ATTRIBUTE = 'attribute';

    /** The tables of the extension eztags: a keyword in an extra language has language_id 0 and its code, and counts when it is published */
    const TAG = 'tag';
    const TAG_KEYWORD = 'tag_keyword';

    /** Tables with bits only: their extra languages are in a table of its own, which their queries do not read yet */
    const BITS = 'bits';

    const TABLES = array(
        'ezcontentobject' => self::OBJECT,
        'ezcontentobject_version' => self::VERSION,
        'ezcontentobject_name' => self::NAME,
        'ezcontentobject_attribute' => self::ATTRIBUTE,
        'ezcontentclass' => self::BITS,
        'ezcontentclass_name' => self::BITS,
        'ezcobj_state' => self::BITS,
        'ezcobj_state_language' => self::BITS,
        'ezcobj_state_group' => self::BITS,
        'ezcobj_state_group_language' => self::BITS,
        'ezurlalias_ml' => self::BITS,
        'eztags' => self::TAG,
        'eztags_keyword' => self::TAG_KEYWORD,
    );

    /** kind => the columns with the object and its version */
    const VERSION_COLUMNS = array(
        self::OBJECT => array( 'id', 'current_version' ),
        self::VERSION => array( 'contentobject_id', 'version' ),
    );

    /** kind => table, column with the language code, columns that the rows of one thing in its languages share */
    const TRANSLATED = array(
        self::NAME => array( 'ezcontentobject_name', 'content_translation', array( 'contentobject_id', 'content_version' ) ),
        self::ATTRIBUTE => array( 'ezcontentobject_attribute', 'language_code', array( 'contentobject_id', 'version', 'contentclassattribute_id' ) ),
        self::TAG_KEYWORD => array( 'eztags_keyword', 'locale', array( 'keyword_id' ) ),
    );

    /** Oracle allows 1000 values in a list */
    const LIST_SIZE = 900;

    /** @var eZDBInterface */
    private $db;

    /** @var eZContentLanguage[] the most prioritized first */
    private $languages;

    /**
     * @param eZDBInterface $db
     * @param eZContentLanguage[] $languages the most prioritized first
     */
    public function __construct( $db, array $languages )
    {
        $this->db = $db;
        $this->languages = array_values( $languages );
    }

    /**
     * @param eZContentLanguage[] $languages
     * @return bool
     */
    public static function isNeeded( array $languages )
    {
        foreach ( $languages as $language )
            if ( $language->isExtra() )
                return true;
        return false;
    }

    /**
     * What $table holds.
     *
     * @param string $table a table or an alias
     * @param string|null $kind as the caller names it
     * @return string one of the constants; BITS, with a warning, when it is not known
     */
    public static function kind( $table, $kind = null )
    {
        if ( $kind !== null )
            return $kind;
        if ( isset( self::TABLES[$table] ) )
            return self::TABLES[$table];
        eZDebug::writeWarning( "The language filter does not know what \"$table\" is and leaves out extra languages. Name the kind of table in its last parameter.", __METHOD__ );
        return self::BITS;
    }

    /**
     * The rows that exist in one of the extra languages, to be put behind the condition of the bits with OR.
     *
     * @param string $table a table or an alias
     * @param string $kind
     * @return string|false false when the kind has none
     */
    public function existsSQL( $table, $kind )
    {
        if ( $kind === self::ATTRIBUTE )
            return "( $table.language_id = 0 AND " . $this->inSQL( "$table.language_code", $this->extraCodes() ) . ' )';
        if ( $kind === self::TAG )
            return "EXISTS ( SELECT 1 FROM eztags_keyword exp_tk WHERE exp_tk.keyword_id = $table.id AND exp_tk.language_id = 0 AND exp_tk.status = 1 AND " . $this->inSQL( 'exp_tk.locale', $this->extraCodes() ) . ' )';
        if ( !isset( self::VERSION_COLUMNS[$kind] ) )
            return false;
        list( $object, $version ) = self::VERSION_COLUMNS[$kind];
        $ids = array();
        foreach ( $this->languages as $language )
            if ( $language->isExtra() )
                $ids[] = (int)$language->attribute( 'id' );
        return "EXISTS ( SELECT 1 FROM exp_content_translation exp_ct
                         WHERE exp_ct.contentobject_id = $table.$object AND exp_ct.version = $table.$version AND " . $this->inSQL( 'exp_ct.language_id', $ids ) . ' )';
    }

    /**
     * The row in the most prioritized language from those the object or version exists in, else the always available one.
     *
     * Bits can be ranked by shifting them, codes cannot: the row is taken when there is no other of the same thing with a
     * better place in the list of languages.
     *
     * @param string $table a table or an alias
     * @param string $kind
     * @param string $listTable the table with the language mask
     * @param string $listColumn
     * @return string|false false when the kind has no codes
     */
    public function rankSQL( $table, $kind, $listTable, $listColumn )
    {
        if ( !isset( self::TRANSLATED[$kind] ) )
            return false;
        list( $realTable, $codeColumn, $keys ) = self::TRANSLATED[$kind];
        $same = array();
        foreach ( $keys as $key )
            $same[] = "exp_better.$key = $table.$key";
        $mask = "$listTable.$listColumn";
        return "\n ( " . $this->rowSQL( $table, $codeColumn, $mask, $kind ) . "\n   AND " . $this->placeSQL( $table, $codeColumn ) . ' <= ' . ( count( $this->languages ) + 1 ) .
               "\n   AND NOT EXISTS ( SELECT 1 FROM $realTable exp_better WHERE " . implode( ' AND ', $same ) .
               "\n     AND " . $this->rowSQL( 'exp_better', $codeColumn, $mask, $kind ) .
               "\n     AND " . $this->placeSQL( 'exp_better', $codeColumn ) . "\n       < " . $this->placeSQL( $table, $codeColumn ) . " ) ) \n";
    }

    /**
     * The name of a class in the best of the extra languages, unless it has one in a better language with a bit; else the
     * name of the row of ezcontentclass_name the query has.
     *
     * @param string $classTable the table ezcontentclass or its alias
     * @return string an expression
     */
    public function classNameSQL( $classTable )
    {
        $ids = array();
        $codes = array();
        $place = '';
        $placeByCode = '';
        foreach ( $this->languages as $index => $language )
        {
            if ( $language->isExtra() )
            {
                $ids[] = (int)$language->attribute( 'id' );
                $place .= ' WHEN ' . (int)$language->attribute( 'id' ) . ' THEN ' . ( $index + 1 );
            }
            else
            {
                $codes[] = $this->quote( $language->attribute( 'locale' ) );
                $placeByCode .= ' WHEN ' . $this->quote( $language->attribute( 'locale' ) ) . ' THEN ' . ( $index + 1 );
            }
        }
        $ofClass = function ( $table ) use ( $classTable ) {
            return "$table.contentclass_id = $classTable.id AND $table.contentclass_version = $classTable.version";
        };
        $sql = 'SELECT exp_cn.name FROM exp_class_translation exp_cn WHERE ' . $ofClass( 'exp_cn' ) . ' AND ' . $this->inSQL( 'exp_cn.language_id', $ids );
        if ( count( $ids ) > 1 )
            $sql .= "\n AND NOT EXISTS ( SELECT 1 FROM exp_class_translation exp_better WHERE " . $ofClass( 'exp_better' ) . ' AND ' . $this->inSQL( 'exp_better.language_id', $ids ) .
                    " AND CASE exp_better.language_id$place END < CASE exp_cn.language_id$place END )";
        if ( $codes )
            $sql .= "\n AND NOT EXISTS ( SELECT 1 FROM ezcontentclass_name exp_bit WHERE " . $ofClass( 'exp_bit' ) . ' AND ' . $this->inSQL( 'exp_bit.language_locale', $codes ) .
                    " AND CASE exp_bit.language_locale$placeByCode END < CASE exp_cn.language_id$place END )";
        return "COALESCE( ( $sql ), ezcontentclass_name.name )";
    }

    /** The row counts: its bit is in the mask of the object, or it is a row of an extra language */
    private function rowSQL( $table, $codeColumn, $mask, $kind )
    {
        $published = $kind === self::TAG_KEYWORD ? " AND $table.status = 1" : '';
        return '( ' . $this->bitSQL( "$table.language_id", $mask ) . " OR ( $table.language_id = 0$published AND " . $this->inSQL( "$table.$codeColumn", $this->extraCodes() ) . ' ) )';
    }

    /** The place of the row's language in the list, from 1; the always available row comes after the last, then all others */
    private function placeSQL( $table, $codeColumn )
    {
        $count = count( $this->languages );
        $when = '';
        foreach ( $this->languages as $index => $language )
            $when .= ' WHEN ' . $this->quote( $language->attribute( 'locale' ) ) . ' THEN ' . ( $index + 1 );
        return "CASE $table.$codeColumn$when ELSE CASE WHEN " . $this->bitSQL( "$table.language_id", 1 ) . ' THEN ' . ( $count + 1 ) . ' ELSE ' . ( $count + 2 ) . ' END END';
    }

    private function bitSQL( $left, $right )
    {
        return $this->db->databaseName() == 'oracle' ? "bitand( $left, $right ) > 0" : "$left & $right > 0";
    }

    private function extraCodes()
    {
        $codes = array();
        foreach ( $this->languages as $language )
            if ( $language->isExtra() )
                $codes[] = $this->quote( $language->attribute( 'locale' ) );
        return $codes;
    }

    private function quote( $code )
    {
        return "'" . $this->db->escapeString( $code ) . "'";
    }

    private function inSQL( $column, array $values )
    {
        $lists = array();
        foreach ( array_chunk( $values, self::LIST_SIZE ) as $chunk )
            $lists[] = "$column IN ( " . implode( ', ', $chunk ) . ' )';
        return count( $lists ) === 1 ? $lists[0] : '( ' . implode( ' OR ', $lists ) . ' )';
    }
}
