<?php
/**
 * File containing the eZMutex class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/*!
  \class eZMutex ezmutex.php
  \brief The class eZMutex provides a file based mutex. The mutex works across processes.

*/

class eZMutex
{
    const STEAL_STRING = '_eZMutex_Steal';

    /**
     * Creates a mutex object for mutext <name>. The mutex is file based, and valid across PHP processes.
     * @param string $name
     */
    public function __construct( $name )
    {
        $this->Name = md5( $name );
        $mutexPath = eZDir::path( array( eZSys::cacheDirectory(),
                                         'ezmutex' ) );
        eZDir::mkdir( $mutexPath, false, true );
        $this->FileName = eZDir::path( array( $mutexPath,
                                              $this->Name ) );
        $this->MetaFileName = eZDir::path( array( $mutexPath,
                                                  $this->Name . '_meta' ) );
    }

    /*!
     \private
     Get file pointer
    */
    function fp()
    {
        if ( !isset( $GLOBALS['eZMutex_FP_' . $this->FileName] ) ||
             $GLOBALS['eZMutex_FP_' . $this->FileName] === false )
        {
            $GLOBALS['eZMutex_FP_' . $this->FileName] = fopen( $this->FileName, 'w' );
            if ( $GLOBALS['eZMutex_FP_' . $this->FileName] === false )
            {
                eZDebug::writeError( 'Failed to open file: ' . $this->FileName );
            }
        }
        return $GLOBALS['eZMutex_FP_' . $this->FileName];
    }

    /*!
     Test if mutex is locked.

     \return true if mutex is locked
    */
    function test()
    {
        if ( $fp = $this->fp() )
        {
            if ( flock( $fp, LOCK_EX | LOCK_NB ) )
            {
                flock( $fp, LOCK_UN );
                return false;
            }
        }
        return true;
    }

    /*!
     Lock. Blocks untill the mutex becomes available

     \return true if lock is successfull.
             false if it fails to require a lock.
    */
    function lock()
    {
        if ( $fp = $this->fp() )
        {
            if ( flock( $fp, LOCK_EX ) )
            {
                $this->clearMeta();
                $this->setMeta( 'timestamp', time() );
                return true;
            }
        }
        return false;
    }

    /*!
     Set metadata

     \param key
     \param value
    */
    function setMeta( $key, $value )
    {
        $content = $this->readMeta();
        $content[$key] = $value;
        eZFile::create( $this->MetaFileName, false, serialize( $content), true );
    }

    /*!
     Read meta data

     \param key

     \return value, null if no value is associated with the key.
    */
    function meta( $key )
    {
        $content = $this->readMeta();
        return isset( $content[$key] ) ? $content[$key] : null;
    }

    /*!
     Read the meta file as an array; empty if it is missing, unreadable or
     not a list of values.
     No file_exists() first: the holder's unlock() may delete the file between
     the check and the read. The file holds data, never objects.
    */
    private function readMeta()
    {
        $data = @file_get_contents( $this->MetaFileName );
        if ( $data === false || $data === '' )
        {
            return array();
        }
        $content = @unserialize( $data, array( 'allowed_classes' => false ) );
        return is_array( $content ) ? $content : array();
    }

    /*!
     Clear the meta data
    */
    function clearMeta()
    {
        $content = array();
        eZFile::create( $this->MetaFileName, false, serialize( $content), true );
    }

    /*!
     Unlock. Unlocks the mutex.

     \return true if the unlock is successfull.
    */
    function unlock()
    {
        if ( $fp = $this->fp() )
        {
            fclose( $fp );

            if ( file_exists( $this->MetaFileName ) )
            {
                @unlink( $this->MetaFileName );
            }

            if ( file_exists( $this->FileName ) )
            {
		@unlink( $this->FileName );
            }

            $GLOBALS['eZMutex_FP_' . $this->FileName] = false;
        }
        return false;
    }

    /*!
     Get the timestamp of when the mutex was locked

     \return GMT timestamp of when the mutex was created.
             false if no lock exists.
    */
    function lockTS()
    {
        return $this->test() ? $this->meta( 'timestamp' ) : false;
    }

    /*!
     Steal. The function will aquire a lock on the mutex when it's stolen.
     <code>
     $myMutex = new eZMutex( 'myMutex' );
     if ( $myMutex->steal() )
     {
         // protected code goes here
         $myMutex->unlock();
     }
     </code>

     \param force. If this is set to true, the process will steal the mutex, even if other processes are in the
                   process of stealing it as well.

     \return false If the process is not able to steal the mutex.
             true if the mutex is successfully stolen.
    */
    function steal( $force = false )
    {
        $stealMutex = new eZMutex( $this->Name . eZMutex::STEAL_STRING );
        if ( !$force )
        {
            // Aquire a steal mutex, and steal the mutex.
            if ( $stealMutex->test() )
            {
                return false;
            }
            if ( $stealMutex->lock() )
            {
                $stealMutex->setMeta( 'pid', getmypid() );
                if ( $this->lock() )
                {
                    // sleep for 1 second in case lock has only been granted beacause a larger
                    // cleanup is in progress.
                    sleep( 1 );
                    $stealMutex->unlock();
                    return true;
                }
            }
        }
        else
        {
            $stealMutex->killHolder();

            // If other steal mutex exists, kill it, and create your own.
            $this->unlock();
            return $this->lock();
        }
        return false;
    }

    /**
     * Ends the process recorded as the holder of this mutex with signal 9.
     *
     * Signals only while another process holds the lock and the recorded id passes signallablePid(). Stale holder
     * data next to a free lock, or a lock file that cannot be opened, never leads to a signal: the recorded id may
     * by then name an unrelated process, even the stealing process or its parent.
     *
     * @return bool true if the signal was delivered
     */
    public function killHolder()
    {
        if ( !function_exists( 'posix_kill' ) || !$this->heldElsewhere() )
        {
            return false;
        }
        $pid = self::signallablePid( $this->meta( 'pid' ) );
        if ( $pid === null )
        {
            return false;
        }
        eZDebug::writeNotice( "Ending lock holder process $pid" );
        return @posix_kill( $pid, 9 );
    }

    /**
     * Whether a lock on the mutex file is held through another open file handle right now.
     *
     * Probes on a handle of its own: closing or unlocking the shared handle of fp() would release a lock this
     * process holds.
     *
     * @return bool false as well when the lock file cannot be opened
     */
    private function heldElsewhere()
    {
        $fp = @fopen( $this->FileName, 'c' );
        if ( $fp === false )
        {
            return false;
        }
        $wouldBlock = 0;
        if ( flock( $fp, LOCK_EX | LOCK_NB, $wouldBlock ) )
        {
            flock( $fp, LOCK_UN );
            fclose( $fp );
            return false;
        }
        fclose( $fp );
        return $wouldBlock === 1;
    }

    /**
     * Returns $value as a process id that may be signalled, or null.
     *
     * Accepts an int or a string of 1 to 10 digits. Refuses ids up to 1 (0 and negative ids signal process groups,
     * 1 is init), ids above 2147483647 (posix_kill() takes a 32 bit id, larger values would wrap), the own process
     * and its parent.
     *
     * @param mixed $value
     * @return int|null
     */
    public static function signallablePid( $value )
    {
        if ( is_int( $value ) )
        {
            $pid = $value;
        }
        else if ( is_string( $value ) && preg_match( '/^[0-9]{1,10}\z/', $value ) )
        {
            $pid = (int) $value;
        }
        else
        {
            return null;
        }
        if ( $pid <= 1 || $pid > 2147483647 || $pid === getmypid() )
        {
            return null;
        }
        if ( function_exists( 'posix_getppid' ) && $pid === posix_getppid() )
        {
            return null;
        }
        return $pid;
    }

    public $Name;
    public $FileName;
    public $MetaFileName;

}

?>
