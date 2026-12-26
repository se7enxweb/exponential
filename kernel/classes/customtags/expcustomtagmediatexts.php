<?php
/**
 * The texts the templates of the media custom tags write (button labels, headings, notices), as one table: every
 * template reads it with fetch( 'customtag', 'media_texts' ) and writes $mt['<English text>']. They are translated
 * from the custom tag catalogue (share/translations-customtags/<locale>/translation.ts, context content/customtags)
 * like the tags' labels, so no template carries an i18n string of its own. Generated with the media family.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagMediaTexts
{
    /** The English sources */
    const SOURCES = array(
        '%count images',
        '%n of %count',
        'All rights reserved',
        'Captions',
        'Chapters',
        'Close',
        'Download the PDF (%size)',
        'Download the audio file',
        'Download the slides',
        'Download the video',
        'Episode %n',
        'Listen',
        'Listen to the pronunciation',
        'Look left',
        'Look right',
        'Media credits',
        'Next',
        'Open the full image',
        'Open the large image',
        'Panorama, scroll to look around',
        'Pause',
        'Play',
        'Play the animation',
        'Play the video: %title',
        'Play: %label',
        'Position',
        'Previous',
        'Read aloud',
        'Season %n',
        'Show the other image',
        'Slide %n of %count',
        'Sound off',
        'Sound on',
        'Standard version',
        'Stop',
        'This content cannot be shown.',
        'Transcript',
        'Turn',
        'Version with audio description',
        'Watch',
        'Your browser cannot show the PDF here.',
        'Zoom in',
        'Zoom out',
        'carousel',
        'map on OpenStreetMap',
        'slide',
        'slide deck',
    );

    /** @var array|null locale => the escaped table of this request */
    protected static $cache = array();

    /**
     * The template fetch function media_texts.
     *
     * @return array array( 'result' => source => escaped translation )
     */
    public static function fetchAll()
    {
        return array( 'result' => self::all() );
    }

    /**
     * Every text, translated in the current locale and escaped for HTML.
     *
     * @return array source => escaped translation
     */
    public static function all()
    {
        $locale = (string)expCustomTagTranslations::locale();
        if ( !isset( self::$cache[$locale] ) )
        {
            $table = array();
            foreach ( self::SOURCES as $source )
                $table[$source] = expCustomTagEscaper::html( expCustomTagTranslations::tr( $source ) );
            self::$cache[$locale] = $table;
        }
        return self::$cache[$locale];
    }

    /** Forgets the tables (tests that change the locale). */
    public static function reset()
    {
        self::$cache = array();
    }
}
