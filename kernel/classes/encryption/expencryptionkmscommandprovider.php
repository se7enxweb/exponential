<?php
/**
 * File containing the expEncryptionKmsCommandProvider class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A KMS/HSM through two commands of the operator's choice: the secret part goes base64 to the wrap command's stdin and
 * its stdout is kept; the unwrap command gets that back on stdin and answers the base64 of the secret part. Nothing is
 * written to a file and nothing is on a command line; {key} in an argument is the key id.
 *
 *   [KmsCommandSettings]
 *   WrapCommand[]=/usr/local/bin/exp-kms-wrap
 *   WrapCommand[]={key}
 *   UnwrapCommand[]=/usr/local/bin/exp-kms-unwrap
 *   UnwrapCommand[]={key}
 *
 * The unwrap command may ignore its input, for example one that asks the service by {key} only. The wrap command has to
 * read all of it: that is the key to protect.
 *
 * The scripts call the service (Vault transit, a cloud KMS CLI, a PKCS#11 tool) with the credentials of the server.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionKmsCommandProvider implements expEncryptionKmsProvider
{
    /** @var array|null wrap, unwrap (argument lists), for tests */
    public static $commandsForTest = null;

    public function name()
    {
        return 'command';
    }

    public function availability()
    {
        $commands = self::commands();
        $ok = $commands['wrap'] !== array() && $commands['unwrap'] !== array();
        return array( 'available' => $ok, 'reason' => $ok ? '' : 'encryption.ini [KmsCommandSettings] WrapCommand[] and UnwrapCommand[] are not set' );
    }

    public function wrap( $secret, $keyID )
    {
        $result = $this->run( 'wrap', base64_encode( (string)$secret ), $keyID );
        $wrapped = trim( $result['stdout'] );
        if ( $result['code'] !== 0 || $wrapped === '' )
            throw new RuntimeException( 'expEncryptionKmsCommandProvider: the wrap command failed' );
        return $wrapped;
    }

    public function unwrap( $wrapped, $keyID )
    {
        try
        {
            $result = $this->run( 'unwrap', (string)$wrapped, $keyID );
        }
        catch ( Throwable $e )
        {
            return null;
        }
        $secret = base64_decode( trim( $result['stdout'] ), true );
        return $result['code'] === 0 && $secret !== false && $secret !== '' ? $secret : null;
    }

    /**
     * @param string $which
     * @param string $stdin
     * @param string $keyID
     * @return array
     */
    protected function run( $which, $stdin, $keyID )
    {
        $command = self::commands()[$which];
        if ( !$command )
            throw new RuntimeException( "expEncryptionKmsCommandProvider: no $which command" );
        $command = array_map( function ( $part ) use ( $keyID ) { return str_replace( '{key}', (string)$keyID, (string)$part ); }, $command );
        return expEncryptionProcess::run( $command, $stdin, array(), null, 60,
                                          $which === 'unwrap' ? expEncryptionProcess::INPUT_MAY_BE_LEFT : false );
    }

    /** @return array wrap, unwrap */
    protected static function commands()
    {
        if ( self::$commandsForTest !== null )
            return self::$commandsForTest + array( 'wrap' => array(), 'unwrap' => array() );
        return array( 'wrap' => array_values( array_filter( (array)expEncryption::setting( 'KmsCommandSettings', 'WrapCommand', array() ), 'strlen' ) ),
                      'unwrap' => array_values( array_filter( (array)expEncryption::setting( 'KmsCommandSettings', 'UnwrapCommand', array() ), 'strlen' ) ) );
    }
}

?>
