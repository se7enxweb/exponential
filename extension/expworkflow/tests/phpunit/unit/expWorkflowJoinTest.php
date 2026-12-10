<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** Selection of the waiting source and completeness of a translation round. D:add-workflow-translation-join/4, /5 */
class expWorkflowJoinTest extends TestCase
{
    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'translations', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'translations', 'by' => 'person' ),
                array( 'id' => 'joined', 'from' => 'translations', 'to' => 'live', 'by' => 'join', 'languages' => array( 'eng-GB', 'fre-FR' ) ),
            ),
        ) );
    }

    private function instance( int $id, string $stage, int $version, string $language, int $entered, string $status = 'running' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->id = $id;
        $i->definitionId = 5;
        $i->objectId = 7;
        $i->stage = $stage;
        $i->version = $version;
        $i->language = $language;
        $i->entered = $entered;
        $i->status = $status;
        return $i;
    }

    private function byId(): callable
    {
        $definition = $this->definition();
        return static function ( $id ) use ( $definition ) { return (int) $id === 5 ? $definition : null; };
    }

    public function testExpectedLanguagesOfTheJoinStage(): void
    {
        self::assertSame( array( 'eng-GB', 'fre-FR' ), expWorkflowJoin::expectedLanguages( $this->definition(), 'translations' ) );
        self::assertSame( array(), expWorkflowJoin::expectedLanguages( $this->definition(), 'draft' ) );
        self::assertSame( array(), expWorkflowJoin::expectedLanguages( $this->definition(), 'nowhere' ) );
    }

    public function testTranslatorSendsTheEnglishVersion(): void
    {
        $source = $this->instance( 1, 'translations', 1, 'ger-DE', 1000 );
        $parent = expWorkflowJoin::parentFor( array( $source ), $this->byId(), 'eng-GB', 2 );
        self::assertSame( 1, $parent->id );
    }

    public function testLanguageNotExpectedIsNotLinked(): void
    {
        $source = $this->instance( 1, 'translations', 1, 'ger-DE', 1000 );
        self::assertNull( expWorkflowJoin::parentFor( array( $source ), $this->byId(), 'esl-ES', 2 ) );
    }

    public function testSourceOutsideTheJoinStageIsNotAParent(): void
    {
        $source = $this->instance( 1, 'draft', 1, 'ger-DE', 1000 );
        self::assertNull( expWorkflowJoin::parentFor( array( $source ), $this->byId(), 'eng-GB', 2 ) );
    }

    public function testSameVersionAndSameLanguageAreExcluded(): void
    {
        $sameVersion = $this->instance( 1, 'translations', 2, 'ger-DE', 1000 );
        $sameLanguage = $this->instance( 2, 'translations', 1, 'eng-GB', 1000 );
        self::assertNull( expWorkflowJoin::parentFor( array( $sameVersion, $sameLanguage ), $this->byId(), 'eng-GB', 2 ) );
    }

    public function testNotRunningAndUnknownDefinitionAreSkipped(): void
    {
        $done = $this->instance( 1, 'translations', 1, 'ger-DE', 1000, 'finished' );
        $orphan = $this->instance( 2, 'translations', 1, 'ger-DE', 1000 );
        $orphan->definitionId = 99;
        self::assertNull( expWorkflowJoin::parentFor( array( $done, $orphan ), $this->byId(), 'eng-GB', 3 ) );
    }

    public function testLatestEnteredWinsAndTiesTakeTheLowerId(): void
    {
        $a = $this->instance( 4, 'translations', 1, 'ger-DE', 1000 );
        $b = $this->instance( 3, 'translations', 5, 'ger-DE', 2000 );
        $c = $this->instance( 2, 'translations', 6, 'ger-DE', 2000 );
        self::assertSame( 2, expWorkflowJoin::parentFor( array( $a, $b, $c ), $this->byId(), 'fre-FR', 9 )->id );
        self::assertSame( 3, expWorkflowJoin::parentFor( array( $a, $b ), $this->byId(), 'fre-FR', 9 )->id );
    }

    public function testCompleteNeedsEveryLanguageFinished(): void
    {
        $en = $this->instance( 2, 'live', 2, 'eng-GB', 1100, 'finished' );
        $fr = $this->instance( 3, 'live', 3, 'fre-FR', 1100, 'finished' );
        self::assertFalse( expWorkflowJoin::complete( array( 'eng-GB', 'fre-FR' ), array() ) );
        self::assertFalse( expWorkflowJoin::complete( array( 'eng-GB', 'fre-FR' ), array( $en ) ) );
        self::assertTrue( expWorkflowJoin::complete( array( 'eng-GB', 'fre-FR' ), array( $en, $fr ) ) );
    }

    public function testCancelledAndRunningChildrenDoNotCount(): void
    {
        $en = $this->instance( 2, 'live', 2, 'eng-GB', 1100, 'finished' );
        $frCancelled = $this->instance( 3, 'live', 3, 'fre-FR', 1100, 'cancelled' );
        $frRunning = $this->instance( 4, 'review', 4, 'fre-FR', 1100 );
        self::assertFalse( expWorkflowJoin::complete( array( 'eng-GB', 'fre-FR' ), array( $en, $frCancelled, $frRunning ) ) );
    }

    public function testLaterChildOfTheSameLanguageReplacesACancelledOne(): void
    {
        $frCancelled = $this->instance( 3, 'live', 3, 'fre-FR', 1100, 'cancelled' );
        $frAgain = $this->instance( 5, 'live', 5, 'fre-FR', 1200, 'finished' );
        $en = $this->instance( 2, 'live', 2, 'eng-GB', 1100, 'finished' );
        $en2 = $this->instance( 6, 'live', 6, 'eng-GB', 1300, 'finished' );
        self::assertTrue( expWorkflowJoin::complete( array( 'eng-GB', 'fre-FR' ), array( $en, $frCancelled, $frAgain, $en2 ) ) );
    }

    public function testNoLanguagesIsNeverComplete(): void
    {
        self::assertFalse( expWorkflowJoin::complete( array(), array() ) );
    }
}
