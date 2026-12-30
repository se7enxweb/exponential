<?php
/**
 * @description Switch content languages beyond the 62nd on or off, and show what stands against it; without an argument it only shows the state
 * @alias exp:language:extra
 *
 * File containing the exp:language:extra command.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Explanguageextra extends \Exponential\Runnable\Command
{
    public function run()
    {
        $this->script( array(
            'description' => "Content languages beyond the 62nd\n" .
                             "An installation has 62 places for content languages. Switched on here, it can have more: a further\n" .
                             "language takes a free place if there is one, else it is a language without a place. Content can be\n" .
                             "translated into such a language, but not be created in it: the main language has a place.\n" .
                             "Without an argument the command shows the state, what stands against switching on, and which\n" .
                             "extensions and settings read the 62 places themselves; they do not see the other languages.\n" .
                             "enable is refused while old software on the same database could lose translations. It takes two\n" .
                             "runs, at least 6 minutes apart by the clock of the database: a Platform on it can have the old\n" .
                             "answer that long. The second run needs --confirm-other-software: not every other software on the\n" .
                             "database can be recognized, so you confirm that none could lose translations.\n" .
                             "disable is refused while there is a language without a place.\n" .
                             "\n" .
                             "./console exp:language:extra\n" .
                             "./console exp:language:extra --files\n" .
                             "./console exp:language:extra enable\n" .
                             "./console exp:language:extra enable --confirm-other-software\n" .
                             "./console exp:language:extra disable",
            'use-session' => false,
            'use-modules' => true,
            'use-extensions' => true,
        ) );
        $options = $this->startup( '[files][confirm-other-software][platform-cache-cleared]', '[action]', array(
            'files' => 'Name each file that reads the 62 places itself, not only how many there are',
            'confirm-other-software' => 'With enable, second run: no other software writes to this database, or it is a version that knows languages beyond the 62nd or refuses to save, and its cache was cleared after the first run',
            'platform-cache-cleared' => 'Accepted for older scripts, not enough on its own: the second run always needs --confirm-other-software',
        ) );
        $action = isset( $options['arguments'][0] ) ? (string)$options['arguments'][0] : 'status';
        if ( count( $options['arguments'] ) > 1 || !in_array( $action, array( 'status', 'enable', 'disable' ), true ) )
        {
            $this->error( 'FAIL: the argument is enable or disable, or none' );
            $this->shutdown( 2 );
        }
        try
        {
            if ( $action === 'enable' )
                \expExtraLanguageSwitch::enable( !empty( $options['platform-cache-cleared'] ), !empty( $options['confirm-other-software'] ) );
            else if ( $action === 'disable' )
                \expExtraLanguageSwitch::disable();
            $files = $action === 'status' ? \expExtraLanguageSwitch::filesReadingMasks( \expExtraLanguageSwitch::directories() ) : array();
            $lines = self::lines( \expExtraLanguageState::read(), $action === 'status' ? \expExtraLanguageSwitch::obstacles() : array(),
                                  count( \expExtraLanguage::fetchAll() ), $files, !empty( $options['files'] ), \expExtraLanguageSwitch::secondsLeft(),
                                  \expExtraLanguageSwitch::platformRelease() !== '', \expExtraLanguageSwitch::registeredPlatform() );
        }
        catch ( \RuntimeException $e )
        {
            $this->error( 'FAIL: ' . $e->getMessage() );
            $this->shutdown( 1 );
        }
        foreach ( $lines as $line )
            $this->output( $line );
        $this->shutdown( 0 );
    }

    /**
     * What the command shows. Pure.
     *
     * @param string $state see expExtraLanguageState
     * @param string[] $obstacles
     * @param int $count of the languages without a place
     * @param array $files file => number of lines
     * @param bool $named whether each file is named
     * @param int $left seconds until the second run
     * @param bool $platform whether a Platform is noted in the database
     * @param string $registered line and version of the Platform that says it knows these languages, '' without one
     * @return string[]
     */
    public static function lines( $state, array $obstacles, $count, array $files, $named, $left = 0, $platform = false, $registered = '' )
    {
        $lines = array();
        if ( $state === \expExtraLanguageState::ENABLED )
            $lines[] = "Languages beyond the 62nd: on, $count of them without a place";
        else if ( $state === \expExtraLanguageState::PENDING )
        {
            $lines[] = 'Languages beyond the 62nd: being switched on, none can be added yet';
            $lines[] = ( $platform ? 'Clear' : 'If a Platform uses this database, clear' ) . ' its cache now, in its directory: php bin/console cache:pool:clear cache.global_clearer';
            $lines[] = ( $left > 0 ? sprintf( 'Then, in %d:%02d minutes, run: ', intdiv( $left, 60 ), $left % 60 ) : 'Then run: ' )
                     . './console exp:language:extra enable --confirm-other-software';
            $lines[] = 'With this option you confirm: no other software writes to this database, or it is a version that knows languages beyond the 62nd or refuses to save; and its cache has been cleared.';
            if ( $registered !== '' )
                $lines[] = "The Platform $registered says that it knows these languages. Another Platform on this database would not be noticed: check that there is none.";
            $lines[] = 'Which versions these are: doc/eng-us/guides/content-languages.md, section 13';
        }
        else
            $lines[] = 'Languages beyond the 62nd: off';
        foreach ( $obstacles as $text )
            $lines[] = ( $state === '' ? 'Stands against switching on: ' : 'WARN ' ) . $text;
        if ( $files )
        {
            $lines[] = count( $files ) . ' files of extensions and settings read the 62 places themselves and do not see the other languages' . ( $named ? ':' : ' (--files names them)' );
            if ( $named )
                foreach ( $files as $file => $number )
                    $lines[] = "  $file: $number";
        }
        return $lines;
    }
}

}
