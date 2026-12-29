<?php
/**
 * File containing the expStateTranslation class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The names and descriptions of object states and their groups in extra languages (expExtraLanguage), table
 * exp_state_translation. The other languages are in ezcobj_state_language and ezcobj_state_group_language.
 *
 * eZContentObjectState and eZContentObjectStateGroup show both as the same kind of translation: for an extra language it
 * has the id of the language, never with the bit of always available.
 *
 * @package kernel
 */
class expStateTranslation
{
    const TABLE = 'exp_state_translation';

    const STATE = 1;
    const GROUP = 2;

    /**
     * @param int $type STATE or GROUP
     * @param int[] $ids of the states or groups
     * @return array id => id of the language => array( 'name', 'description' )
     * @throws RuntimeException when the table cannot be read
     */
    public static function fetch( $type, array $ids )
    {
        eZContentLanguage::requireCompleteList();
        $ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
        if ( !$ids || !eZContentLanguage::extraIDs() )
            return array();
        $type = (int)$type;
        $translations = array();
        foreach ( expExtraLanguage::rows( self::TABLE, 'SELECT owner_id, language_id, name, description FROM ' . self::TABLE . " WHERE owner_type = $type AND " . eZDB::instance()->generateSQLINStatement( $ids, 'owner_id', false, false, 'int' ),
                                          array( array( '$match' => array( 'owner_type' => $type, 'owner_id' => array( '$in' => $ids ) ) ),
                                                 array( '$project' => array( '_id' => 0, 'owner_id' => 1, 'language_id' => 1, 'name' => 1, 'description' => 1 ) ) ) ) as $row )
            $translations[(int)$row['owner_id']][(int)$row['language_id']] = array( 'name' => (string)$row['name'], 'description' => (string)$row['description'] );
        return $translations;
    }

    /**
     * The translations the siteaccess shows instead of the one in a language with a bit.
     *
     * @param int $type STATE or GROUP
     * @param int[] $shown id of the state or group => id of the language with a bit its row is in
     * @return array id of the state or group => array( 'language_id', 'name', 'description' ), only where it is a better one
     */
    public static function better( $type, array $shown )
    {
        $languages = eZContentLanguage::prioritizedLanguages();
        if ( !$shown || !expExtraLanguageFilter::isNeeded( $languages ) )
            return array();
        $better = array();
        foreach ( self::fetch( $type, array_keys( $shown ) ) as $id => $translations )
        {
            foreach ( $languages as $language )
            {
                $languageID = (int)$language->attribute( 'id' );
                if ( $languageID === (int)$shown[$id] )
                    break;
                if ( isset( $translations[$languageID] ) )
                {
                    $better[$id] = array( 'language_id' => $languageID ) + $translations[$languageID];
                    break;
                }
            }
        }
        return $better;
    }

    /**
     * The languages of a state or group that the siteaccess shows, in its order.
     *
     * @param int $type STATE or GROUP
     * @param int $id
     * @param int $mask the mask of its other languages
     * @return eZContentLanguage[]
     */
    public static function languages( $type, $id, $mask )
    {
        $extra = expExtraLanguageFilter::isNeeded( eZContentLanguage::prioritizedLanguages() ) ? self::fetch( $type, array( $id ) ) : array();
        if ( !$extra )
            return eZContentLanguage::prioritizedLanguagesByMask( $mask );
        return expContentLanguageSet::fromMask( $mask, array_keys( $extra[(int)$id] ) )->prioritized();
    }

    /**
     * Makes these the translations of a state or group in extra languages. Belongs into the transaction of the caller.
     *
     * @param int $type STATE or GROUP
     * @param int $id
     * @param eZPersistentObject[] $translations of all languages, as allTranslations() has them
     * @throws RuntimeException when the table cannot be read or written
     */
    public static function store( $type, $id, array $translations )
    {
        $rows = array();
        foreach ( $translations as $translation )
            if ( $translation->hasData() && expExtraLanguage::isExtraID( $translation->realLanguageID() ) )
                $rows[(int)$translation->realLanguageID()] = array( 'name' => (string)$translation->attribute( 'name' ), 'description' => (string)$translation->attribute( 'description' ) );
        expExtraLanguage::replaceRows( self::TABLE, array( 'owner_type' => (int)$type, 'owner_id' => (int)$id ), $rows );
    }

    /**
     * @param int $type STATE or GROUP
     * @param int $id
     */
    public static function remove( $type, $id )
    {
        expExtraLanguage::removeRows( self::TABLE, array( 'owner_type' => (int)$type, 'owner_id' => (int)$id ) );
    }

    /**
     * The main language has a bit: the one that is chosen, or without a choice the only one with a text.
     *
     * @param int|null $defaultLanguageID
     * @param eZPersistentObject[] $translations
     * @return eZContentLanguage|false the extra language that would become the main one
     */
    public static function wrongMainLanguage( $defaultLanguageID, array $translations )
    {
        if ( !empty( $defaultLanguageID ) )
            return expExtraLanguage::isExtraID( $defaultLanguageID ) ? eZContentLanguage::fetch( $defaultLanguageID ) : false;
        $wrong = false;
        foreach ( $translations as $translation )
        {
            if ( !$translation->hasData() )
                continue;
            if ( !expExtraLanguage::isExtraID( $translation->realLanguageID() ) )
                return false;
            $wrong = $translation->language();
        }
        return $wrong;
    }
}
