<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The `callback` trigger and its four findings. D:add-workflow-inbound-callbacks/1 */
class expWorkflowValidatorCallbackTest extends TestCase
{
    private function definition( array $callback ): array
    {
        return array(
            'identifier' => 'news_article',
            'name' => 'News article',
            'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'waiting', 'name' => 'Waiting', 'kind' => 'waiting' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'waiting', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'answer', 'from' => 'waiting', 'to' => 'published', 'by' => 'callback' ) + $callback,
            ),
        );
    }

    /** @return string[] "<target type>:<target id>:<key>" */
    private function keys( array $data, array $hooks = array( 'crm' ) ): array
    {
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $data ), new expWorkflowArrayEnvironment( array( 'hooks' => $hooks ) ) );
        return array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
    }

    public function testValidCallbackTransitionIsAccepted(): void
    {
        self::assertSame( array(), $this->keys( $this->definition( array( 'hook' => 'crm', 'expires' => 'P3D' ) ) ) );
    }

    public function testDefaultExpiryIsAccepted(): void
    {
        self::assertSame( array(), $this->keys( $this->definition( array( 'hook' => 'crm' ) ) ) );
    }

    public function testMissingHookIsReported(): void
    {
        foreach ( array( array(), array( 'hook' => '' ), array( 'hook' => 5 ), array( 'hook' => array( 'crm' ) ) ) as $callback )
            self::assertSame( array( 'transition:answer:callback_hook_missing' ), $this->keys( $this->definition( $callback ) ) );
    }

    public function testUnknownHookIsReported(): void
    {
        self::assertSame( array( 'transition:answer:callback_unknown_hook' ), $this->keys( $this->definition( array( 'hook' => 'other' ) ) ) );
        self::assertSame( array( 'transition:answer:callback_unknown_hook' ), $this->keys( $this->definition( array( 'hook' => 'crm' ) ), array() ) );
    }

    public function testInvalidExpiryIsReported(): void
    {
        foreach ( array( 'soon', '', 7, 'P0D', 'PT0S', 'P91D', 'P1Y', 'P13W', 'PT2161H' ) as $expires )
            self::assertSame( array( 'transition:answer:callback_invalid_expiry' ), $this->keys( $this->definition( array( 'hook' => 'crm', 'expires' => $expires ) ) ), var_export( $expires, true ) );
    }

    public function testNinetyDaysPassAndNinetyOneFail(): void
    {
        self::assertSame( array(), $this->keys( $this->definition( array( 'hook' => 'crm', 'expires' => 'P90D' ) ) ) );
        self::assertSame( array(), $this->keys( $this->definition( array( 'hook' => 'crm', 'expires' => 'PT2160H' ) ) ) );
        self::assertSame( array( 'transition:answer:callback_invalid_expiry' ), $this->keys( $this->definition( array( 'hook' => 'crm', 'expires' => 'P91D' ) ) ) );
    }

    public function testPersonOptionsAreReported(): void
    {
        self::assertSame( array( 'transition:answer:callback_person_options' ), $this->keys( $this->definition( array( 'hook' => 'crm', 'roles' => array( 1 ) ) ) ) );
        self::assertSame( array( 'transition:answer:callback_person_options' ), $this->keys( $this->definition( array( 'hook' => 'crm', 'comment' => 'none' ) ) ) );
    }
}
