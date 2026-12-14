<?php
/**
 * The code of bin/php/cleanupversions.php, moved into a class (#207 stage 1). The file bin/php/cleanupversions.php is one call to it.
 * @description Remove archived content versions beyond the VersionManagement limits (dry run unless --apply; -n: do not wait; --class, --subtree: only those)
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of bin/php/cleanupversions.php:
 *
 *
 * File containing the script to cleanup versions according content.ini/[VersionManagement]/DefaultVersionHistoryLimit
 * and VersionHistoryClass settings
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package
 *
 */

namespace Exponential\Command\Kernel
{

class Cleanupversions extends \Exponential\Runnable\Command
{
    public function run()
    {
        $cli = $this->cli();

        $script = $this->script(
            array(
                'description' => "Remove archived content object versions according to "
                    . "[VersionManagement]/DefaultVersionHistoryLimit and "
                    . "[VersionManagement]/VersionHistoryClass settings\n"
                    . "Without --apply nothing is removed: the script lists per object how many archived versions it would\n"
                    . "remove. --dry-run means the same as no flag; --apply together with --dry-run is a usage error (exit 2).\n"
                    . "--class and --subtree limit the cleanup to objects of those content classes and to objects whose main\n"
                    . "location is in those subtrees (the subtree's own node included); both together: objects that match both.\n"
                    . "An unknown class identifier or node id is a usage error (exit 2).\n\n"
                    . "Example: ./bin/php/cleanupversions.php\n"
                    . "         ./bin/php/cleanupversions.php --apply -n\n"
                    . "         ./bin/php/cleanupversions.php --class=article,blog_post --subtree=2\n"
                    . "         ./console exp:cleanupversions --subtree=43,58 --apply -n",
                'use-session' => false,
                'use-modules' => true,
                'use-extensions' => true
            )
        );
        $options = $this->startup( "[apply][dry-run][n][class:][subtree:]", "",
                                   array( 'apply' => 'Remove the versions (the default is a dry run that lists them and removes nothing)',
                                          'dry-run' => 'The default: list how many archived versions of each object would be removed',
                                          'n' => 'With --apply: do not wait 10 seconds',
                                          'class' => 'Only objects of these content classes: identifiers separated by commas (--class=article,blog_post)',
                                          'subtree' => 'Only objects whose main location is in these subtrees, the node itself included: node ids separated by commas (--subtree=2,43)' ) );

        $apply = self::applyRequested( $options );
        if ( $apply === null )
        {
            $cli->error( 'FAIL: --apply and --dry-run exclude each other; without --apply the script changes nothing' );
            $script->shutdown( 2 );
        }
        $dryRun = !$apply;

        $scope = self::scopeOptions( $options );
        $roots = $scope['errors'] ? array() : self::subtreeRoots( $scope, $scope['errors'] );
        if ( $scope['errors'] )
        {
            foreach ( $scope['errors'] as $error )
                $cli->error( 'FAIL: ' . $error );
            $script->shutdown( 2 );
        }

        if ( !$dryRun && empty( $options['n'] ) )
        {
            $cli->warning( "This cleanup script is going to remove archived versions according to the settings" );
            $cli->warning( "content.ini/[VersionManagement]/DefaultVersionHistoryLimit and content.ini/[VersionManagement]/VersionHistoryClass" );
            $cli->warning();
            $cli->warning( "You have 10 seconds to break the script (press Ctrl-C)" );
            sleep( 10 );
            $cli->output();
        }

        $subTreeParams = array(
            'Limitation' => array(),
            'MainNodeOnly' => true,
            'LoadDataMap' => false,
            'IgnoreVisibility' => true,
        );
        if ( $scope['classes'] )
        {
            $subTreeParams['ClassFilterType'] = 'include';
            $subTreeParams['ClassFilterArray'] = $scope['classes'];
        }
        $total = 0;
        foreach ( $roots as $rootNode )
        {
            if ( $rootNode !== null && self::rootCounts( $rootNode, $scope['classes'] ) )
                $total++;
            $total += \eZContentObjectTreeNode::subTreeCountByNodeID( $subTreeParams, $rootNode === null ? 1 : (int)$rootNode->attribute( 'node_id' ) );
        }
        if ( $scope['classes'] || $scope['subtrees'] )
            $cli->output( 'Only ' . self::scopeText( $scope ) );
        $cli->output( "{$total} objects to check..." . ( $dryRun ? '' : " (In the progess bar, 'R' means that at least a version was removed)" ) );

        if ( !$dryRun )
        {
            $script->setIterationData( 'R', '.' );
            $script->resetIteration( $total );
        }
        $counts = array( 'planned' => 0, 'removed' => 0 );

        foreach ( $roots as $rootNode )
        {
            // the subtree's own node: subTreeByNodeID() lists only what is below it
            if ( $rootNode !== null && self::rootCounts( $rootNode, $scope['classes'] ) )
                $this->cleanObject( $rootNode->attribute( 'object' ), $dryRun, $counts );

            $subTreeParams['Offset'] = 0;
            $subTreeParams['Limit'] = 100;
            while ( true )
            {
                $nodes = \eZContentObjectTreeNode::subTreeByNodeID( $subTreeParams, $rootNode === null ? 1 : (int)$rootNode->attribute( 'node_id' ) );
                if ( empty( $nodes ) )
                {
                    break;
                }
                foreach( $nodes as $node )
                {
                    $this->cleanObject( $node->attribute( 'object' ), $dryRun, $counts );
                }
                $subTreeParams['Offset'] += $subTreeParams['Limit'];
                \eZContentObject::clearCache();
            }
        }

        $cli->output();
        if ( $dryRun )
            $cli->output( "PASS: {$counts['planned']} archived version(s) would be removed (dry run, nothing changed; --apply writes)" );
        else
            $cli->output( "PASS: {$counts['removed']} archived version(s) removed" );
        $script->shutdown();
    }

    /**
     * Removes (or, in the dry run, counts) the archived versions of one object beyond its class's limit.
     *
     * @param \eZContentObject|null $object
     * @param bool $dryRun
     * @param array $counts planned, removed
     */
    protected function cleanObject( $object, $dryRun, array &$counts )
    {
        if ( !$object instanceof \eZContentObject )
            return;
        $cli = $this->cli();
        $script = $this->script();
        $versionCount = $object->getVersionCount();
        $versionLimit = \eZContentClass::versionHistoryLimit( $object->attribute( 'content_class' ) );
        if ( $versionCount <= $versionLimit )
        {
            if ( !$dryRun )
                $script->iterate( $cli, false, "Nothing to do on object #{$object->attribute( 'id' )}" );
            return;
        }

        $versionsToRemove = $versionCount - $versionLimit;
        if ( $dryRun )
        {
            $archived = count( $object->versions( false, array( 'conditions' => array( 'status' => \eZContentObjectVersion::STATUS_ARCHIVED ) ) ) );
            $would = min( $versionsToRemove, $archived );
            if ( $would > 0 )
            {
                $cli->output( sprintf( 'would remove %d archived version(s) of object #%d %s (%d versions, limit %d)',
                                       $would, $object->attribute( 'id' ), $object->attribute( 'name' ), $versionCount, $versionLimit ) );
                $counts['planned'] += $would;
            }
            return;
        }
        $db = \eZDB::instance();
        $removedVersions = 0;
        $batchVersionsToRemove = 20;
        while ( $removedVersions < $versionsToRemove )
        {
            // the oldest archived versions first; the removed ones are gone, so always from the start
            $versions = $object->versions( true, array(
                'conditions' => array( 'status' => \eZContentObjectVersion::STATUS_ARCHIVED ),
                'sort' => array( 'modified' => 'asc' ),
                'limit' => array( 'limit' => min( $batchVersionsToRemove, $versionsToRemove - $removedVersions ), 'offset' => 0 ),
            ) );
            if ( !$versions )
                break;

            $db->begin();
            try
            {
                foreach( $versions as $version )
                {
                    if ( !$dryRun )
                        $version->removeThis();
                    $removedVersions++;
                }
            }
            catch ( \Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            $db->commit();
        }
        $counts['removed'] += $removedVersions;

        if ( $removedVersions > 0 )
        {
            $script->iterate( $cli, true, "Removed {$removedVersions} archived versions of object #{$object->attribute( 'id' )}" );
        }
        else
        {
            $script->iterate( $cli, false, "No archived version of object #{$object->attribute( 'id' )} found" );
        }
    }

    /**
     * The scope of --class and --subtree, without the database: classes (identifiers), subtrees (node ids) and errors
     * (the values that are not identifiers or node ids). Values are separated by commas; empty ones and repeats
     * are dropped. An option given with no value at all is an error, not "everything".
     *
     * @param array $options the parsed options
     * @return array classes, subtrees, errors
     */
    public static function scopeOptions( array $options )
    {
        $scope = array( 'classes' => array(), 'subtrees' => array(), 'errors' => array() );
        foreach ( array( 'class' => 'classes', 'subtree' => 'subtrees' ) as $option => $key )
        {
            if ( !isset( $options[$option] ) || $options[$option] === false || $options[$option] === null )
                continue;
            $values = array();
            foreach ( (array)$options[$option] as $value )
            {
                foreach ( explode( ',', (string)$value ) as $item )
                {
                    $item = trim( $item );
                    if ( $item !== '' )
                        $values[] = $item;
                }
            }
            if ( !$values )
            {
                $scope['errors'][] = "--$option needs a value";
                continue;
            }
            foreach ( array_values( array_unique( $values ) ) as $item )
            {
                if ( $key === 'classes' && !preg_match( '/^[A-Za-z0-9_\-]{1,100}$/', $item ) )
                    $scope['errors'][] = "--class: \"$item\" is not a content class identifier";
                elseif ( $key === 'subtrees' && ( !ctype_digit( $item ) || (int)$item < 1 ) )
                    $scope['errors'][] = "--subtree: \"$item\" is not a node id";
                else
                    $scope[$key][] = $key === 'subtrees' ? (int)$item : $item;
            }
        }
        $scope['subtrees'] = array_values( array_unique( $scope['subtrees'] ) );
        return $scope;
    }

    /**
     * The node ids of $paths (node id => path_string) that are not inside another one of them: a subtree inside
     * another subtree is checked once, with the outer one.
     *
     * @param array $paths node id => path string ("/1/2/43/")
     * @return int[]
     */
    public static function outermostSubtrees( array $paths )
    {
        $kept = array();
        foreach ( $paths as $nodeId => $path )
        {
            $inside = false;
            foreach ( $paths as $otherId => $otherPath )
            {
                if ( $otherId !== $nodeId && $otherPath !== $path && strpos( (string)$path, (string)$otherPath ) === 0 )
                {
                    $inside = true;
                    break;
                }
            }
            if ( !$inside )
                $kept[] = (int)$nodeId;
        }
        return $kept;
    }

    /**
     * The roots to walk: the nodes of --subtree (the outermost ones), or array( null ) for the whole tree. Checks
     * that the classes and nodes exist; what does not is added to $errors.
     *
     * @return array \eZContentObjectTreeNode|null
     */
    protected static function subtreeRoots( array $scope, array &$errors )
    {
        foreach ( $scope['classes'] as $identifier )
        {
            if ( !\eZContentClass::fetchByIdentifier( $identifier, false ) )
                $errors[] = "--class: there is no content class \"$identifier\"";
        }
        if ( !$scope['subtrees'] )
            return array( null );
        $nodes = array();
        $paths = array();
        foreach ( $scope['subtrees'] as $nodeId )
        {
            $node = \eZContentObjectTreeNode::fetch( $nodeId );
            if ( !$node instanceof \eZContentObjectTreeNode )
            {
                $errors[] = "--subtree: there is no node $nodeId";
                continue;
            }
            $nodes[$nodeId] = $node;
            $paths[$nodeId] = (string)$node->attribute( 'path_string' );
        }
        $roots = array();
        foreach ( self::outermostSubtrees( $paths ) as $nodeId )
            $roots[] = $nodes[$nodeId];
        return $roots;
    }

    /**
     * Whether the root of a subtree is checked itself: it is its object's main location (as MainNodeOnly does for
     * the nodes below it) and its class is one of --class (or there is no --class). Node 1 has no object.
     */
    protected static function rootCounts( \eZContentObjectTreeNode $node, array $classes )
    {
        if ( (int)$node->attribute( 'node_id' ) === 1 || (int)$node->attribute( 'node_id' ) !== (int)$node->attribute( 'main_node_id' ) )
            return false;
        return !$classes || in_array( (string)$node->attribute( 'class_identifier' ), $classes, true );
    }

    /**
     * "objects of the classes a, b in the subtrees 2, 43", for the output.
     */
    public static function scopeText( array $scope )
    {
        $parts = array();
        if ( $scope['classes'] )
            $parts[] = 'of the classes ' . implode( ', ', $scope['classes'] );
        if ( $scope['subtrees'] )
            $parts[] = 'in the subtrees ' . implode( ', ', $scope['subtrees'] );
        return 'objects ' . implode( ' ', $parts );
    }
}

}
