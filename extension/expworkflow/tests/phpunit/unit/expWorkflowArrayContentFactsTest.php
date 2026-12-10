<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The array fake of expWorkflowContentFacts. D:add-workflow-condition-transitions/3
 */
class expWorkflowArrayContentFactsTest extends \PHPUnit\Framework\TestCase
{
    public function testUnsetVersionGivesEmptyFacts(): void
    {
        self::assertSame( array( 'attributes' => array(), 'related' => array() ), ( new expWorkflowArrayContentFacts() )->versionFacts( 5, 1 ) );
    }

    public function testSetFactsAreReturnedPerObjectAndVersion(): void
    {
        $fake = new expWorkflowArrayContentFacts();
        $facts = array( 'attributes' => array( 'body' => array( 'datatype' => 'eztext', 'filled' => true, 'alt_text' => false, 'relations' => 0 ) ), 'related' => array( 'image' ) );
        $fake->setVersionFacts( 5, 2, $facts );
        self::assertSame( $facts, $fake->versionFacts( '5', '2' ) );
        self::assertSame( array(), $fake->versionFacts( 5, 1 )['attributes'] );
        self::assertSame( array(), $fake->versionFacts( 6, 2 )['related'] );
    }
}
