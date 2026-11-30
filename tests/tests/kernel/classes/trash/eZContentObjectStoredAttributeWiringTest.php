<?php
/**
 * Purge and the move to the trash hand every stored attribute row to its datatype through
 * eZContentObject::visitStoredAttributes(), not through limit/offset paging, which repeats or misses rows
 * because the attribute id is not unique across versions.
 *
 * No database: the source of the two methods is read.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZContentObjectStoredAttributeWiringTest extends PHPUnit\Framework\TestCase
{
    public function testPurgeAndTrashVisitEveryRow()
    {
        foreach ( array( array( 'eZContentObject', 'purge' ), array( 'eZContentObjectTrashNode', 'storeToTrash' ) ) as $method )
        {
            $reflection = new ReflectionMethod( $method[0], $method[1] );
            $lines = file( $reflection->getFileName() );
            $source = implode( '', array_slice( $lines, $reflection->getStartLine() - 1,
                                                $reflection->getEndLine() - $reflection->getStartLine() + 1 ) );
            $name = $method[0] . '::' . $method[1] . '()';
            $this->assertStringContainsString( 'visitStoredAttributes(', $source, "$name visits the rows through the helper" );
            $this->assertStringNotContainsString( "'offset'", $source, "$name does not page with an offset" );
        }
    }

    public function testPurgeRemovesAliasesBeforeTheTreeRows()
    {
        $reflection = new ReflectionMethod( 'eZContentObject', 'purge' );
        $lines = file( $reflection->getFileName() );
        $source = implode( '', array_slice( $lines, $reflection->getStartLine() - 1,
                                            $reflection->getEndLine() - $reflection->getStartLine() + 1 ) );
        $alias = strpos( $source, "removeByAction( 'eznode'" );
        $tree = strpos( $source, 'DELETE FROM ezcontentobject_tree' );
        $this->assertNotFalse( $alias, 'purge() removes the eznode aliases' );
        $this->assertNotFalse( $tree );
        $this->assertGreaterThan( 0, $alias );
        $this->assertLessThan( $tree, $alias, 'aliases are removed before the tree rows are deleted' );
    }
}
