<?php
/**
 * File containing the expInterBaseDialect class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The SQL of Embarcadero InterBase (2017 and 2020) as the Firebird driver writes it with [FirebirdSettings]
 * Profile=interbase: Firebird's dialect (expFirebirdDialect) with what InterBase lacks taken out. InterBase and
 * Firebird share their origin (InterBase 6.0, 2000) and the wire protocol of that time, so the driver, its transport
 * and most of the rewrites are Firebird's. Where InterBase differs:
 *
 *  - Paging: no OFFSET ... FETCH; InterBase's ROWS m TO n (1-based, both ends included) at the end of a SELECT.
 *  - Locking: FOR UPDATE without WITH LOCK (InterBase locks the rows of a FOR UPDATE cursor as it fetches them).
 *  - New ids: no context variables, so a generator's current value (GEN_ID(S_table, 0)) is the last id; this is the
 *    last id of any connection, not of this one (fine for imports and data tables, not for a site).
 *  - Functions InterBase does not have: CRYPT_HASH() (MD5), BIN_AND()/BIN_OR() (the bit masks), LIST() (group
 *    concat), DATEDIFF()/DATEADD() (unix time), MERGE and UPDATE OR INSERT (upsert): each raises
 *    expDBUnsupportedException instead of sending a statement the server refuses.
 *  - Version: an InterBase server is supported in this profile (InterBase 2017, V13, and later).
 *
 * This is the level of data table connections and imports, not of a site database: the kernel's language and
 * permission masks need bit operators, and its new ids need ids per connection. Written from Embarcadero's InterBase
 * 2020 Language Reference; not tested against a server (see doc/eng-us/features/6.0/firebird-database-driver.md).
 *
 * @since 6.0.15
 * @package lib
 */
class expInterBaseDialect extends expFirebirdDialect
{
    /** The lowest InterBase release of the profile: InterBase 2017 (V13) */
    const MIN_INTERBASE_MAJOR_VERSION = 13;

    /** The names of the profile */
    const PROFILE = 'interbase';

    /**
     * A statement of the kernel in InterBase's words: Firebird's rewrite, then the paging as ROWS and FOR UPDATE
     * without WITH LOCK.
     *
     * @param string $sql
     * @return string
     */
    public static function rewrite( $sql )
    {
        $sql = parent::rewrite( $sql );
        $kind = self::statementKind( $sql );
        if ( $kind === 'SELECT' || $kind === 'WITH' )
        {
            $sql = self::offsetFetchToRows( $sql );
            $sql = self::plainForUpdate( $sql );
        }
        return $sql;
    }

    /**
     * A trailing OFFSET m ROWS [FETCH NEXT n ROWS ONLY] (outside parentheses) as ROWS m+1 TO m+n; without FETCH, as
     * ROWS m+1 TO a large number. A statement without that paging is returned as it is.
     *
     * @param string $sql
     * @return string
     */
    public static function offsetFetchToRows( $sql )
    {
        if ( !preg_match( '/\bOFFSET\s+(\d+)\s+ROWS?(?:\s+FETCH\s+(?:NEXT|FIRST)\s+(\d+)\s+ROWS?\s+ONLY)?((?:\s+FOR\s+UPDATE(?:\s+WITH\s+LOCK)?)?)\s*$/i', $sql, $m, PREG_OFFSET_CAPTURE ) )
            return $sql;
        // only the outermost paging: the match must stand outside every parenthesis and literal
        $head = substr( $sql, 0, $m[0][1] );
        $tokens = expSQLServerLexer::tokenize( $head );
        $depth = 0;
        foreach ( $tokens as $t )
        {
            if ( $t['text'] === '(' )
                $depth++;
            else if ( $t['text'] === ')' )
                $depth--;
        }
        if ( $depth !== 0 || substr_count( $head, "'" ) % 2 !== 0 )
            return $sql;
        $offset = (int)$m[1][0];
        $limit = isset( $m[2] ) && $m[2][0] !== '' ? (int)$m[2][0] : null;
        $rows = self::rowsClause( $limit, $offset );
        return rtrim( $head ) . "\n" . $rows . $m[3][0];
    }

    /**
     * InterBase's ROWS clause of $limit rows from $offset on (0-based offset).
     *
     * @param int|null $limit null: all rows from the offset on
     * @param int $offset
     * @return string
     */
    public static function rowsClause( $limit, $offset = 0 )
    {
        $offset = max( 0, (int)$offset );
        if ( $limit === null )
            return 'ROWS ' . ( $offset + 1 ) . ' TO ' . PHP_INT_MAX;
        if ( $offset === 0 )
            return 'ROWS ' . (int)$limit;
        return 'ROWS ' . ( $offset + 1 ) . ' TO ' . ( $offset + (int)$limit );
    }

    /**
     * FOR UPDATE WITH LOCK as FOR UPDATE.
     *
     * @param string $sql
     * @return string
     */
    public static function plainForUpdate( $sql )
    {
        return preg_replace( '/\bFOR\s+UPDATE\s+WITH\s+LOCK\s*$/i', 'FOR UPDATE', $sql );
    }

    /**
     * Firebird's paging of a SELECT, then as ROWS.
     *
     * @param string $sql
     * @param int|string|false|null $limit
     * @param int|string $offset
     * @return string|null
     */
    public static function applyLimit( $sql, $limit, $offset = 0 )
    {
        $paged = parent::applyLimit( $sql, $limit, $offset );
        return $paged === null ? null : self::plainForUpdate( self::offsetFetchToRows( $paged ) );
    }

    public static function forUpdate( $sql )
    {
        return rtrim( (string)$sql, " \t\r\n;" ) . ' FOR UPDATE';
    }

    /**
     * InterBase has neither MERGE nor UPDATE OR INSERT.
     *
     * @throws expDBUnsupportedException
     */
    public static function upsert( $table, array $row, array $keyColumns, $updateColumns = null )
    {
        throw new expDBUnsupportedException( self::PROFILE, 'upsert (MERGE)', 'run an UPDATE and, when it changed no row, an INSERT' );
    }

    public static function groupConcat( $expression, $separator = ',', $orderBy = null )
    {
        throw new expDBUnsupportedException( self::PROFILE, 'GROUP_CONCAT (LIST)', 'join the values in PHP' );
    }

    public static function unixTimestamp( $expression = null )
    {
        throw new expDBUnsupportedException( self::PROFILE, 'UNIX_TIMESTAMP (DATEDIFF)', 'compute the time in PHP' );
    }

    public static function fromUnixTimestamp( $expression )
    {
        throw new expDBUnsupportedException( self::PROFILE, 'FROM_UNIXTIME (DATEADD)', 'compute the time in PHP' );
    }

    public static function md5( $expression )
    {
        throw new expDBUnsupportedException( self::PROFILE, 'MD5 (CRYPT_HASH)', 'hash the value in PHP' );
    }

    public static function bitAnd( $a, $b )
    {
        throw new expDBUnsupportedException( self::PROFILE, 'bit AND (BIN_AND)', 'InterBase has no bit operators' );
    }

    public static function bitOr( $a, $b )
    {
        throw new expDBUnsupportedException( self::PROFILE, 'bit OR (BIN_OR)', 'InterBase has no bit operators' );
    }

    /**
     * The statement of the last id of a generator (any connection's: InterBase has no context variables).
     *
     * @param string $generator the generator's name as stored
     * @return string
     */
    public static function lastIdQuery( $generator )
    {
        return 'SELECT GEN_ID(' . self::quoteIdentifierIfNeeded( $generator ) . ', 0) AS id FROM ' . self::ONE_ROW_TABLE;
    }

    /**
     * What the server is: InterBase 2017 (V13) and later are supported in this profile; a Firebird server is
     * described as Firebird and supported as the Firebird profile would.
     *
     * @param string $version
     * @return array
     */
    public static function describeVersion( $version )
    {
        $info = parent::describeVersion( $version );
        if ( stripos( (string)$version, 'interbase' ) !== false || preg_match( '/^[A-Z]{2}-V/', (string)$version ) && stripos( (string)$version, 'firebird' ) === false )
        {
            $info['name'] = 'InterBase ' . $info['string'];
            $info['supported'] = $info['major'] >= self::MIN_INTERBASE_MAJOR_VERSION;
        }
        return $info;
    }
}
