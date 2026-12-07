<?php
/**
 * File containing the expUserRemovalCleanup class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The rows that belong to one account and mean nothing once it is gone, in the tables whose own classes have no
 * removal by user: the last visit, role and discount rule assignments, the collaboration inbox (profile, folders,
 * item links and read states), the user notifications, the OAuth tokens, codes and authorized clients of the REST
 * API, and the service tokens of expservices.
 *
 * eZUser::removeUser() removes them with the account (removeForUser()). Rows that removals before this class left
 * behind are found and removed by purgeLeftovers() (./console exp:user:purge-leftovers): a row is left over when the
 * id in its column names no content object any more. The content object, not the account, is the measure, because
 * role and discount rule assignments also name user groups, which have no account.
 *
 * The other columns that hold a user id are history and stay: who created a version, an object, a class, an order or
 * a workflow, who ran a migration, the audit events. Tables the database lacks (an older schema, expservices not
 * installed) are skipped.
 *
 * Guide: doc/eng-us/guides/user-management-from-the-console.md ("What goes with an account")
 */
class expUserRemovalCleanup
{
    /** How many ids go into one IN ( ... ) */
    const CHUNK = 500;

    /**
     * The tables and the column with the account's id (the content object id of the user).
     *
     * @return array table => column
     */
    public static function tables()
    {
        return array(
            'ezuservisit' => 'user_id',
            'ezuser_role' => 'contentobject_id',
            'ezuser_discountrule' => 'contentobject_id',
            'ezcollab_profile' => 'user_id',
            'ezcollab_group' => 'user_id',
            'ezcollab_item_group_link' => 'user_id',
            'ezcollab_item_status' => 'user_id',
            'expusernotif' => 'owner_id',
            'ezprest_token' => 'user_id',
            'ezprest_authcode' => 'user_id',
            'ezprest_authorized_clients' => 'user_id',
            'expservices_token' => 'user_id',
        );
    }

    /**
     * The tables of tables() the database has.
     *
     * @param eZDBInterface $db
     * @return array table => column
     */
    public static function presentTables( eZDBInterface $db )
    {
        $list = $db->relationList( eZDBInterface::RELATION_TABLE );
        $present = array();
        if ( is_array( $list ) )
        {
            $list = array_map( 'strtolower', array_map( 'strval', $list ) );
            foreach ( self::tables() as $table => $column )
                if ( in_array( $table, $list, true ) )
                    $present[$table] = $column;
            return $present;
        }
        // a driver that keeps no list of tables: a statement on each table says whether it is there
        foreach ( self::tables() as $table => $column )
        {
            try
            {
                $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
                if ( $db->arrayQuery( "SELECT $column FROM $table WHERE 1 = 0" ) !== false )
                    $present[$table] = $column;
            }
            catch ( Exception $e )
            {
            }
            finally
            {
                $db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
            }
        }
        return $present;
    }

    /**
     * Removes the rows of one account. eZUser::removeUser() calls it, inside the transaction of the removal.
     *
     * @param int $userID the content object id of the user
     * @param eZDBInterface|null $db
     * @return array table => whether its statement ran
     */
    public static function removeForUser( $userID, $db = null )
    {
        $userID = (int)$userID;
        if ( $userID <= 0 )
            return array();
        $db = $db instanceof eZDBInterface ? $db : eZDB::instance();
        $done = array();
        foreach ( self::presentTables( $db ) as $table => $column )
            $done[$table] = $db->query( "DELETE FROM $table WHERE $column = $userID" ) !== false;
        return $done;
    }

    /**
     * The rows left over from earlier removals: per table, the ids in its column that name no content object.
     *
     * @param eZDBInterface|null $db
     * @return array table => array( 'column' => column, 'ids' => int[] )
     */
    public static function leftovers( $db = null )
    {
        $db = $db instanceof eZDBInterface ? $db : eZDB::instance();
        $found = array();
        foreach ( self::presentTables( $db ) as $table => $column )
        {
            $ids = array();
            foreach ( (array)$db->arrayQuery( "SELECT DISTINCT $column AS id FROM $table WHERE $column > 0" ) as $row )
                $ids[] = (int)( is_array( $row ) ? reset( $row ) : $row );
            $ids = array_values( array_unique( array_filter( $ids ) ) );
            if ( !$ids )
                continue;
            $existing = array();
            foreach ( array_chunk( $ids, self::CHUNK ) as $chunk )
                foreach ( (array)$db->arrayQuery( 'SELECT id FROM ezcontentobject WHERE id IN ( ' . implode( ', ', $chunk ) . ' )' ) as $row )
                    $existing[(int)( is_array( $row ) ? reset( $row ) : $row )] = true;
            $gone = array();
            foreach ( $ids as $id )
                if ( !isset( $existing[$id] ) )
                    $gone[] = $id;
            if ( $gone )
            {
                sort( $gone );
                $found[$table] = array( 'column' => $column, 'ids' => $gone );
            }
        }
        return $found;
    }

    /**
     * Finds the rows left over from earlier removals and, with $apply, removes them.
     *
     * @param bool $apply
     * @param eZDBInterface|null $db
     * @return array 'changes' (one line per table), 'tables' (table => removed accounts), 'accounts' (the ids, all
     *               tables together), 'applied', 'errors', 'warnings'
     */
    public static function purgeLeftovers( $apply, $db = null )
    {
        $db = $db instanceof eZDBInterface ? $db : eZDB::instance();
        $r = array( 'changes' => array(), 'tables' => array(), 'accounts' => array(), 'applied' => false, 'errors' => array(), 'warnings' => array() );
        $leftovers = self::leftovers( $db );
        $accounts = array();
        foreach ( $leftovers as $table => $l )
        {
            $r['tables'][$table] = count( $l['ids'] );
            $r['changes'][] = sprintf( 'remove the rows of %d removed account(s) from %s (%s)', count( $l['ids'] ), $table, $l['column'] );
            foreach ( $l['ids'] as $id )
                $accounts[$id] = true;
        }
        $r['accounts'] = array_keys( $accounts );
        sort( $r['accounts'] );
        if ( !$apply || !$leftovers )
            return $r;
        $db->begin();
        foreach ( $leftovers as $table => $l )
        {
            foreach ( array_chunk( $l['ids'], self::CHUNK ) as $chunk )
            {
                if ( $db->query( "DELETE FROM $table WHERE {$l['column']} IN ( " . implode( ', ', $chunk ) . ' )' ) === false )
                {
                    $db->rollback();
                    $r['errors'][] = "removing the rows of $table failed: " . $db->errorMessage();
                    return $r;
                }
            }
        }
        $db->commit();
        $r['applied'] = true;
        return $r;
    }
}
