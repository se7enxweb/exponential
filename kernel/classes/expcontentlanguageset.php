<?php
/**
 * File containing the expContentLanguageSet class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A set of content languages: the mask with the languages that have a bit, and the ids of the extra ones that have none.
 *
 *   $set = expContentLanguageSet::fromMask( $version->attribute( 'language_mask' ) )->with( 'gsw-CH' );
 *   $set->has( 'gsw-CH' );   // true
 *   $set->mask();            // for the column language_mask: the extra language is not in it
 *   $set->extraIDs();        // for exp_content_translation
 *
 * A set never changes: with(), without() and union() return another one. A language is given as code, id or
 * eZContentLanguage; one that does not exist is in no set.
 *
 * @package kernel
 */
final class expContentLanguageSet
{
    /** @var int */
    private $mask;

    /** @var int[] sorted, each once */
    private $extraIDs;

    private function __construct( $mask, array $extraIDs )
    {
        $extraIDs = array_values( array_unique( array_map( 'intval', $extraIDs ) ) );
        sort( $extraIDs );
        $this->mask = (int)$mask;
        $this->extraIDs = $extraIDs;
    }

    /**
     * @param int $mask with the 0th bit when always available
     * @param int[] $extraIDs ids of exp_language
     * @return self
     */
    public static function fromMask( $mask, array $extraIDs = array() )
    {
        foreach ( $extraIDs as $id )
            if ( !expExtraLanguage::isExtraID( $id ) )
                throw new InvalidArgumentException( "$id is not the id of an extra language" );
        return new self( $mask, $extraIDs );
    }

    /**
     * @param array $languages codes, ids or eZContentLanguage objects
     * @param bool $alwaysAvailable
     * @return self
     */
    public static function fromLanguages( array $languages, $alwaysAvailable = false )
    {
        $set = new self( $alwaysAvailable ? 1 : 0, array() );
        foreach ( $languages as $language )
            $set = $set->with( $language );
        return $set;
    }

    /** @return int the mask, for a column language_mask; extra languages are not in it */
    public function mask()
    {
        return $this->mask;
    }

    /** @return int[] the ids of the extra languages */
    public function extraIDs()
    {
        return $this->extraIDs;
    }

    /** @return bool */
    public function isAlwaysAvailable()
    {
        return ( $this->mask & 1 ) === 1;
    }

    /** @return bool whether no language is in it; the 0th bit is none */
    public function isEmpty()
    {
        return ( $this->mask & ~1 ) === 0 && !$this->extraIDs;
    }

    /** @return bool */
    public function has( $language )
    {
        $language = self::language( $language );
        if ( !$language )
            return false;
        return $language->isExtra() ? in_array( (int)$language->attribute( 'id' ), $this->extraIDs, true )
                                    : ( $this->mask & $language->mask() ) !== 0;
    }

    /** @return self */
    public function with( $language )
    {
        $language = self::language( $language );
        if ( !$language )
            return $this;
        return new self( $this->mask | $language->mask(),
                         $language->isExtra() ? array_merge( $this->extraIDs, array( $language->attribute( 'id' ) ) ) : $this->extraIDs );
    }

    /** @return self */
    public function without( $language )
    {
        $language = self::language( $language );
        if ( !$language )
            return $this;
        return new self( $this->mask & ~$language->mask(), array_diff( $this->extraIDs, array( (int)$language->attribute( 'id' ) ) ) );
    }

    /** @return self */
    public function union( self $other )
    {
        return new self( $this->mask | $other->mask, array_merge( $this->extraIDs, $other->extraIDs ) );
    }

    /** @return bool */
    public function equals( self $other )
    {
        return $this->mask === $other->mask && $this->extraIDs === $other->extraIDs;
    }

    /**
     * The languages of the set that there are, in the order of eZContentLanguage::fetchList(). A bit whose language was
     * removed is left out, as eZContentLanguage::languagesByMask() does it.
     *
     * @return eZContentLanguage[] code => language
     */
    public function languages()
    {
        $languages = array();
        foreach ( eZContentLanguage::fetchList() as $language )
            if ( $this->has( $language ) )
                $languages[$language->attribute( 'locale' )] = $language;
        return $languages;
    }

    /** @return string[] the codes of languages() */
    public function codes()
    {
        return array_map( 'strval', array_keys( $this->languages() ) );
    }

    /**
     * The languages of the set the siteaccess shows, in its order.
     *
     * @return eZContentLanguage[] locale => language
     */
    public function prioritized()
    {
        $languages = array();
        foreach ( eZContentLanguage::prioritizedLanguages() as $language )
            if ( $this->has( $language ) )
                $languages[$language->attribute( 'locale' )] = $language;
        return $languages;
    }

    /** @return eZContentLanguage|false */
    private static function language( $language )
    {
        if ( $language instanceof eZContentLanguage )
            return $language;
        return is_int( $language ) || ctype_digit( (string)$language ) ? eZContentLanguage::fetch( (int)$language )
                                                                       : eZContentLanguage::fetchByLocale( $language );
    }
}
