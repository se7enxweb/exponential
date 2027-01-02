<?php
/**
 * The code of bin/php/ezsqldiff.php, moved into a class (#207 stage 1). The file bin/php/ezsqldiff.php is one call to it.
 * @description Show the differences between two database schemas; the exit code tells if they differ
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of bin/php/ezsqldiff.php:
 *
 *
 * File containing the ezsqldiff.php script.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace
{


function loadDatabaseSchema( $type, $host, $user, $password, $socket, $db, $cli )
{
    $dbSchema = false;
    if ( file_exists( $db ) and is_file( $db ) )
    {
        $dbSchema = eZDbSchema::instance( array( 'type' => $type,
                                                 'schema' => eZDbSchema::read( $db ) ) );
        return $dbSchema;
    }
    else
    {
        $parameters = array( 'use_defaults' => false,
                             'server' => $host,
                             'user' => $user,
                             'password' => $password,
                             'database' => $db );
        if ( $socket )
            $parameters['socket'] = $socket;
        $dbInstance = eZDB::instance( 'ez' . $type,
                                       $parameters,
                                       true );

        if ( !is_object( $dbInstance ) )
        {
            $cli->error( 'Could not initialize database:' );
            $cli->error( '* No database handler was found for $type' );
            return $dbSchema;
        }
        if ( !$dbInstance->isConnected() )
        {
            $cli->error( "Could not initialize database:" );
            $msg = "* Tried database '$db'";
            if ( strlen( $host ) > 0 )
            {
                $msg .= " at host '$host'";
            }
            else
            {
                $msg .= " locally";
            }
            if ( strlen( $user ) > 0 )
            {
                $msg .= " with user '$user'";
            }
            if ( strlen( $password ) > 0 )
                $msg .= " and with a password";
            $cli->error( $msg );

            // Fetch the database error message if there is one
            // It will give more feedback to the user what is wrong
            $msg = $dbInstance->errorMessage();
            if ( $msg )
            {
                $number = $dbInstance->errorNumber();
                if ( $number > 0 )
                    $msg .= '(' . $number . ')';
                $cli->error( '* ' . $msg );
            }
            return $dbSchema;
        }

        return eZDbSchema::instance( $dbInstance );
    }
}

function loadLintSchema( $dbSchema, $cli )
{
    return new eZLintSchema( false, $dbSchema );
}
}

namespace Exponential\Command\Kernel
{

class Ezsqldiff extends \Exponential\Runnable\Command
{
    public function run()
    {
        // the script's variables were globals; functions of the script read them with "global"
        foreach ( array( 'cli', 'differences', 'ini', 'matchDB', 'matchDBHost', 'matchDBPassword', 'matchDBSocket', 'matchDBUser', 'matchSchema', 'matchType', 'options', 'script', 'sourceDB', 'sourceDBHost', 'sourceDBPassword', 'sourceDBSocket', 'sourceDBUser', 'sourceSchema', 'sourceType', 'sql' ) as $__name )
            ${$__name} = &$GLOBALS[$__name];
        unset( $__name );

        $cli = $this->cli();
        $script = $this->script( array( 'description' => ( "Exponential SQL diff\n\n" .
                                                                "Displays differences between two database schemas,\n" .
                                                                "and sets exit code based whether there is a difference or not\n" .
                                                                "\n" .
                                                                "ezsqldiff.php --type mysql --user=root stable32 stable33" ),
                                             'use-session' => false,
                                             'use-modules' => true,
                                             'use-extensions' => true ) );

        $options = $this->startup( "[source-type:][source-host:][source-user:][source-password;][source-socket:]" .
                                        "[match-type:][match-host:][match-user:][match-password;][match-socket:]" .
                                        "[t:|type:][host:][u:|user:][p:|password;][socket:]" .
                                        "[lint-check]" .
                                        "[reverse][check-only]",
                                        "[source][match]",
                                        array( 'source-type' => ( "Which database type to use for source, can be one of:\n" .
                                                                  "mysql, postgresql" ),
                                               'source-host' => "Connect to host source database",
                                               'source-user' => "User for login to source database",
                                               'source-password' => "Password to use when connecting to source database",
                                               'source-socket' => 'Socket to connect to source database (only for MySQL)',
                                               'match-type' => ( "Which database type to use for match, can be one of:\n" .
                                                                 "mysql, postgresql" ),
                                               'match-host' => "Connect to host match database",
                                               'match-user' => "User for login to match database",
                                               'match-password' => "Password to use when connecting to match database",
                                               'match-socket' => 'Socket to connect to match database (only for MySQL)',
                                               'type' => ( "Which database type to use for match and source, can be one of:\n" .
                                                           "mysql, postgresql" ),
                                               'host' => "Connect to host match and source database",
                                               'user' => "User for login to match and source database",
                                               'password' => "Password to use when connecting to match and source database",
                                               'socket' => 'Socket to connect to match and source database (only for MySQL)',
                                               'lint-check' => 'Instead of comparing 2 datase schemas, verify source database schema for standards compliance',
                                               'reverse' => "Reverse the differences",
                                               'check-only' => "Don't show SQLs for the differences, just set exit code and return"
                                               ) );

        if ( count( $options['arguments'] ) < 1 )
        {
            $cli->error( "Missing source database" );
            $script->shutdown( 1 );
        }

        if ( count( $options['arguments'] ) < 2 and
             !$options['lint-check'] )
        {
            $cli->error( "Missing match database" );
            $script->shutdown( 1 );
        }

        $sourceType = $options['source-type'] ? $options['source-type'] : $options['type'];
        $sourceDBHost = $options['source-host'] ? $options['source-host'] : $options['host'];
        $sourceDBUser = $options['source-user'] ? $options['source-user'] : $options['user'];
        $sourceDBPassword = $options['source-password'] ? $options['source-password'] : $options['password'];
        $sourceDBSocket = $options['source-socket'] ? $options['source-socket'] : $options['socket'];
        $sourceDB = $options['arguments'][0];

        if( !is_string( $sourceDBPassword ) )
            $sourceDBPassword = '';

        $matchType = $options['match-type'] ? $options['match-type'] : $options['type'];
        $matchDBHost = $options['match-host'] ? $options['match-host'] : $options['host'];
        $matchDBUser = $options['match-user'] ? $options['match-user'] : $options['user'];
        $matchDBPassword = $options['match-password'] ? $options['match-password'] : $options['password'];
        $matchDBSocket = $options['match-socket'] ? $options['match-socket'] : $options['socket'];
        $matchDB = count( $options['arguments'] ) >= 2 ? $options['arguments'][1] : '';

        if ( !is_string( $matchDBPassword ) )
            $matchDBPassword = '';

        if ( strlen( trim( $sourceType ) ) == 0 )
        {
            $cli->error( "No source type chosen" );
            $script->shutdown( 1 );
        }
        if ( strlen( trim( $matchType ) ) == 0 )
        {
            if ( !$options['lint-check'] )
            {
                $cli->error( "No match type chosen" );
                $script->shutdown( 1 );
            }
        }

        $ini = \eZINI::instance();

        $sourceSchema = loadDatabaseSchema( $sourceType, $sourceDBHost, $sourceDBUser, $sourceDBPassword, $sourceDBSocket, $sourceDB, $cli );
        if ( !$sourceSchema )
        {
            $cli->error( "Failed to load schema from source database" );
            $script->shutdown( 1 );
        }

        if ( $options['lint-check'] )
        {
            $matchType = $sourceType;
            $matchSchema = $sourceSchema;
            unset( $sourceSchema );
            $sourceSchema = loadLintSchema( $matchSchema, $cli );
        }
        else
        {
            $matchSchema = loadDatabaseSchema( $matchType, $matchDBHost, $matchDBUser, $matchDBPassword, $matchDBSocket, $matchDB, $cli );
            if ( !$matchSchema )
            {
                $cli->error( "Failed to load schema from match database" );
                $script->shutdown( 1 );
            }
        }

        if ( $options['reverse'] )
        {
            $differences = \eZDbSchemaChecker::diff( $sourceSchema->schema( array( 'engine_kind' => true ) ), $matchSchema->schema( array( 'engine_kind' => true ) ), $sourceType, $matchType );
            if ( !$options['check-only'] )
            {
                $cli->output( "-- Difference in SQL commands for " . $sourceSchema->schemaName() );
                $sql = $sourceSchema->generateUpgradeFile( $differences );
                $cli->output( $sql );
            }
        }
        else
        {
            $differences = \eZDbSchemaChecker::diff( $matchSchema->schema( array( 'engine_kind' => true ) ), $sourceSchema->schema( array( 'engine_kind' => true ) ), $matchType, $sourceType );
            if ( !$options['check-only'] )
            {
                $cli->output( "-- Difference in SQL commands from " . $sourceSchema->schemaName() . " to " . $matchSchema->schemaName() );
                $sql = $matchSchema->generateUpgradeFile( $differences );
                $cli->output( $sql );
            }
        }

        if ( count( $differences ) > 0 )
            $script->setExitCode( 1 );

        $script->shutdown();
    }
}

}
