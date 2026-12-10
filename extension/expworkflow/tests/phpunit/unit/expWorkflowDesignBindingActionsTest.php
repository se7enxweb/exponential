<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** In-memory binding store with the timer refusal for one class. */
class expWorkflowFakeBindingStore
{
    public $rules = array();
    public $published = array( 'news' );
    public $refuseClass = 'folder';
    private $next = 1;

    public function add( expWorkflowBinding $rule )
    {
        if ( $rule->class === $this->refuseClass )
            return array( null, array( new expWorkflowFinding( 'binding', '', 'timer_attribute_missing', array( 'class' => $rule->class ) ) ) );
        $rule->id = $this->next++;
        $this->rules[$rule->id] = $rule;
        return array( $rule->id, array() );
    }

    public function setEnabled( $id, $enabled )
    {
        if ( !isset( $this->rules[$id] ) )
            throw new InvalidArgumentException( 'missing' );
        $this->rules[$id]->enabled = $enabled;
        return array();
    }

    public function delete( $id )
    {
        $had = isset( $this->rules[$id] );
        unset( $this->rules[$id] );
        return $had;
    }

    public function listRules() { return array_values( $this->rules ); }

    public function publishedIdentifiers() { return $this->published; }
}

class expWorkflowDesignBindingActionsTest extends TestCase
{
    private $bindings;

    private function actions( bool $withStore = true, array $stateGroups = array( 'rights' => array( 'cleared', 'open' ) ) ): expWorkflowDesignActions
    {
        $this->bindings = new expWorkflowFakeBindingStore();
        $translate = static function ( $key, array $params, $isError = false ) { return $key; };
        return new expWorkflowDesignActions( new expWorkflowFakeDefinitionStore(), new expWorkflowArrayEnvironment( array( 'stateGroups' => $stateGroups ) ),
            static function () { return array( 'moved' => array(), 'refused' => array() ); }, $translate,
            $withStore ? $this->bindings : null );
    }

    public function testSaveStoresARuleAndShowsItInTheList(): void
    {
        $actions = $this->actions();
        $answer = $actions->bindingSave( array( 'definition' => 'news', 'class' => 'article' ) );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        self::assertSame( 1, $answer['id'] );
        self::assertSame( 'article', $this->bindings->listRules()[0]->class );
    }

    public function testSaveRefusedWithTheFindingWhenTheClassLacksTheTimerAttribute(): void
    {
        $answer = $this->actions()->bindingSave( array( 'definition' => 'news', 'class' => 'folder' ) );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'timer_attribute_missing', $answer['findings'][0]['key'] );
        self::assertSame( array(), $this->bindings->listRules() );
    }

    public function testSecondIdenticalRuleReturnsATieWarningButIsStored(): void
    {
        $actions = $this->actions();
        $actions->bindingSave( array( 'definition' => 'news', 'class' => 'article' ) );
        $answer = $actions->bindingSave( array( 'definition' => 'news', 'class' => 'article' ) );
        self::assertTrue( $answer['ok'] );
        self::assertSame( 'binding_tie', $answer['findings'][0]['key'] );
        self::assertCount( 2, $this->bindings->listRules() );
    }

    public function testSaveWithoutADefinitionIsAnError(): void
    {
        $answer = $this->actions()->bindingSave( array( 'class' => 'article' ) );
        self::assertFalse( $answer['ok'] );
        self::assertNotSame( '', $answer['error'] );
    }

    public function testBindingSaveRefusesAnUnknownOperation(): void
    {
        $answer = $this->actions()->bindingSave( array( 'definition' => 'news', 'operation' => 'swap' ) );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'binding_operation_invalid', $answer['findings'][0]['key'] );
        self::assertSame( array(), $this->bindings->listRules() );
    }

    public function testBindingSavePassesTheOperationThroughAndDefaultsToPublish(): void
    {
        $actions = $this->actions();
        self::assertTrue( $actions->bindingSave( array( 'definition' => 'news', 'operation' => 'delete' ) )['ok'] );
        self::assertTrue( $actions->bindingSave( array( 'definition' => 'news', 'operation' => '' ) )['ok'] );
        $rules = $this->bindings->listRules();
        self::assertSame( 'delete', $rules[0]->operation );
        self::assertSame( 'publish', $rules[1]->operation );
    }

    public function testBindingSaveAcceptsRegister(): void
    {
        self::assertTrue( $this->actions()->bindingSave( array( 'definition' => 'r', 'operation' => 'register' ) )['ok'] );
        self::assertSame( 'register', $this->bindings->listRules()[0]->operation );
    }

    /** D:add-workflow-object-state-trigger/2: a malformed start state is refused before anything is stored. */
    public function testBindingSaveRefusesAMalformedStartState(): void
    {
        foreach ( array( 'rights', "rights/cleared\n", 'rights/' ) as $value )
        {
            $answer = $this->actions()->bindingSave( array( 'definition' => 'news', 'start_state' => $value ) );
            self::assertFalse( $answer['ok'], json_encode( $value ) );
            self::assertSame( 'The start state is not valid.', $answer['error'], json_encode( $value ) );
            self::assertSame( array(), $this->bindings->listRules() );
        }
    }

    public function testBindingSaveRefusesAnUnknownStartState(): void
    {
        foreach ( array( 'rights/gone', 'nogroup/cleared' ) as $value )
        {
            $answer = $this->actions()->bindingSave( array( 'definition' => 'news', 'start_state' => $value ) );
            self::assertFalse( $answer['ok'], $value );
            self::assertSame( 'binding_unknown_state', $answer['findings'][0]['key'], $value );
            self::assertSame( array(), $this->bindings->listRules() );
        }
    }

    /** D:add-workflow-object-state-trigger/5: a start in the definition's own stage group would loop. */
    public function testBindingSaveRefusesTheOwnStageGroup(): void
    {
        $actions = $this->actions( true, array( 'wf_news' => array( 'draft' ), 'rights' => array( 'cleared' ) ) );
        $answer = $actions->bindingSave( array( 'definition' => 'news', 'start_state' => 'wf_news/draft' ) );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'binding_state_own_group', $answer['findings'][0]['key'] );
        self::assertSame( array(), $this->bindings->listRules() );
    }

    public function testBindingSaveRefusesAStartStateWithAnotherOperation(): void
    {
        $answer = $this->actions()->bindingSave( array( 'definition' => 'news', 'start_state' => 'rights/cleared', 'operation' => 'delete' ) );
        self::assertFalse( $answer['ok'] );
        self::assertSame( 'binding_state_with_operation', $answer['findings'][0]['key'] );
        self::assertSame( array(), $this->bindings->listRules() );
    }

    public function testBindingSaveAcceptsAStartStateAndPassesItOn(): void
    {
        $answer = $this->actions()->bindingSave( array( 'definition' => 'news', 'start_state' => 'rights/cleared' ) );
        self::assertTrue( $answer['ok'], json_encode( $answer ) );
        $rule = $this->bindings->listRules()[0];
        self::assertSame( 'rights/cleared', $rule->startState );
        self::assertSame( 'publish', $rule->operation );
    }

    public function testToggleAndDelete(): void
    {
        $actions = $this->actions();
        $id = $actions->bindingSave( array( 'definition' => 'news', 'class' => 'article' ) )['id'];
        self::assertTrue( $actions->bindingToggle( $id, false )['ok'] );
        self::assertFalse( $this->bindings->listRules()[0]->enabled );
        self::assertFalse( $actions->bindingToggle( 99, true )['ok'] );
        self::assertTrue( $actions->bindingDelete( $id )['ok'] );
        self::assertFalse( $actions->bindingDelete( $id )['ok'] );
    }

    public function testBindingActionsFailWithoutAStore(): void
    {
        $actions = $this->actions( false );
        self::assertFalse( $actions->bindingSave( array( 'definition' => 'news' ) )['ok'] );
        self::assertFalse( $actions->bindingToggle( 1, true )['ok'] );
        self::assertFalse( $actions->bindingDelete( 1 )['ok'] );
    }
}
