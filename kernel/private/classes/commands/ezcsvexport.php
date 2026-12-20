<?php
/**
 * The code of bin/php/ezcsvexport.php, moved into a class (#207 stage 1). The file bin/php/ezcsvexport.php is one call to it.
 * @description Export the subtree below a node to one CSV file per content class (--storage-dir)
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of bin/php/ezcsvexport.php:
 *
 *
 * File containing the ezcsvexport.php bin script
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\Command\Kernel
{

class Ezcsvexport extends \Exponential\Runnable\Command
{
    /**
     * The stored file of an attribute that has one, from the attribute's toString(): ezimage gives "path|alternative
     * text", ezbinaryfile and ezmedia "path|original file name". Returns the path of the stored file (empty when the
     * attribute has none), the name it is written to in the storage directory, and the value of the CSV column, which
     * is what ezcsvimport.php reads back (the file name, for an image followed by "|" and its alternative text). Null
     * for an attribute without a stored file.
     *
     * @param string $datatypeString
     * @param string $string the attribute's toString()
     * @return array|null array( 'path' => string, 'name' => string, 'value' => string )
     */
    public static function storedFile( $datatypeString, $string )
    {
        if ( !in_array( $datatypeString, array( 'ezimage', 'ezbinaryfile', 'ezmedia' ), true ) )
            return null;

        $parts = explode( '|', (string)$string, 2 );
        $path = $parts[0];
        $second = isset( $parts[1] ) ? $parts[1] : '';

        if ( $datatypeString === 'ezimage' )
        {
            $name = $path === '' ? '' : basename( $path );
            // the alternative text goes with the image, which ezimage's fromString() reads back
            $value = ( $name === '' || $second === '' ) ? $name : $name . '|' . $second;
        }
        else
        {
            $name = $path === '' ? '' : ( $second !== '' ? basename( $second ) : basename( $path ) );
            $value = $name;
        }
        return array( 'path' => $path, 'name' => $name, 'value' => $value );
    }

    /**
     * Copies a stored file (var/<site>/storage/...) to $target, through the cluster file handler, so the export also
     * works when the files are kept in a database or on a DFS mount.
     *
     * @param string $path
     * @param string $target
     * @return bool
     */
    protected static function copyStoredFile( $path, $target )
    {
        $file = \eZClusterFileHandler::instance( $path );
        if ( !$file->exists() )
            return false;
        $localPath = $file->fetchUnique();
        $copied = is_string( $localPath ) && \eZFileHandler::copy( $localPath, $target );
        if ( is_string( $localPath ) && $localPath !== $path )
            $file->fileDeleteLocal( $localPath );
        return (bool)$copied;
    }

    public function run()
    {
        // the script's variables were globals; functions of the script read them with "global"
        foreach ( array( 'attribute', 'attributeStringContent', 'binaryData', 'childNode', 'classIdentifier', 'cli', 'datatypeString', 'fp', 'imageFile', 'imagePathParts', 'key', 'node', 'nodeID', 'object', 'objectData', 'openedFPs', 'options', 'script', 'status', 'storageDir', 'subTree', 'subTreeCount', 'success', 'tempFP' ) as $__name )
            ${$__name} = &$GLOBALS[$__name];
        unset( $__name );

        $cli = $this->cli();
        $script = $this->script( array( 'description' => ( "Export the subtree below a node to one CSV file per content class\n" .
                                                                "\n" .
                                                                "ezcsvexport.php --storage-dir=export 2" ),
                                             'use-session' => false,
                                             'use-modules' => true,
                                             'use-extensions' => true,
                                             'user' => true ) );

        $options = $this->startup( "[storage-dir:]",
                                        "[node]",
                                        array( 'storage-dir' => 'directory to place exported files in' ),
                                        false,
                                        array( 'user' => true ) );

        if ( count( $options['arguments'] ) < 1 )
        {
            $cli->error( 'Specify a node to export' );
            $script->shutdown( 1 );
        }

        $nodeID = $options['arguments'][0];

        if ( !is_numeric( $nodeID ) )
        {
            $cli->error( 'Specify a numeric node ID' );
            $script->shutdown( 2 );
        }

        if ( $options['storage-dir'] )
        {
            $storageDir = $options['storage-dir'];
        }
        else
        {
            $storageDir = '';
        }

        $node = \eZContentObjectTreeNode::fetch( $nodeID );
        if ( !$node )
        {
            $cli->error( "No node with ID: $nodeID" );
            $script->shutdown( 3 );
        }

        $cli->output( "Going to export subtree from node $nodeID to directory $storageDir \n" );

        $subTreeCount = $node->subTreeCount();

        $script->setIterationData( '.', '~' );

        $script->resetIteration( $subTreeCount );

        $subTree = $node->subTree();
        $openedFPs = array();

        foreach ( $subTree as $key => $childNode )
        {
            $status = true;

            $object = $childNode->attribute( 'object' );

            $classIdentifier = $object->attribute( 'class_identifier' );

            if ( !isset( $openedFPs[$classIdentifier] ) )
            {
                $tempFP = @fopen( $storageDir . '/' . $classIdentifier . '.csv', "w" );
                if ( $tempFP )
                {
                    $openedFPs[$classIdentifier] = $tempFP;
                }
                else
                {
                    $cli->error( "Can not open output file for $classIdentifier class" );
                    $script->shutdown( 4 );
                }
            }
            else
            {
                if ( !$openedFPs[$classIdentifier] )
                {
                    $cli->error( "Can not open output file for $classIdentifier class" );
                    $script->shutdown( 4 );
                }
            }

            $fp = $openedFPs[$classIdentifier];

            $objectData = array();
            foreach ( $object->attribute( 'contentobject_attributes' ) as $attribute )
            {
                $attributeStringContent = $attribute->toString();

                $storedFile = self::storedFile( $attribute->attribute( 'data_type_string' ), $attributeStringContent );
                if ( $storedFile !== null )
                {
                    // here it would be nice to add a check if such file allready exists
                    if ( $storedFile['path'] !== '' && !self::copyStoredFile( $storedFile['path'], $storageDir . '/' . $storedFile['name'] ) )
                    {
                        $status = false;
                    }
                    $attributeStringContent = $storedFile['value'];
                }

                $objectData[] = $attributeStringContent;
            }

            if ( !$fp )
            {
                $cli->error( "Can not open output file" );
                $script->shutdown( 5 );
            }

            if ( !fputcsv( $fp, $objectData, ';', '"', '\\' ) )
            {
                $cli->error( "Can not write to file" );
                $script->shutdown( 6 );
            }

            $script->iterate( $cli, $status );
        }

        foreach ( $openedFPs as $fp )
        {
            fclose( $fp );
        }

        // Audit (doc/eng-us/bc/6.0/audit.md, data.export.csv): what left the system, never the values
        if ( class_exists( 'expAuditHook' ) )
            \expAuditHook::emit( 'data.export.csv', array( 'object' => \expAuditHook::node( $node ), 'verb' => 'export',
                'after' => array( 'node' => (int)$nodeID, 'rows' => count( $subTree ), 'classes' => array_keys( $openedFPs ),
                                  'directory' => (string)$storageDir ) ) );

        $script->shutdown();
    }
}

}
