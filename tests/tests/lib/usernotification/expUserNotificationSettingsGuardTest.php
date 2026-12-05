<?php
/**
 * Versioned usernotification.ini files must not carry an outward destination: no DSN under [Transports] and no
 * [Channel_sms] To. Both belong in the secrets override of the installation.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group lib
 */

class expUserNotificationSettingsGuardTest extends PHPUnit\Framework\TestCase
{
    private static function versionedIniFiles()
    {
        $root = dirname( __DIR__, 4 );
        $output = array();
        exec( 'git -C ' . escapeshellarg( $root ) . ' ls-files -- ' . escapeshellarg( '*usernotification.ini' )
              . ' ' . escapeshellarg( '*usernotification.ini.append.php' ) . ' ' . escapeshellarg( '*usernotification.ini.php' )
              . ' ' . escapeshellarg( '*usernotification.ini.append' ), $output, $code );
        if ( $code !== 0 )
            return null;
        return array_map( function ( $file ) use ( $root ) { return $root . '/' . $file; }, $output );
    }

    /**
     * @param string $text the INI text
     * @return string[] line number => problem, for every outward destination set
     */
    private static function problems( $text )
    {
        $problems = array();
        $section = '';
        foreach ( preg_split( '/\R/', (string)$text ) as $number => $line )
        {
            if ( preg_match( '/^\s*\[([^\]]+)\]\s*$/', $line, $m ) )
            {
                $section = trim( $m[1] );
                continue;
            }
            if ( $section === 'Transports' && preg_match( '/^\s*(Chat|Sms|Push)\s*\[[^\]]*\]\s*=\s*(\S.*)$/', $line, $m ) )
                $problems[$number + 1] = $m[1] . ' transport DSN set';
            elseif ( $section === 'Channel_sms' && preg_match( '/^\s*To\s*=\s*\S/', $line ) )
                $problems[$number + 1] = 'SMS destination set';
        }
        return $problems;
    }

    public function testNoVersionedIniCarriesAnOutwardDestination()
    {
        $files = self::versionedIniFiles();
        if ( $files === null )
            $this->markTestSkipped( 'no git checkout to list the versioned INI files' );
        $this->assertNotEmpty( $files, 'settings/usernotification.ini is versioned' );
        $found = array();
        foreach ( $files as $file )
        {
            if ( !is_file( $file ) )
                continue;
            foreach ( self::problems( file_get_contents( $file ) ) as $line => $problem )
                $found[] = basename( $file ) . ':' . $line . ' ' . $problem;
        }
        $this->assertSame( array(), $found, implode( "\n", $found ) );
    }

    public function testTheGuardRecognisesADestination()
    {
        $bad = "[Transports]\n# Chat[team]=\nChat[team]=slack://secret@default\nSms[x]=null://null\n[Channel_sms]\nTo=+10000000000\n";
        $this->assertSame( array( 3, 4, 6 ), array_keys( self::problems( $bad ) ) );
        $good = "[Transports]\nChat[team]=\n# Push[x]=null://null\n[Channel_sms]\nTo=\n[Other]\nTo=x\nChat[team]=y\n";
        $this->assertSame( array(), self::problems( $good ) );
    }
}
