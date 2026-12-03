<?php
/**
 * The id of a new row on MongoDB comes from the table's sequence counter, which only grows. The highest id plus one
 * gave the id of a removed row to the next new row (the rows that still pointed to the removed one then belonged to
 * the new one). No database: the handler is a stand-in.
 *
 *  MI-01 - The sequence counter of table.column gives the id
 *  MI-02 - A handler without a counter, or a counter that fails, falls back to the highest id plus one
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class eZPersistentObjectMongoNextIDTest extends PHPUnit\Framework\TestCase
{
    /** MI-01 */
    public function testTheSequenceCounterGivesTheID()
    {
        $db = new class {
            public $asked = array();
            function nextAtomicID( $counter, $table, $column ) { $this->asked[] = array( $counter, $table, $column ); return 42; }
            function nextSeqID( $table, $column ) { return 7; }
        };
        $this->assertSame( 42, eZPersistentObject::mongoNextID( $db, 'cjwnl_user', 'id' ) );
        $this->assertSame( array( array( 'cjwnl_user.id', 'cjwnl_user', 'id' ) ), $db->asked );
    }

    /** MI-02 */
    public function testFallbackToTheHighestIDPlusOne()
    {
        $withoutCounter = new class {
            function nextSeqID( $table, $column ) { return 7; }
        };
        $this->assertSame( 7, eZPersistentObject::mongoNextID( $withoutCounter, 'cjwnl_user', 'id' ) );
        $failing = new class {
            function nextAtomicID( $counter, $table, $column ) { return false; }
            function nextSeqID( $table, $column ) { return 8; }
        };
        $this->assertSame( 8, eZPersistentObject::mongoNextID( $failing, 'cjwnl_user', 'id' ) );
    }
}
