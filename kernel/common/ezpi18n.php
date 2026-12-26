<?php
/**
 * File containing the ezpI18n class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

class ezpI18n
{
    /**
     * Indicates if text translation is enabled or not.
     * @see ezpI18n::isEnabled()
     *
     * @var null|bool
     */
    protected static $isEnabled = null;

    /**
     * Replaces keys found in \a $text with values in \a $arguments.
     * If \a $arguments is an associative array it will use the argument
     * keys as replacement keys. If not it will convert the index to
     * a key looking like %n, where n is a number between 1 and 9.
     *
     * @param string $string
     * @param array $arguments
     * @return string
    */
    protected static function insertArguments( $text, $arguments )
    {
        if ( is_array( $arguments ) )
        {
            $replaceList = array();
            foreach ( $arguments as $argumentKey => $argumentItem )
            {
                if ( is_int( $argumentKey ) )
                    $replaceList['%' . ( ($argumentKey%9) + 1 )] = $argumentItem;
                else
                    $replaceList[$argumentKey] = $argumentItem;
            }
            $text = strtr( $text, $replaceList );
        }
        return $text;
    }

    /**
     * Enabled if the site.ini settings RegionalSettings/TextTranslation is set to disabled
     *
     * @return bool
    */
    protected static function isEnabled()
    {
        if ( self::$isEnabled === null )
        {
            $ini = eZINI::instance();
            $useTextTranslation = $ini->variable( 'RegionalSettings', 'TextTranslation' ) != 'disabled';
            self::$isEnabled = $useTextTranslation || eZTranslatorManager::dynamicTranslationsEnabled();
        }
        return self::$isEnabled;
    }

    /**
     * Whether a source is a message key (approval_mail_subject, mail_link_expired) rather than a text: lower-case words
     * joined by underscores. An extension that writes its texts as keys keeps their English in an eng-GB catalogue, so
     * a key is looked up in eng-GB too, where a text is its own English and is not.
     *
     * @param string $source
     * @return bool
     */
    public static function isMessageKey( $source )
    {
        return is_string( $source ) && preg_match( '/^[a-z][a-z0-9]*(?:_[a-z0-9]+)+$/', $source ) === 1;
    }

    /**
     * The translation of a library custom tag's text from the catalogue of the tags (share/translations-customtags,
     * expCustomTagTranslations); null for every other context and for a text that catalogue does not have, which is
     * then looked up in the regular catalogues.
     *
     * @param string|null $context
     * @param string $source
     * @param string|null $comment
     * @param string $localeCode
     * @return string|null
     */
    public static function customTagText( $context, $source, $comment, $localeCode )
    {
        if ( $context !== 'design/standard/content/datatype/customtag' && $context !== 'content/customtags' )
            return null;
        return expCustomTagTranslations::lookup( $context, $source, $comment, $localeCode );
    }

    /**
     * Resets the state ezpI18n class.
     */
    public static function reset()
    {
        self::$isEnabled = null;
    }

    /**
     * Translates the source \a $source with context \a $context and optional comment \a $comment
     * and returns the translation if translations are enabled.
     * Uses {@link ezpI18n::translateText()}
     *
     * Example:
     * translate( 'content/view', 'There are %count nodes in this list out of %total total nodes.', 'Children view of nodes for whole site', array( '%count' => $c, '%total' => $t ) );
     *
     * @param string $context
     * @param string $source
     * @param string|null $comment
     * @param array|null $arguments
     * @return string
     */
    public static function tr( $context, $source, $comment = null, $arguments = null )
    {
        if ( self::isEnabled() )
        {
            return self::translateText( $context, $source, $comment, $arguments );
        }
        return self::insertArguments( $source, $arguments );
    }

    /**
     * Translates the source \a $source with context \a $context and optional comment \a $comment
     * and returns the translation if locale code is not eng-GB.
     * Uses {@link eZTranslatorMananger::translate()} to do the actual translation
     *
     * Example:
     * translateText( 'content/view', 'There are %count nodes in this list out of %total total nodes.', 'Children view of nodes for whole site', array( '%count' => $c, '%total' => $t ) );
     *
     * @param string $context
     * @param string $source
     * @param string|null $comment
     * @param array|null $arguments
     * @return string
     */
    protected static function translateText( $context, $source, $comment = null, $arguments = null )
    {
        $localeCode = eZLocale::instance()->localeFullCode();
        // eng-GB is the source locale and has no translation file, so its lookups are
        // skipped (and with them the missing-translation debug noise), except for a message key, whose English is
        // in the eng-GB catalogue of the extension that uses it (isMessageKey()). eng-US has its
        // own translation (US spelling and wording) and is looked up like any locale.
        if ( $localeCode == 'eng-GB' && !self::isMessageKey( $source ) )
        {
            return self::insertArguments( $source, $arguments );
        }

        $tagText = self::customTagText( $context, $source, $comment, $localeCode );
        if ( $tagText !== null )
            return self::insertArguments( $tagText, $arguments );

        $ini = eZINI::instance();
        $useCache = $ini->variable( 'RegionalSettings', 'TranslationCache' ) != 'disabled';
        eZTSTranslator::initialize( $context, $localeCode, 'translation.ts', $useCache );

        // Bork translation: Makes it easy to see what is not translated.
        // If no translation is found in the eZTSTranslator, a Bork translation will be returned.
        // Bork is different than, but similar to, eng-GB, and is enclosed in square brackets [].
        $developmentMode = $ini->variable( 'RegionalSettings', 'DevelopmentMode' ) != 'disabled';
        if ( $developmentMode )
        {
            eZBorkTranslator::initialize();
        }

        $man = eZTranslatorManager::instance();
        $trans = $man->translate( $context, $source, $comment );
        if ( $trans !== null ) {
            return self::insertArguments( $trans, $arguments );
        }

        // The source texts are American English, so a text the eng-US file does not reword is shown as it is
        // written: not a missing translation. Logging every one of them wrote a debug.log line per text per page
        // on every eng-US siteaccess (the file rotated about once a minute with debug output on).
        if ( $localeCode == 'eng-US' )
            return self::insertArguments( $source, $arguments );

        if ( $comment != null and strlen( $comment ) > 0 )
            eZDebug::writeDebug( "Missing translation for message in context: '$context' with comment: '$comment'. The untranslated message is: '$source'", __METHOD__ );
        else
            eZDebug::writeDebug( "Missing translation for message in context: '$context'. The untranslated message is: '$source'", __METHOD__ );

        return self::insertArguments( $source, $arguments );
    }
}

?>
