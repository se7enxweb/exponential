<?php
/**
 * The code of cronjobs/indexcontent.php, moved into a class (#207 stage 1). The file cronjobs/indexcontent.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of cronjobs/indexcontent.php:
 *
 *
 * @description Index pending content modifications in the search engine
 *
 * File containing the indexcontent.php cronjob
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\Cronjob\Kernel
{

class Indexcontent extends \Exponential\Runnable\CronjobPart
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $cli->output( "Starting processing pending search engine modifications" );

        $contentObjects = array();
        $db = \eZDB::instance();

        $offset = 0;
        $limit = 50;

        $searchEngine = \eZSearch::getEngine();

        if ( !$searchEngine instanceof \ezpSearchEngine )
        {
            $cli->error( "The configured search engine does not implement the ezpSearchEngine interface or can't be found." );
            $script->shutdown( 1 );
        }

        $needRemoveWithUpdate = $searchEngine->needRemoveWithUpdate();

        while( true )
        {
            if ( $db->databaseName() === 'mongo' )
            {
                $entries = $db->aggregate( 'ezpending_actions', [
                    [ '$match'   => [ 'action' => [ '$in' => [ 'index_object', 'index_moved_node' ] ] ] ],
                    [ '$group'   => [ '_id' => [ 'param' => '$param', 'action' => '$action' ], 'min_created' => [ '$min' => '$created' ] ] ],
                    [ '$sort'    => [ 'min_created' => 1 ] ],
                    [ '$skip'    => $offset ],
                    [ '$limit'   => $limit ],
                    [ '$project' => [ '_id' => 0, 'param' => '$_id.param', 'action' => '$_id.action' ] ],
                ] );
            }
            else
            {
                $entries = $db->arrayQuery(
                    "SELECT param, action FROM ezpending_actions WHERE action = 'index_object' OR action = 'index_moved_node' GROUP BY param, action ORDER BY min(created)",
                    array( 'limit' => $limit, 'offset' => $offset )
                );
            }

            if ( is_array( $entries ) && count( $entries ) != 0 )
            {
                foreach ( $entries as $entry )
                {
                    // #16915: a single run (--time-budget) stops between objects; the queue keeps what is left
                    if ( \eZRunCronjobs::budgetExhausted( 5 ) )
                    {
                        \eZCLI::instance()->output( 'Time budget used: the rest of the queue is indexed by the next run.' );
                        \eZRunCronjobs::reportWorkRemains();
                        break 2;
                    }
                    $objectID = (int)$entry['param'];
                    $action = $entry['action'];

                    $cli->output( "\tIndexing object ID #$objectID" );
                    // One short transaction per object, and per chunk of a moved subtree. The whole subtree was
                    // indexed inside the object's transaction, and on SQLite (one writer at a time) every other
                    // write, a page's save among them, waited for all of it.
                    $db->begin();
                    try
                    {
                        $object = \eZContentObject::fetch( $objectID );
                        $removeFromPendingActions = true;
                        if ( $object )
                        {
                            if ( $needRemoveWithUpdate )
                            {
                                $searchEngine->removeObject( $object, false );
                            }

                            $removeFromPendingActions = $searchEngine->addObject( $object, false );
                        }

                        // When moving content (and only, because of performances), reindex the subtree
                        if ( $object && $action == 'index_moved_node' )
                        {
                            $db->commit();
                            $nodeId = $object->attribute( 'main_node_id' );
                            $node = \eZContentObjectTreeNode::fetch( $nodeId );

                            if ( !( $node instanceof \eZContentObjectTreeNode ) )
                            {
                                $cli->error( "An error occured while trying fetching node $nodeId" );
                                $db->begin();
                                if ( $db->databaseName() === 'mongo' )
                                    $db->deleteWhere( 'ezpending_actions', [ 'action' => $action, 'param' => (string)$objectID ] );
                                else
                                    $db->query( "DELETE FROM ezpending_actions WHERE action = '$action' AND param = '$objectID'" );
                                $db->commit();
                                continue;
                            }

                            $subtreeOffset = 0;
                            $subtreeLimit = 50;

                            $params = array( 'Limitation' => array(), 'MainNodeOnly' => true );

                            $subtreeCount = $node->subTreeCount( $params );
                            $failedChildIDs = array();

                            while ( $subtreeOffset < $subtreeCount )
                            {
                                $subTree = $node->subTree(
                                    array_merge(
                                        $params,
                                        array( 'Offset' => $subtreeOffset, 'Limit' => $subtreeLimit, 'SortBy' => array() )
                                    )
                                );

                                if ( !empty( $subTree ) )
                                {
                                    foreach ( $subTree as $innerNode )
                                    {
                                        /** @var $innerNode eZContentObjectTreeNode */
                                        $childObject = $innerNode->attribute( 'object' );
                                        if ( !$childObject )
                                        {
                                            continue;
                                        }

                                        $db->begin();
                                        if ( !$searchEngine->addObject( $childObject, false ) )
                                        {
                                            $failedChildIDs[] = (int)$childObject->attribute( 'id' );
                                            // The moved-node entry is removed below, so the child needs an entry of its own.
                                            // When that entry stays, the next run reindexes the whole subtree anyway.
                                            if ( $removeFromPendingActions )
                                            {
                                                if ( $db->databaseName() === 'mongo' )
                                                    $db->insert( 'ezpending_actions', [ 'action' => 'index_object', 'created' => time(), 'param' => (string)$childObject->attribute( 'id' ) ] );
                                                else
                                                    $db->query( "INSERT INTO ezpending_actions( action, created, param ) VALUES ( 'index_object', " . time() . ", '" . (int)$childObject->attribute( 'id' ) . "' )" );
                                            }
                                        }
                                        $db->commit();

                                        // clear object cache to conserve memory
                                        \eZContentObject::clearCache();
                                    }
                                }

                                $subtreeOffset += $subtreeLimit;

                                if ( $subtreeOffset >= $subtreeCount )
                                {
                                    break;
                                }
                            }

                            if ( !empty( $failedChildIDs ) )
                            {
                                $cli->warning(
                                    "\tFailed indexing " . count( $failedChildIDs ) . " object(s) below the moved object ID #$objectID, "
                                    . ( $removeFromPendingActions ? 'queued on their own' : 'the moved object stays in the queue' )
                                    . ": #" . implode( ', #', array_slice( $failedChildIDs, 0, 20 ) )
                                    . ( count( $failedChildIDs ) > 20 ? ' and ' . ( count( $failedChildIDs ) - 20 ) . ' more' : '' )
                                );
                            }
                            $db->begin();
                        }

                        if ( $removeFromPendingActions )
                        {
                            if ( $db->databaseName() === 'mongo' )
                                $db->deleteWhere( 'ezpending_actions', [ 'action' => $action, 'param' => (string)$objectID ] );
                            else
                                $db->query( "DELETE FROM ezpending_actions WHERE action = '$action' AND param = '$objectID'" );
                            \eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
                        }
                        else
                        {
                            $cli->warning( "\tFailed indexing object ID #$objectID, keeping it in the queue." );
                            // Increase the offset to skip failing objects
                            ++$offset;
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

                $searchEngine->commit();
                // clear object cache to conserve memory
                \eZContentObject::clearCache();
            }
            else
            {
                break; // No valid result from ezpending_actions
            }
        }

        $cli->output( "Done" );
    }
}

}
