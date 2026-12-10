<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestnotifyaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtesthideaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestjobaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestoutwardwithoutinterfaceaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestchanneloutwardaction.php';

class expWorkflowActionRegistryTest extends TestCase
{
    private function registry(): expWorkflowActionRegistry
    {
        return new expWorkflowActionRegistry(
            array( 'notify', 'hide', 'nocls', 'bad', 'missing' ),
            array(
                'notify' => 'expWorkflowTestNotifyAction',
                'hide' => 'expWorkflowTestHideAction',
                'bad' => 'stdClass',
                'missing' => 'expWorkflowNoSuchClass',
            )
        );
    }

    public function testGetReturnsTheConfiguredAction(): void
    {
        self::assertInstanceOf( 'expWorkflowTestNotifyAction', $this->registry()->get( 'notify' ) );
    }

    public function testUnknownNameReturnsNull(): void
    {
        self::assertNull( $this->registry()->get( 'nope' ) );
    }

    public function testActionAddedByAnExtension(): void
    {
        $registry = new expWorkflowActionRegistry(
            array( 'notify', 'extra' ),
            array( 'notify' => 'expWorkflowTestNotifyAction', 'extra' => 'expWorkflowTestJobAction' )
        );
        self::assertSame( array( 'notify', 'extra' ), $registry->names() );
        self::assertTrue( $registry->get( 'extra' )->isJob() );
    }

    public function testListedNameWithoutClass(): void
    {
        $registry = $this->registry();
        self::assertFalse( $registry->hasClass( 'nocls' ) );
        self::assertTrue( $registry->hasClass( 'notify' ) );
        self::assertNull( $registry->get( 'nocls' ) );
    }

    public function testClassNotImplementingTheInterfaceIsRefused(): void
    {
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'expWorkflowAction' );
        $this->registry()->get( 'bad' );
    }

    public function testMissingClassIsRefused(): void
    {
        $this->expectException( RuntimeException::class );
        $this->registry()->get( 'missing' );
    }

    public function testFixtureActions(): void
    {
        $notify = $this->registry()->get( 'notify' );
        self::assertSame( 'action_param_missing', $notify->validate( array(), array() ) );
        self::assertNull( $notify->validate( array( 'to' => 'a@b.c' ), array() ) );
        self::assertFalse( $notify->isJob() );
        self::assertSame( 'Test notify', $notify->label() );
    }

    public function testWebhookIsOutwardAndImplementsTheInterface(): void
    {
        $registry = new expWorkflowActionRegistry( array( 'webhook' ), array( 'webhook' => 'expWorkflowWebhookAction' ) );
        $action = $registry->get( 'webhook' );
        self::assertTrue( $action->isOutward() );
        self::assertInstanceOf( 'expWorkflowOutwardAction', $action );
    }

    public function testChannelFixtureIsOutward(): void
    {
        $registry = new expWorkflowActionRegistry( array( 'ch' ), array( 'ch' => 'expWorkflowTestChannelOutwardAction' ) );
        self::assertTrue( $registry->get( 'ch' )->isOutward() );
    }

    public function testInwardActionsAreNotOutward(): void
    {
        $classes = array(
            'notify' => 'expWorkflowNotifyAction', 'hide' => 'expWorkflowHideAction', 'unhide' => 'expWorkflowUnhideAction',
            'expai.draft' => 'expWorkflowExpAiDraftAction', 'expai.translation.check' => 'expWorkflowTranslationCheckAction',
        );
        $registry = new expWorkflowActionRegistry( array_keys( $classes ), $classes );
        foreach ( $classes as $name => $class )
            self::assertFalse( $registry->get( $name )->isOutward(), $name );
    }

    public function testOutwardClassWithoutTheInterfaceIsRefused(): void
    {
        $registry = new expWorkflowActionRegistry( array( 'x' ), array( 'x' => 'expWorkflowTestOutwardWithoutInterfaceAction' ) );
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'expWorkflowOutwardAction' );
        $registry->get( 'x' );
    }

    public function testBuiltInActionsDescribeTheirParameters(): void
    {
        $expected = array(
            'notify' => array( 'to' ),
            'webhook' => array( 'hook' ),
            'expai.draft' => array( 'prompt_attribute', 'prompt', 'target_attribute', 'alias' ),
            'expai.translation.check' => array( 'languages', 'mode' ),
        );
        $classes = array( 'notify' => 'expWorkflowNotifyAction', 'webhook' => 'expWorkflowWebhookAction',
                          'expai.draft' => 'expWorkflowExpAiDraftAction', 'expai.translation.check' => 'expWorkflowTranslationCheckAction' );
        $registry = new expWorkflowActionRegistry( array_keys( $classes ), $classes );
        foreach ( $expected as $name => $fields )
        {
            $action = $registry->get( $name );
            self::assertInstanceOf( 'expWorkflowActionParameters', $action, $name );
            self::assertSame( $fields, array_column( $action->parameterFields(), 'name' ), $name );
            foreach ( $action->parameterFields() as $row )
                self::assertContains( $row['type'], array( 'checkbox', 'radio', 'text', 'tokens' ), $name );
        }
        self::assertSame( '@xmlAttributes', $registry->get( 'expai.draft' )->parameterFields()[2]['options'] );
        self::assertSame( '@hooks', $registry->get( 'webhook' )->parameterFields()[0]['options'] );
    }

    public function testActionsWithoutADescriptionHaveNoParameterInterface(): void
    {
        self::assertNotInstanceOf( 'expWorkflowActionParameters', $this->registry()->get( 'hide' ) );
    }
}
