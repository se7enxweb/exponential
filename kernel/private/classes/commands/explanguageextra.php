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
                             "answer that long. If there is one, clear its cache after the first run.\n" .
                             "disable is refused while there is a language without a place.\n" .
                             "\n" .
                             "./console exp:language:extra\n" .
                             "./console exp:language:extra --files\n" .
                             "./console exp:language:extra enable\n" .
                             "./console exp:language:extra enable --platform-cache-cleared\n" .
                             "./console exp:language:extra disable",
            'use-session' => false,
            'use-modules' => true,
            'use-extensions' => true,
        ) );
        $options = $this->startup( '[files][platform-cache-cleared]', '[action]', array(
            'files' => 'Name each file that reads the 62 places itself, not only how many there are',
            'platform-cache-cleared' => 'With enable: the cache of the Platform was cleared after the first run',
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
                \expExtraLanguageSwitch::enable( !empty( $options['platform-cache-cleared'] ) );
            else if ( $action === 'disable' )
                \expExtraLanguageSwitch::disable();
            $files = $action === 'status' ? \expExtraLanguageSwitch::filesReadingMasks( \expExtraLanguageSwitch::directories() ) : array();
            $lines = self::lines( \expExtraLanguageState::read(), $action === 'status' ? \expExtraLanguageSwitch::obstacles() : array(),
                                  count( \expExtraLanguage::fetchAll() ), $files, !empty( $options['files'] ), \expExtraLanguageSwitch::secondsLeft(),
                                  \expExtraLanguageSwitch::platformRelease() !== '' );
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
     * @return string[]
     */
    public static function lines( $state, array $obstacles, $count, array $files, $named, $left = 0, $platform = false )
    {
        $lines = array();
        if ( $state === \expExtraLanguageState::ENABLED )
            $lines[] = "Languages beyond the 62nd: on, $count of them without a place";
        else if ( $state === \expExtraLanguageState::PENDING )
        {
            $lines[] = 'Languages beyond the 62nd: being switched on, none can be added yet';
            $lines[] = ( $platform ? 'Clear' : 'If a Platform uses this database, clear' ) . ' its cache now, in its directory: php bin/console cache:pool:clear cache.global_clearer';
            $lines[] = ( $left > 0 ? sprintf( 'Then, in %d:%02d minutes, run: ', intdiv( $left, 60 ), $left % 60 ) : 'Then run: ' )
                     . './console exp:language:extra enable' . ( $platform ? ' --platform-cache-cleared' : '' );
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
