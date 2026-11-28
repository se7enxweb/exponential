<?php
/**
 * File containing the expSybaseDialect class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The Transact-SQL of Sybase Adaptive Server Enterprise 15.0 and 15.5, the releases before SAP (2005 to 2010), as
 * the SAP ASE driver writes it with [ASESettings] Profile=sybase (or Profile=auto and a server older than 15.7). It
 * is expASEDialect with what those releases lack replaced:
 *
 *  - Upsert: no MERGE before 15.7, so one batch: IF EXISTS (SELECT 1 ... WHERE <keys>) UPDATE ... ELSE INSERT ....
 *    Two writers may both find no row and both insert; the primary key makes the second fail (no lost write).
 *  - New ids: an identity column is NUMERIC(10,0) IDENTITY (int identity columns came with 15.7); the schema
 *    handler writes that type, the driver reads @@identity as before.
 *  - Time stamps: DATETIME (BIGDATETIME came with 15.5, and 15.0 has none); 1/300 of a second.
 *  - MD5: hash() needs 15.0.2; on 15.0 and 15.0.1 md5() raises expDBUnsupportedException (md5ForVersion()).
 *  - Paging: SELECT TOP as with ASE 16.0 before SP02 (the offset dropped by the driver).
 *
 * ASE 12.5 and older are not covered: no BIGINT, no UNITEXT, no TOP before 12.5.3. Written from Sybase's ASE 15.0
 * and 15.5 reference manuals; not tested against a server (no ASE 15 container image is published by SAP).
 *
 * @since 6.0.15
 * @package lib
 */
class expSybaseDialect extends expASEDialect
{
    /** The lowest release of the profile: ASE 15.0 */
    const MIN_SYBASE_VERSION = 15.0;

    /** The name of the profile */
    const PROFILE = 'sybase';

    /** The type of an identity column before 15.7 */
    const IDENTITY_TYPE = 'NUMERIC(10,0) IDENTITY';

    /**
     * An insert-or-update of one row as one batch: IF EXISTS ... UPDATE ... ELSE INSERT ....
     *
     * @param string $table
     * @param array $row column => value
     * @param string[] $keyColumns
     * @param string[]|null $updateColumns null: every column but the keys; array(): insert only
     * @return string
     */
    public static function upsert( $table, array $row, array $keyColumns, $updateColumns = null )
    {
        if ( !$row || !$keyColumns )
            throw new InvalidArgumentException( 'An upsert needs at least one column and one key column' );
        foreach ( $keyColumns as $key )
            if ( !array_key_exists( $key, $row ) )
                throw new InvalidArgumentException( "The key column '$key' has no value" );
        if ( $updateColumns === null )
            $updateColumns = array_values( array_diff( array_keys( $row ), $keyColumns ) );
        $q = array( 'expASEDialect', 'quoteIdentifier' );
        $t = self::quoteName( $table );
        $where = array();
        foreach ( $keyColumns as $key )
            $where[] = $q( $key ) . ' = ' . self::literal( $row[$key] );
        $where = implode( ' AND ', $where );
        $columns = array();
        $values = array();
        foreach ( $row as $column => $value )
        {
            $columns[] = $q( $column );
            $values[] = self::literal( $value );
        }
        $insert = "INSERT INTO $t (" . implode( ', ', $columns ) . ') VALUES (' . implode( ', ', $values ) . ')';
        if ( !$updateColumns )
            return "IF NOT EXISTS (SELECT 1 FROM $t WHERE $where) $insert";
        $set = array();
        foreach ( $updateColumns as $column )
            $set[] = $q( $column ) . ' = ' . self::literal( $row[$column] );
        return "IF EXISTS (SELECT 1 FROM $t WHERE $where) UPDATE $t SET " . implode( ', ', $set ) . " WHERE $where ELSE $insert";
    }

    /**
     * MD5 on a release that has hash() (15.0.2 and later).
     *
     * @param string $expression
     * @param array $version array( major, minor, patch ) of the server
     * @return string
     * @throws expDBUnsupportedException on 15.0 and 15.0.1
     */
    public static function md5ForVersion( $expression, array $version )
    {
        $major = isset( $version[0] ) ? (int)$version[0] : 0;
        $minor = isset( $version[1] ) ? (int)$version[1] : 0;
        $patch = isset( $version[2] ) ? (int)$version[2] : 0;
        if ( $major === 15 && $minor === 0 && $patch < 2 )
            throw new expDBUnsupportedException( self::PROFILE, 'MD5 (hash() needs ASE 15.0.2)', 'hash the value in PHP' );
        return parent::md5( $expression );
    }

    /**
     * What the server is: 15.0 to 15.5 are supported in this profile (15.7 and 16.0 too, as with the ASE profile).
     *
     * @param string $productVersion
     * @param mixed $engineEdition
     * @return array
     */
    public static function describeVersion( $productVersion, $engineEdition = null )
    {
        $info = parent::describeVersion( $productVersion, $engineEdition );
        $patch = preg_match( '#/(\d+)\.(\d+)\.(\d+)#', (string)$productVersion, $m ) ? (int)$m[3] : 0;
        $info['patch'] = $patch;
        $version = (float)( $info['major'] . '.' . $info['minor'] );
        $info['supported'] = $version >= self::MIN_SYBASE_VERSION;
        $info['note'] = $info['supported'] ? '' : 'Sybase ASE 15.0 or later is needed (BIGINT, UNITEXT, TOP)';
        if ( $version < parent::MIN_VERSION )
            $info['name'] = 'Sybase ASE ' . $info['string'];
        return $info;
    }

    /**
     * Whether a server's version needs this profile (older than 15.7) under Profile=auto.
     *
     * @param array $info describeVersion()
     * @return bool
     */
    public static function needsProfile( array $info )
    {
        return $info['major'] > 0 && (float)( $info['major'] . '.' . $info['minor'] ) < parent::MIN_VERSION;
    }
}
