<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowBindingResolverTest extends TestCase
{
    private static $nextId = 1;

    private function rule( array $values ): expWorkflowBinding
    {
        return new expWorkflowBinding( $values + array( 'id' => self::$nextId++, 'class' => '*' ) );
    }

    private function facts( array $values = array() ): array
    {
        return $values + array( 'class' => 'article', 'paths' => array( '/1/2/55/300/' ), 'section' => 1, 'language' => 'eng-GB' );
    }

    private function pick( array $rules, array $facts ): ?string
    {
        $rule = ( new expWorkflowBindingResolver() )->select( $rules, $facts );
        return $rule === null ? null : $rule->definition;
    }

    public function testDisabledRuleIsIgnored(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'a', 'class' => 'article', 'enabled' => false ) ) );
        self::assertNull( $this->pick( $rules, $this->facts() ) );
    }

    public function testLanguageRuleMatchesATranslation(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'translation_review', 'class' => 'article', 'language' => 'fre-FR' ) ) );
        self::assertSame( 'translation_review', $this->pick( $rules, $this->facts( array( 'language' => 'fre-FR' ) ) ) );
    }

    public function testLanguageRuleDoesNotMatchTheSourceLanguage(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'translation_review', 'class' => 'article', 'language' => 'fre-FR' ) ) );
        self::assertNull( $this->pick( $rules, $this->facts( array( 'language' => 'eng-GB' ) ) ) );
    }

    public function testUnboundClass(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'a', 'class' => 'article' ) ) );
        self::assertNull( $this->pick( $rules, $this->facts( array( 'class' => 'folder' ) ) ) );
    }

    public function testSubtreeMatchesOnWholePathElements(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'a', 'subtree' => '/1/2/5/' ) ) );
        self::assertNull( $this->pick( $rules, $this->facts() ), '/1/2/5/ must not match /1/2/55/' );
        $rules = array( $this->rule( array( 'definition' => 'a', 'subtree' => '/1/2/55' ) ) );
        self::assertSame( 'a', $this->pick( $rules, $this->facts() ) );
    }

    public function testSubtreeMatchesAnyLocationOfTheObject(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'a', 'subtree' => '/1/9/' ) ) );
        self::assertSame( 'a', $this->pick( $rules, $this->facts( array( 'paths' => array( '/1/2/3/', '/1/9/4/' ) ) ) ) );
    }

    public function testSectionQualifier(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'a', 'section' => 4 ) ) );
        self::assertNull( $this->pick( $rules, $this->facts( array( 'section' => 1 ) ) ) );
        self::assertSame( 'a', $this->pick( $rules, $this->facts( array( 'section' => 4 ) ) ) );
    }

    public function testClassAndSubtreeBeatClass(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'news_article', 'class' => 'article' ) ),
            $this->rule( array( 'definition' => 'press_release', 'class' => 'article', 'subtree' => '/1/2/55/' ) ),
        );
        self::assertSame( 'press_release', $this->pick( $rules, $this->facts() ) );
        self::assertSame( 'press_release', $this->pick( array_reverse( $rules ), $this->facts() ) );
    }

    public function testClassBeatsSubtree(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'by_class', 'class' => 'article' ) ),
            $this->rule( array( 'definition' => 'by_subtree', 'subtree' => '/1/2/55/' ) ),
        );
        self::assertSame( 'by_class', $this->pick( $rules, $this->facts() ) );
    }

    public function testSubtreeBeatsDefaultAndDefaultIsLast(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'default' ) ),
            $this->rule( array( 'definition' => 'by_subtree', 'subtree' => '/1/' ) ),
        );
        self::assertSame( 'by_subtree', $this->pick( $rules, $this->facts() ) );
        self::assertSame( 'default', $this->pick( array_slice( $rules, 0, 1 ), $this->facts() ) );
    }

    public function testDeeperSubtreeWins(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'shallow', 'subtree' => '/1/2/' ) ),
            $this->rule( array( 'definition' => 'deep', 'subtree' => '/1/2/55/' ) ),
        );
        self::assertSame( 'deep', $this->pick( $rules, $this->facts() ) );
        self::assertSame( 'deep', $this->pick( array_reverse( $rules ), $this->facts() ) );
    }

    public function testLanguageAddsSpecificity(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'plain', 'class' => 'article' ) ),
            $this->rule( array( 'definition' => 'french', 'class' => 'article', 'language' => 'fre-FR' ) ),
        );
        self::assertSame( 'french', $this->pick( $rules, $this->facts( array( 'language' => 'fre-FR' ) ) ) );
    }

    public function testQualifiersNeverBeatAHigherBaseLevel(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'two_qualifiers', 'class' => 'article', 'section' => 1, 'language' => 'eng-GB' ) ),
            $this->rule( array( 'definition' => 'with_subtree', 'class' => 'article', 'subtree' => '/1/' ) ),
        );
        self::assertSame( 'with_subtree', $this->pick( $rules, $this->facts() ) );
    }

    public function testPriorityBreaksATie(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'low', 'class' => 'article', 'priority' => 0 ) ),
            $this->rule( array( 'definition' => 'high', 'class' => 'article', 'priority' => 10 ) ),
        );
        self::assertSame( 'high', $this->pick( $rules, $this->facts() ) );
        self::assertSame( 'high', $this->pick( array_reverse( $rules ), $this->facts() ) );
    }

    public function testUnresolvedTieReturnsTheOlderRule(): void
    {
        $resolver = new expWorkflowBindingResolver();
        $older = $this->rule( array( 'id' => 5, 'definition' => 'older', 'class' => 'article' ) );
        $newer = $this->rule( array( 'id' => 9, 'definition' => 'newer', 'class' => 'article' ) );
        self::assertTrue( $resolver->isTie( $older, $newer ) );
        self::assertSame( 'older', $resolver->select( array( $newer, $older ), $this->facts() )->definition );
        self::assertSame( 'older', $resolver->select( array( $older, $newer ), $this->facts() )->definition );
    }

    public function testRulesOnDifferentClassesAreNoTie(): void
    {
        $resolver = new expWorkflowBindingResolver();
        $a = $this->rule( array( 'id' => 1, 'class' => 'article' ) );
        $b = $this->rule( array( 'id' => 2, 'class' => 'folder' ) );
        self::assertFalse( $resolver->isTie( $a, $b ) );
        self::assertSame( array(), $resolver->check( array( $a, $b ), array( $a->definition, $b->definition ) ) );
    }

    public function testCompareIsAntisymmetric(): void
    {
        $resolver = new expWorkflowBindingResolver();
        $a = $this->rule( array( 'class' => 'article' ) );
        $b = $this->rule( array( 'class' => 'article', 'subtree' => '/1/' ) );
        self::assertGreaterThan( 0, $resolver->compare( $b, $a ) );
        self::assertLessThan( 0, $resolver->compare( $a, $b ) );
        self::assertFalse( $resolver->isTie( $a, $b ) );
    }

    public function testDepthBeatsQualifiersAndQualifiersBeatPriority(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'shallow_qualified', 'subtree' => '/1/', 'section' => 1, 'language' => 'eng-GB' ) ),
            $this->rule( array( 'definition' => 'deep', 'subtree' => '/1/2/55/' ) ),
        );
        self::assertSame( 'deep', $this->pick( $rules, $this->facts() ) );
        $rules = array(
            $this->rule( array( 'definition' => 'high_priority', 'class' => 'article', 'priority' => 10 ) ),
            $this->rule( array( 'definition' => 'qualified', 'class' => 'article', 'section' => 1 ) ),
        );
        self::assertSame( 'qualified', $this->pick( $rules, $this->facts() ) );
    }

    public function testResolveSkipsRulesWithoutAPublishedDefinition(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'general' ) ),
            $this->rule( array( 'definition' => 'special', 'class' => 'article' ) ),
        );
        $resolver = new expWorkflowBindingResolver();
        self::assertSame( 'general', $resolver->resolve( $rules, $this->facts(), array( 'general' ) )->definition );
        self::assertSame( 'special', $resolver->resolve( $rules, $this->facts(), static function ( $id ) { return true; } )->definition );
        self::assertNull( $resolver->resolve( $rules, $this->facts(), array() ) );
    }

    public function testCheckWarnsAboutUnpublishedDefinitionsOfEnabledRulesOnly(): void
    {
        $rules = array(
            $this->rule( array( 'id' => 1, 'definition' => 'draft_only' ) ),
            $this->rule( array( 'id' => 2, 'definition' => 'draft_only', 'class' => 'x', 'enabled' => false ) ),
        );
        $findings = ( new expWorkflowBindingResolver() )->check( $rules, array() );
        self::assertCount( 1, $findings );
        self::assertSame( 'binding_unpublished_definition', $findings[0]->key );
        self::assertSame( '1', $findings[0]->targetId );
    }

    public function testCheckWarnsOncePerTiedPair(): void
    {
        $rules = array(
            $this->rule( array( 'id' => 3, 'definition' => 'a', 'class' => 'article' ) ),
            $this->rule( array( 'id' => 1, 'definition' => 'b', 'class' => 'article' ) ),
            $this->rule( array( 'id' => 2, 'definition' => 'c', 'class' => 'article', 'priority' => 1 ) ),
            $this->rule( array( 'id' => 4, 'definition' => 'd', 'class' => 'article', 'enabled' => false ) ),
        );
        $findings = ( new expWorkflowBindingResolver() )->check( $rules, array( 'a', 'b', 'c', 'd' ) );
        self::assertCount( 1, $findings );
        self::assertSame( 'binding_tie', $findings[0]->key );
        self::assertSame( array( 'rule' => 1, 'other' => 3 ), $findings[0]->params );
    }

    public function testRuleOfAnotherOperationDoesNotMatch(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'r', 'class' => 'article', 'operation' => 'delete' ) ) );
        self::assertNull( $this->pick( $rules, $this->facts() ) );
        self::assertSame( 'r', $this->pick( $rules, $this->facts( array( 'operation' => 'delete' ) ) ) );
    }

    /** D:add-workflow-registration-approval/2 */
    public function testRegisterRuleMatchesOnlyRegistrations(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'r', 'subtree' => '/1/5/77/', 'operation' => 'register' ) ) );
        self::assertSame( 'r', $this->pick( $rules, $this->facts( array( 'operation' => 'register', 'paths' => array( '/1/5/77/90/' ) ) ) ) );
        self::assertNull( $this->pick( $rules, $this->facts( array( 'operation' => 'register', 'paths' => array( '/1/5/78/91/' ) ) ) ) );
        self::assertNull( $this->pick( $rules, $this->facts( array( 'paths' => array( '/1/5/77/90/' ) ) ) ) );
    }

    public function testRuleWithoutOperationIsPublish(): void
    {
        $rule = new expWorkflowBinding( array( 'definition' => 'r', 'class' => 'article' ) );
        self::assertSame( 'publish', $rule->operation );
        self::assertSame( 'publish', ( new expWorkflowBinding( array( 'operation' => '' ) ) )->operation );
        self::assertSame( 'r', $this->pick( array( $rule ), $this->facts() ) );
        self::assertTrue( $rule->hasValidOperation() );
        self::assertFalse( ( new expWorkflowBinding( array( 'operation' => 'swap' ) ) )->hasValidOperation() );
    }

    public function testTieOnlyWithinOneOperation(): void
    {
        $resolver = new expWorkflowBindingResolver();
        $mixed = array(
            $this->rule( array( 'definition' => 'a', 'class' => 'article' ) ),
            $this->rule( array( 'definition' => 'b', 'class' => 'article', 'operation' => 'delete' ) ),
        );
        self::assertSame( array(), $resolver->check( $mixed, array( 'a', 'b' ) ) );
        $same = array(
            $this->rule( array( 'definition' => 'a', 'class' => 'article', 'operation' => 'delete' ) ),
            $this->rule( array( 'definition' => 'b', 'class' => 'article', 'operation' => 'delete' ) ),
        );
        $findings = $resolver->check( $same, array( 'a', 'b' ) );
        self::assertCount( 1, $findings );
        self::assertSame( 'binding_tie', $findings[0]->key );
    }

    public function testPublishFactsNeverMatchAStateRule(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'legal', 'class' => 'article', 'start_state' => 'rights/cleared' ) ),
            $this->rule( array( 'definition' => 'review' ) ),
        );
        self::assertSame( 'review', $this->pick( $rules, $this->facts() ) );
    }

    public function testStateFactsMatchOnlyRulesOfThatState(): void
    {
        $rules = array(
            $this->rule( array( 'definition' => 'legal', 'class' => 'article', 'start_state' => 'rights/cleared' ) ),
            $this->rule( array( 'definition' => 'review' ) ),
        );
        self::assertSame( 'legal', $this->pick( $rules, $this->facts( array( 'startState' => 'rights/cleared' ) ) ) );
        self::assertNull( $this->pick( $rules, $this->facts( array( 'startState' => 'rights/held' ) ) ) );
    }

    public function testTieOnlyWithinOneStartKind(): void
    {
        $resolver = new expWorkflowBindingResolver();
        $mixed = array(
            $this->rule( array( 'definition' => 'a', 'class' => 'article' ) ),
            $this->rule( array( 'definition' => 'b', 'class' => 'article', 'start_state' => 'rights/cleared' ) ),
        );
        self::assertSame( array(), $resolver->check( $mixed, array( 'a', 'b' ) ) );
        $states = array(
            $this->rule( array( 'definition' => 'a', 'class' => 'article', 'start_state' => 'rights/cleared' ) ),
            $this->rule( array( 'definition' => 'b', 'class' => 'article', 'start_state' => 'rights/cleared' ) ),
        );
        $findings = $resolver->check( $states, array( 'a', 'b' ) );
        self::assertCount( 1, $findings );
        self::assertSame( 'binding_tie', $findings[0]->key );
        $other = array(
            $this->rule( array( 'definition' => 'a', 'class' => 'article', 'start_state' => 'rights/cleared' ) ),
            $this->rule( array( 'definition' => 'b', 'class' => 'article', 'start_state' => 'rights/held' ) ),
        );
        self::assertSame( array(), $resolver->check( $other, array( 'a', 'b' ) ) );
    }

    public function testParseStartStateRefusesMalformedValues(): void
    {
        foreach ( array( 'rights', 'rights/', '/cleared', "rights/cleared\n", 'a/b/c', '', null, array() ) as $bad )
        {
            self::assertNull( expWorkflowBinding::parseStartState( $bad ), var_export( $bad, true ) );
        }
        self::assertSame( array( 'group' => 'rights', 'state' => 'cleared' ), expWorkflowBinding::parseStartState( 'rights/cleared' ) );
    }

    public function testStartStateIsTrimmedAndStateRuleDetected(): void
    {
        $state = $this->rule( array( 'definition' => 'a', 'start_state' => " rights/cleared " ) );
        self::assertSame( 'rights/cleared', $state->startState );
        self::assertTrue( $state->isStateRule() );
        self::assertFalse( $this->rule( array( 'definition' => 'a' ) )->isStateRule() );
    }

    public function testDisabledStateRuleNeverMatches(): void
    {
        $rules = array( $this->rule( array( 'definition' => 'legal', 'start_state' => 'rights/cleared', 'enabled' => false ) ) );
        self::assertNull( $this->pick( $rules, $this->facts( array( 'startState' => 'rights/cleared' ) ) ) );
        $tie = array(
            $this->rule( array( 'definition' => 'a', 'start_state' => 'rights/cleared', 'enabled' => false ) ),
            $this->rule( array( 'definition' => 'b', 'start_state' => 'rights/cleared' ) ),
        );
        self::assertSame( array(), ( new expWorkflowBindingResolver() )->check( $tie, array( 'a', 'b' ) ) );
    }
}
