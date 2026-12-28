<?php
/**
 * File containing the expExtraLanguageURLAlias class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A URL alias in an extra language (expExtraLanguage), a row of exp_urlalias.
 *
 * The rows are those of ezurlalias_ml with the id of a language instead of a mask. The address of a node has the same id
 * in both tables, so the addresses below it have one parent and a path can go through both. eZURLAliasML::storePath()
 * writes them for an extra language, and its functions that read give them where the siteaccess has one. A text belongs
 * to one destination under its parent in both tables together; former addresses give way.
 *
 * In an installation without extra languages nothing here asks the database.
 *
 * @package kernel
 */
class expExtraLanguageURLAlias extends eZURLAliasML
{
    const TABLE = 'exp_urlalias';

    /**
     * The length of the column action, which is indexed and so no long text as in ezurlalias_ml. In bytes: a database
     * may count them and not the characters.
     */
    const ACTION_LENGTH = 255;

    /** No mask in the table: 0 for everything that looks for a bit */
    public $LangMask = 0;

    /** @var int */
    public $LanguageID;

    static public function definition()
    {
        static $definition = null;
        if ( $definition === null )
        {
            $definition = eZURLAliasML::definition();
            unset( $definition['fields']['lang_mask'] );
            $definition['fields']['language_id'] = array( 'name' => 'LanguageID', 'datatype' => 'integer', 'default' => 0, 'required' => true );
            $definition['keys'] = array( 'parent', 'text_md5', 'language_id' );
            $definition['function_attributes']['lang_mask'] = 'languageMask';
            $definition['class_name'] = 'expExtraLanguageURLAlias';
            $definition['name'] = self::TABLE;
        }
        return $definition;
    }

    /** @return int always 0 */
    public function languageMask()
    {
        return 0;
    }

    function store( $fieldFilters = null )
    {
        self::checkedAction( $this->Action );
        $db = eZDB::instance();
        $isMongo = $db->databaseName() === 'mongo';
        // it reports a write that failed by its message only
        if ( $isMongo )
            $db->setError();
        parent::store( $fieldFilters );
        if ( $isMongo && $db->ErrorMessage !== '' )
            throw new RuntimeException( self::TABLE . ' could not be written: ' . $db->ErrorMessage );
    }

    /**
     * Refuses an action that does not fit. A database without strict mode would cut it, and the URL would lead elsewhere.
     *
     * @param string $action for example eznode:123
     * @throws InvalidArgumentException
     * @return string the action
     */
    public static function checkedAction( $action )
    {
        $length = strlen( (string)$action );
        if ( $length > self::ACTION_LENGTH )
            throw new InvalidArgumentException( sprintf( 'The URL alias was not saved: its destination has %d bytes, in this language at most %d are possible: %s...',
                                                         $length, self::ACTION_LENGTH, mb_strcut( (string)$action, 0, 60, 'UTF-8' ) ) );
        return (string)$action;
    }

    // ---- reading ---------------------------------------------------------------------------------------------

    /** @return bool whether the installation has extra languages */
    public static function isOn()
    {
        eZContentLanguage::requireCompleteList();
        return (bool)eZContentLanguage::extraIDs();
    }

    /**
     * @param string[]|null $codes null for the languages of the siteaccess
     * @return int[] the ids of the extra ones among them
     */
    public static function languageIDs( $codes = null )
    {
        $ids = array();
        foreach ( $codes === null ? eZContentLanguage::prioritizedLanguages() : array_map( array( 'eZContentLanguage', 'fetchByLocale' ), $codes ) as $language )
            if ( $language && $language->isExtra() )
                $ids[] = (int)$language->attribute( 'id' );
        return $ids;
    }

    /**
     * Rows of exp_urlalias, with 0 as their lang_mask.
     *
     * @param array $where column => value, or a list of values one of which it has
     * @param string $begins the beginning of the text
     * @return array
     */
    public static function find( array $where, $begins = '' )
    {
        if ( !self::isOn() )
            return array();
        $db = eZDB::instance();
        $match = array();
        $terms = array();
        foreach ( $where as $column => $value )
        {
            $isText = in_array( $column, expExtraLanguage::TEXT_COLUMNS, true );
            $values = array_values( array_map( $isText ? 'strval' : 'intval', (array)$value ) );
            if ( !$values )
                return array();
            $match[$column] = count( $values ) === 1 ? $values[0] : array( '$in' => $values );
            $sql = array();
            foreach ( $values as $one )
                $sql[] = $isText ? "'" . $db->escapeString( $one ) . "'" : $one;
            $lists = array();
            foreach ( array_chunk( $sql, expExtraLanguageFilter::LIST_SIZE ) as $chunk )
                $lists[] = count( $chunk ) === 1 ? "$column = $chunk[0]" : "$column IN ( " . implode( ', ', $chunk ) . ' )';
            $terms[] = count( $lists ) === 1 ? $lists[0] : '( ' . implode( ' OR ', $lists ) . ' )';
        }
        if ( $begins !== '' )
        {
            $match['text'] = array( '$regex' => '^' . preg_quote( $begins ), '$options' => 'i' );
            $terms[] = "text LIKE '" . $db->escapeString( $begins ) . "%'";
        }
        $rows = expExtraLanguage::rows( self::TABLE, 'SELECT * FROM ' . self::TABLE . ' WHERE ' . implode( ' AND ', $terms ),
                                        array( array( '$match' => $match ), array( '$project' => array( '_id' => 0 ) ) ) );
        foreach ( $rows as $i => $row )
            $rows[$i]['lang_mask'] = 0;
        return $rows;
    }

    /**
     * The rows at a place in all extra languages, the ones in use before the former ones.
     *
     * @param int $parentID
     * @param string $text
     * @return array
     */
    public static function at( $parentID, $text )
    {
        $rows = self::find( array( 'parent' => $parentID, 'text_md5' => md5( eZURLAliasML::strtolower( $text ) ) ) );
        usort( $rows, function ( $a, $b ) { return (int)$b['is_original'] - (int)$a['is_original']; } );
        return $rows;
    }

    /**
     * @param int $parentID
     * @param string $text
     * @param string $action
     * @param bool $former whether former addresses count too
     * @return string|false the other destination that has this text in an extra language
     */
    public static function takenBy( $parentID, $text, $action, $former = false )
    {
        foreach ( self::at( $parentID, $text ) as $row )
            if ( $row['action'] !== $action && ( $former || (int)$row['is_original'] === 1 ) )
                return $row['action'];
        return false;
    }

    /**
     * $rows and the addresses with this id in the extra languages of the siteaccess.
     *
     * @param array|false $rows of ezurlalias_ml
     * @param int $id
     * @return array|false
     */
    public static function withRowsOfID( $rows, $id )
    {
        $languages = is_array( $rows ) ? self::languageIDs() : array();
        return $languages ? array_merge( $rows, self::find( array( 'id' => $id, 'language_id' => $languages, 'is_original' => 1 ) ) ) : $rows;
    }

    /** @return bool */
    public static function hasChildren( $id )
    {
        return (bool)self::find( array( 'parent' => $id ) );
    }

    // ---- writing ---------------------------------------------------------------------------------------------

    /**
     * eZURLAliasML::storePath() for an extra language.
     *
     * @param string $path
     * @param string $action
     * @param eZContentLanguage $language
     * @param array $options linkID, rootID, cleanup, adjust, report and redirects, as the parameters there
     * @return array
     */
    public static function storeIn( $path, $action, $language, array $options )
    {
        if ( !preg_match( '#^(.+):(.+)$#', (string)$action ) )
            return array( 'status' => self::ACTION_INVALID, 'error_message' => 'The action value ' . var_export( $action, true ) . ' is invalid',
                          'error_number' => self::ACTION_INVALID, 'path' => null, 'element' => null );
        self::checkedAction( $action );
        $elements = explode( '/', $path );
        $text = array_pop( $elements );
        $parentID = (int)$options['rootID'];
        $created = array();
        foreach ( $elements as $element )
        {
            if ( $options['cleanup'] )
                $element = eZURLAliasML::convertToAlias( $element, 'noname' . ( count( $created ) + 1 ) );
            $rows = self::bitRows( array( 'parent' => $parentID, 'text_md5' => md5( eZURLAliasML::strtolower( $element ) ) ) );
            if ( !$rows )
                $rows = self::at( $parentID, $element );
            if ( $rows )
                $parentID = (int)$rows[0]['link'];
            else
            {
                $placeholder = eZURLAliasML::create( $element, 'nop:', $parentID, 1 );
                $placeholder->store();
                $parentID = (int)$placeholder->attribute( 'id' );
            }
            $created[] = $element;
        }
        // the root node, with an empty text, is the top itself
        $parents = $parentID != 0 ? self::bitRows( array( 'id' => $parentID ) ) : array();
        if ( $parents && (string)$parents[0]['text'] === '' && (int)$parents[0]['parent'] === 0 )
        {
            $created = array();
            $parentID = 0;
        }
        if ( $options['cleanup'] )
            $text = eZURLAliasML::convertToAlias( $text, 'noname' . ( count( $created ) + 1 ) );

        $isAlias = $options['linkID'] !== false;
        if ( $isAlias && $options['linkID'] !== true )
        {
            $linked = self::bitRows( array( 'id' => (int)$options['linkID'] ) );
            if ( !$linked )
                $linked = self::find( array( 'id' => (int)$options['linkID'] ) );
            $status = !$linked ? self::LINK_ID_NOT_FOUND : ( $linked[0]['action'] !== $action ? self::LINK_ID_WRONG_ACTION : true );
            if ( $status !== true )
            {
                if ( $options['report'] )
                    eZDebug::writeError( "The link ID {$options['linkID']} does not exist or has another destination than $action, cannot create the link", __METHOD__ );
                return array( 'status' => $status );
            }
        }

        $languageID = (int)$language->attribute( 'id' );
        for ( $number = 1, $free = $text; ; $free = $text . ++$number )
        {
            $taken = self::otherAt( $parentID, $free, $action, $languageID, $isAlias );
            if ( $taken === false )
                break;
            if ( !$options['adjust'] )
            {
                if ( $options['report'] )
                    eZDebug::writeError( "Tried to store path '$path' but the path already exists with action '$taken', the new action was '$action'", __METHOD__ );
                return array( 'status' => self::LINK_ALREADY_TAKEN, 'path' => $path, 'element' => null );
            }
        }

        if ( $isAlias )
            $element = self::storeAlias( $parentID, $free, $action, $languageID, $options['redirects'] );
        else
        {
            $id = self::elementID( $action, $parentID );
            if ( !$id )
            {
                if ( $options['report'] )
                    eZDebug::writeError( "$action has no address in its main language, its translation '$path' was not stored", __METHOD__ );
                return array( 'status' => self::LINK_ID_NOT_FOUND );
            }
            $element = self::storeName( $parentID, $free, $action, $languageID, $id );
        }
        $created[] = $free;
        return array( 'status' => true, 'path' => implode( '/', $created ), 'element' => $element );
    }

    /**
     * After the address of $action was stored in ezurlalias_ml: its addresses in extra languages and what is below them go
     * with it. Changes nothing when it stayed where it was.
     *
     * @param string $action
     * @param int $parentID
     * @param int $id the element
     */
    public static function follow( $action, $parentID, $id )
    {
        if ( !self::isOn() )
            return;
        foreach ( self::find( array( 'action' => $action, 'is_original' => 1, 'is_alias' => 0 ) ) as $row )
            if ( (int)$row['parent'] !== (int)$parentID || (int)$row['id'] !== (int)$id )
                self::storeName( $parentID, eZURLAliasML::findUniqueText( $parentID, $row['text'], $action ), $action, (int)$row['language_id'], $id );
        $former = array();
        foreach ( self::bitRows( array( 'action' => $action, 'link' => (int)$id, 'is_original' => 0 ) ) as $row )
            if ( (int)$row['id'] !== (int)$id )
                $former[] = (int)$row['id'];
        foreach ( array_unique( $former ) as $formerID )
            self::moveBelow( $formerID, (int)$id );
    }

    /**
     * Removes the addresses of a destination, all or those in one language; with a language its aliases stay.
     *
     * @param string $action
     * @param int|null $languageID
     */
    public static function removeAction( $action, $languageID = null )
    {
        if ( self::isOn() )
            self::delete( $languageID === null ? array( 'action' => $action ) : array( 'action' => $action, 'language_id' => (int)$languageID, 'is_alias' => 0 ) );
    }

    /**
     * eZURLAliasML::removeSingleEntry() for an extra language. When something is below it that nothing else leads to, a
     * placeholder takes its place.
     *
     * @return false|null false when there is no such entry
     */
    public static function removeEntry( $parentID, $textMD5, $languageID )
    {
        $rows = self::find( array( 'parent' => $parentID, 'text_md5' => $textMD5, 'language_id' => $languageID ) );
        if ( !$rows )
            return false;
        $id = (int)$rows[0]['id'];
        self::delete( array( 'parent' => (int)$parentID, 'text_md5' => $textMD5, 'language_id' => (int)$languageID ) );
        if ( !self::bitRows( array( 'id' => $id ) ) && !self::find( array( 'id' => $id ) ) && !self::bitRows( array( 'parent' => $parentID, 'text_md5' => $textMD5 ) ) &&
             ( self::hasChildren( $id ) || self::bitRows( array( 'parent' => $id ) ) ) )
        {
            $placeholder = eZURLAliasML::create( $rows[0]['text'], 'nop:', (int)$parentID, 1 );
            $placeholder->setAttribute( 'id', $id );
            $placeholder->store();
        }
        return null;
    }

    /** Rows of ezurlalias_ml, the ones in use first. */
    private static function bitRows( array $where )
    {
        $rows = eZPersistentObject::fetchObjectList( eZURLAliasML::definition(), null, $where, null, null, false );
        if ( !is_array( $rows ) )
            throw new RuntimeException( 'ezurlalias_ml could not be read' );
        usort( $rows, function ( $a, $b ) { return (int)$b['is_original'] - (int)$a['is_original']; } );
        return $rows;
    }

    /** @return string|false the action a text is taken by, for an address or alias of $action in the language */
    private static function otherAt( $parentID, $text, $action, $languageID, $isAlias )
    {
        foreach ( self::bitRows( array( 'parent' => $parentID, 'text_md5' => md5( eZURLAliasML::strtolower( $text ) ) ) ) as $row )
            if ( $row['action'] !== $action && $row['action'] !== 'nop:' && (int)$row['is_original'] === 1 )
                return $row['action'];
        $taken = self::takenBy( $parentID, $text, $action );
        if ( $taken !== false || !$isAlias )
            return $taken;
        // in use in this language already, as its address or as an alias
        foreach ( self::at( $parentID, $text ) as $row )
            if ( (int)$row['language_id'] === $languageID && (int)$row['is_original'] === 1 )
                return $row['action'];
        return false;
    }

    /** The id the address of $action has in ezurlalias_ml, below $parentID if there is one. */
    private static function elementID( $action, $parentID )
    {
        $id = 0;
        foreach ( self::bitRows( array( 'action' => $action, 'is_original' => 1, 'is_alias' => 0 ) ) as $row )
        {
            if ( (int)$row['parent'] === (int)$parentID )
                return (int)$row['id'];
            if ( !$id )
                $id = (int)$row['id'];
        }
        return $id;
    }

    /** Makes a text the address of $action in the language; the one before stays as a former one that leads to it. */
    private static function storeName( $parentID, $text, $action, $languageID, $id )
    {
        $md5 = md5( eZURLAliasML::strtolower( $text ) );
        $element = false;
        foreach ( self::find( array( 'action' => $action, 'language_id' => $languageID, 'is_alias' => 0 ) ) as $row )
        {
            if ( (int)$row['parent'] === (int)$parentID && $row['text_md5'] === $md5 )
            {
                if ( (int)$row['id'] === (int)$id && (int)$row['link'] === (int)$id && (string)$row['text'] === $text && (int)$row['is_original'] === 1 )
                    $element = new self( $row );
                continue;
            }
            if ( (int)$row['is_original'] === 0 && (int)$row['link'] === (int)$id )
                continue;
            $former = new self( $row );
            if ( (int)$row['is_original'] === 1 || (int)$row['id'] === (int)$id )
                $former->ID = self::getNewID();
            $former->Link = (int)$id;
            $former->store();
        }
        if ( $element )
            return $element;
        // a former address, a placeholder or an alias at this place gives way: they have the same key
        $element = new self( array( 'id' => (int)$id, 'link' => (int)$id, 'parent' => (int)$parentID, 'text' => $text, 'text_md5' => $md5,
                                    'action' => $action, 'language_id' => $languageID, 'is_alias' => 0, 'alias_redirects' => 1 ) );
        $element->store();
        return $element;
    }

    private static function storeAlias( $parentID, $text, $action, $languageID, $redirects )
    {
        // the same alias in another language is the same element
        $id = null;
        foreach ( array_merge( self::bitRows( array( 'parent' => $parentID, 'text_md5' => md5( eZURLAliasML::strtolower( $text ) ) ) ), self::at( $parentID, $text ) ) as $row )
            if ( $id === null && $row['action'] === $action && (int)$row['is_alias'] === 1 )
                $id = (int)$row['id'];
        $element = new self( array( 'id' => $id, 'link' => $id, 'parent' => (int)$parentID, 'text' => $text, 'action' => $action,
                                    'language_id' => $languageID, 'is_alias' => 1, 'alias_redirects' => $redirects ? 1 : 0 ) );
        $element->store();
        return $element;
    }

    /** What is below one element goes below another. */
    public static function moveBelow( $fromID, $toID )
    {
        if ( (int)$fromID === (int)$toID )
            return;
        $rows = self::find( array( 'parent' => $fromID ) );
        if ( !$rows )
            return;
        $there = array();
        foreach ( self::find( array( 'parent' => $toID ) ) as $row )
            $there[$row['text_md5'] . $row['language_id']] = $row;
        foreach ( $rows as $row )
        {
            self::delete( array( 'parent' => (int)$fromID, 'text_md5' => $row['text_md5'], 'language_id' => (int)$row['language_id'] ) );
            $other = $there[$row['text_md5'] . $row['language_id']] ?? null;
            // a former address gives way, and of two of the same destination one is enough
            if ( $other && (int)$other['is_original'] === 1 && ( (int)$row['is_original'] === 0 || $other['action'] === $row['action'] ) )
                continue;
            $moved = new self( $row );
            $moved->Parent = (int)$toID;
            if ( (int)$row['is_original'] === 1 && $row['action'] !== 'nop:' )
                $moved->setAttribute( 'text', eZURLAliasML::findUniqueText( $toID, $row['text'], $row['action'] ) );
            $moved->store();
        }
    }

    private static function delete( array $where )
    {
        self::$PathByActionListCache = array();
        expExtraLanguage::removeRows( self::TABLE, $where );
    }
}
