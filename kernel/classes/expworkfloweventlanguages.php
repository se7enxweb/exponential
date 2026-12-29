<?php
/**
 * File containing the expWorkflowEventLanguages class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The languages a workflow event (approval, multiplexer) is limited to.
 *
 * The event has a language mask in data_int2, a column of 32 bits. The languages it cannot hold, those without a bit
 * (expExtraLanguage) and those from bit 31 on, are stored by their code in data_text5, separated by commas.
 * PostgreSQL and MySQL in its strict mode refuse a larger number; without that mode MySQL stores CUT_OFF, which no longer
 * says what was chosen. The multiplexer has the ids of its classes in data_text5 too: numbers are classes, everything else
 * is a language.
 *
 * An event without languages applies to all of them.
 *
 * @package kernel
 */
class expWorkflowEventLanguages
{
    /** The highest id data_int2 can hold */
    const HIGHEST_MASK_ID = 1073741824;

    /** What MySQL without its strict mode stored for a larger mask. Bit 0 is no language, so a choice is never this number. */
    const CUT_OFF = 2147483647;

    /**
     * The languages chosen in a form, as the event stores them. One that was removed while the form was open is left out.
     *
     * @param array $languageIDs none for all languages
     * @throws RuntimeException when the languages cannot be read: one that is missing would be lost from the event; and when
     *                          none of the chosen ones exists: an event without languages applies to all of them
     * @return array the mask and the codes
     */
    public static function split( array $languageIDs )
    {
        $mask = 0;
        $codes = array();
        $unknown = array();
        foreach ( $languageIDs as $chosen )
        {
            $languageID = (int)$chosen;
            // the others are in the mask by their id, whatever the database says
            if ( $languageID > self::HIGHEST_MASK_ID || expExtraLanguage::isExtraID( $languageID ) )
            {
                eZContentLanguage::requireCompleteList();
                $language = eZContentLanguage::fetch( $languageID );
                if ( $language )
                    $codes[] = $language->attribute( 'locale' );
                else
                    $unknown[] = $chosen;
            }
            // anything but a single bit from 2 on would be other languages in the mask
            else if ( $languageID >= 2 && ( $languageID & ( $languageID - 1 ) ) === 0 )
                $mask |= $languageID;
            else
                $unknown[] = $chosen;
        }
        if ( $unknown && !$mask && !$codes )
            throw new RuntimeException( ezpI18n::tr( 'kernel/workflow', 'The chosen content language %language does not exist any more. Choose another one.', null, array( '%language' => implode( ', ', $unknown ) ) ) );
        return array( $mask, $codes );
    }

    /**
     * @param string|null $text data_text5 of an event
     * @return string[] the codes of languages in it
     */
    public static function codes( $text )
    {
        return array_values( array_filter( array_map( 'trim', explode( ',', (string)$text ) ), function ( $entry ) { return $entry !== '' && !is_numeric( $entry ); } ) );
    }

    /**
     * @param string|null $text data_text5 of an event
     * @return string the text without the languages
     */
    public static function withoutCodes( $text )
    {
        $codes = self::codes( $text );
        return $codes ? implode( ',', array_diff( array_map( 'trim', explode( ',', $text ) ), $codes ) ) : (string)$text;
    }

    /**
     * For the attribute language_list of an event.
     *
     * @param int $mask
     * @param string[] $codes
     * @return string[] id of the language => name; a language that does not exist any more has its code for both, so that
     *                  the event does not look like one for all languages
     */
    public static function names( $mask, array $codes )
    {
        $names = array();
        if ( $mask != 0 )
            foreach ( eZContentLanguage::languagesByMask( $mask ) as $language )
                $names[$language->attribute( 'id' )] = $language->attribute( 'name' );
        foreach ( $codes as $code )
        {
            $language = eZContentLanguage::fetchByLocale( $code );
            $names[$language ? $language->attribute( 'id' ) : $code] = $language ? $language->attribute( 'name' ) : $code;
        }
        return $names;
    }

    /**
     * Whether an event limited to these languages applies to a version. The language the version was made for counts: a
     * draft in a language without a bit has the main language of its object in initial_language_id, and is not one in it.
     *
     * @param int $mask
     * @param string[] $codes
     * @param eZContentObjectVersion|null $version
     * @return bool
     */
    public static function match( $mask, array $codes, $version )
    {
        if ( $mask == 0 && !$codes )
            return true;
        if ( !$version instanceof eZContentObjectVersion )
            return false;
        if ( $codes && in_array( $version->initialLanguageCode(), $codes, true ) )
            return true;
        return !expContentTranslation::editedID( $version->attribute( 'contentobject_id' ), $version->attribute( 'version' ) ) &&
               (bool)( (int)$mask & (int)$version->attribute( 'initial_language_id' ) );
    }
}
