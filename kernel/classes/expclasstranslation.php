<?php
/**
 * File containing the expClassTranslation class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The names of classes in extra languages (expExtraLanguage), table exp_class_translation.
 *
 * A class has its names in all languages in serialized_name_list. This table is for them what ezcontentclass_name is for
 * the other languages: for lists the database sorts by name, and to know where a language is in use.
 *
 * @package kernel
 */
class expClassTranslation
{
    const TABLE = 'exp_class_translation';

    /**
     * Makes the rows of a version of a class these names. Belongs into the transaction of the caller.
     *
     * @param int $classID
     * @param int $version
     * @param string[] $names id of the language => name
     * @throws RuntimeException when the table cannot be read or written
     */
    public static function store( $classID, $version, array $names )
    {
        $rows = array();
        foreach ( $names as $languageID => $name )
            $rows[$languageID] = array( 'name' => $name );
        expExtraLanguage::replaceRows( self::TABLE, array( 'contentclass_id' => (int)$classID, 'contentclass_version' => (int)$version ), $rows );
    }

    public static function removeVersion( $classID, $version )
    {
        expExtraLanguage::removeRows( self::TABLE, array( 'contentclass_id' => (int)$classID, 'contentclass_version' => (int)$version ) );
    }

    /** All versions of a class lose the language. */
    public static function removeLanguage( $classID, $languageID )
    {
        expExtraLanguage::removeRows( self::TABLE, array( 'contentclass_id' => (int)$classID, 'language_id' => (int)$languageID ) );
    }
}
