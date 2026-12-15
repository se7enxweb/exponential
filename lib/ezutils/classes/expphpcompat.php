<?php
/**
 * File containing the expPhpCompat class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The one place for the kernel's calls of PHP functions that a newer PHP deprecates while the kernel still has to
 * give their result, on every PHP from 7.4 to the newest.
 *
 * lib/phpcompat.php is the other half: it defines functions that an older PHP lacks, and is read only there. The
 * methods here run on every version: on a PHP that has not deprecated the function, each one is the built-in
 * function and gives exactly its result; on a PHP that has, it gives the same result without the deprecation.
 * PHP_VERSION_ID is checked only here, never at the call.
 *
 * PHP 8.6 deprecates strcoll() and metaphone(), which the template language offers by name (the template
 * operators strcoll and metaphone), and the country datatype sorts with strcoll(). See
 * doc/eng-us/bc/6.0/php-8.6-support.md.
 *
 * @package lib
 * @subpackage ezutils
 */
class expPhpCompat
{
    /**
     * Collators by LC_COLLATE locale.
     *
     * @var array
     */
    private static $collators = array();

    /**
     * strcoll(): $string1 compared with $string2 in the collation of the current LC_COLLATE locale.
     *
     * On PHP 8.6 and later (strcoll() is deprecated): strcmp() in the C/POSIX locale, where strcoll() is strcmp();
     * otherwise Collator (intl) for the same locale; without intl, strcoll() itself with its deprecation silenced,
     * so the order stays the locale's.
     *
     * @param string $string1
     * @param string $string2
     * @return int less than 0, 0 or more than 0, as strcoll()
     */
    public static function strcoll( $string1, $string2 )
    {
        $string1 = (string)$string1;
        $string2 = (string)$string2;
        if ( PHP_VERSION_ID < 80600 )
        {
            return strcoll( $string1, $string2 );
        }
        $locale = (string)setlocale( LC_COLLATE, '0' );
        if ( $locale === '' || $locale === 'C' || $locale === 'POSIX' || strpos( $locale, 'C.' ) === 0 )
        {
            return strcmp( $string1, $string2 );
        }
        if ( !class_exists( 'Collator', false ) )
        {
            return function_exists( 'strcoll' ) ? @strcoll( $string1, $string2 ) : strcmp( $string1, $string2 );
        }
        if ( !isset( self::$collators[$locale] ) )
        {
            // en_US.UTF-8 or de_DE.utf8@euro: Collator wants en_US, de_DE
            self::$collators[$locale] = new Collator( (string)preg_replace( '/[.@].*$/', '', $locale ) );
        }
        $result = self::$collators[$locale]->compare( $string1, $string2 );
        return $result === false ? strcmp( $string1, $string2 ) : (int)$result;
    }

    /**
     * metaphone(): the metaphone key of $string, at most $maxPhonemes phonemes long (0: no limit).
     *
     * On PHP 8.6 and later (metaphone() is deprecated, with no replacement in PHP) the built-in function is called
     * with its deprecation silenced. Where PHP no longer has it, '' (no key) is returned.
     *
     * @param string $string
     * @param int $maxPhonemes
     * @return string
     */
    public static function metaphone( $string, $maxPhonemes = 0 )
    {
        if ( PHP_VERSION_ID < 80600 )
        {
            return metaphone( (string)$string, (int)$maxPhonemes );
        }
        return function_exists( 'metaphone' ) ? (string)@metaphone( (string)$string, (int)$maxPhonemes ) : '';
    }
}
