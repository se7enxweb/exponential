<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowHideActionTest extends TestCase
{
    public static function actions(): array
    {
        return array( 'hide' => array( new expWorkflowHideAction() ), 'unhide' => array( new expWorkflowUnhideAction() ) );
    }

    /** @dataProvider actions */
    #[\PHPUnit\Framework\Attributes\DataProvider('actions')]
    public function testValidateAndFlags( expWorkflowAction $action ): void
    {
        self::assertNull( $action->validate( array(), array() ) );
        self::assertSame( 'params_unknown', $action->validate( array( 'x' => 1 ), array() ) );
        self::assertFalse( $action->isJob() );
    }
}
