<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The `join` trigger and its four findings. D:add-workflow-translation-join/2 */
class expWorkflowValidatorJoinTest extends TestCase
{
    private function definition( array $join, array $extra = array() ): array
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
            'transitions' => array_merge( array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'waiting', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'complete', 'from' => 'waiting', 'to' => 'published', 'by' => 'join' ) + $join,
            ), $extra ),
        );
    }

    /** @return string[] "<target type>:<target id>:<key>" */
    private function keys( array $data, array $languages = array( 'eng-GB', 'fre-FR' ) ): array
    {
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $data ), new expWorkflowArrayEnvironment( array( 'languages' => $languages ) ) );
        return array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
    }

    public function testValidJoinTransitionIsAccepted(): void
    {
        self::assertSame( array(), $this->keys( $this->definition( array( 'languages' => array( 'eng-GB', 'fre-FR' ) ) ) ) );
    }

    public function testMissingOrEmptyLanguagesAreReported(): void
    {
        foreach ( array( array(), array( 'languages' => array() ), array( 'languages' => 'eng-GB' ), array( 'languages' => array( 5 ) ), array( 'languages' => array( '' ) ), array( 'languages' => null ) ) as $join )
            self::assertSame( array( 'transition:complete:join_no_languages' ), $this->keys( $this->definition( $join ) ), var_export( $join, true ) );
    }

    public function testUnknownLanguageIsReported(): void
    {
        self::assertSame( array( 'transition:complete:join_unknown_language' ), $this->keys( $this->definition( array( 'languages' => array( 'eng-GB', 'xxx-XX' ) ) ) ) );
    }

    public function testNoConfiguredLanguagesMakesEveryLanguageUnknown(): void
    {
        self::assertSame( array( 'transition:complete:join_unknown_language' ), $this->keys( $this->definition( array( 'languages' => array( 'eng-GB' ) ) ), array() ) );
    }

    public function testSecondJoinFromOneStageIsReportedAtTheSecond(): void
    {
        $extra = array( array( 'id' => 'again', 'from' => 'waiting', 'to' => 'draft', 'by' => 'join', 'languages' => array( 'eng-GB' ) ) );
        self::assertSame( array( 'transition:again:join_duplicate' ), $this->keys( $this->definition( array( 'languages' => array( 'fre-FR' ) ), $extra ) ) );
    }

    public function testJoinsFromDifferentStagesAreNotDuplicates(): void
    {
        $extra = array( array( 'id' => 'other', 'from' => 'draft', 'to' => 'published', 'by' => 'join', 'languages' => array( 'eng-GB' ) ) );
        self::assertSame( array(), $this->keys( $this->definition( array( 'languages' => array( 'fre-FR' ) ), $extra ) ) );
    }

    public function testPersonOptionsAreReported(): void
    {
        self::assertSame( array( 'transition:complete:join_person_options' ), $this->keys( $this->definition( array( 'languages' => array( 'eng-GB' ), 'roles' => array( 1 ) ) ) ) );
        self::assertSame( array( 'transition:complete:join_person_options' ), $this->keys( $this->definition( array( 'languages' => array( 'eng-GB' ), 'comment' => 'none' ) ) ) );
    }
}
