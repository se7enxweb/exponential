<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenarios of specs/workflow/binding: rule for a draft-only definition, unresolved tie.
 * D:add-workflow-definitions/5
 *
 * @group database
 */
class expWorkflowBindingTest extends expWorkflowDatabaseTestCase
{
    /** @var expWorkflowBindingStore */
    private $bindings;

    /** @var expWorkflowDefinitionStore */
    private $definitions;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZDB::instance()->query( 'DELETE FROM expwf_binding' );
        eZDB::instance()->query( 'DELETE FROM expwf_definition' );
        $this->bindings = new expWorkflowBindingStore( eZDB::instance() );
        $this->definitions = new expWorkflowDefinitionStore( eZDB::instance(), new expWorkflowArrayEnvironment() );
    }

    private function saveDefinition( $identifier ): void
    {
        $this->definitions->save( new expWorkflowDefinition( array(
            'identifier' => $identifier,
            'name' => $identifier,
            'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'published', 'by' => 'person', 'submit' => true ),
            ),
        ) ) );
    }

    private function insertRule( $definition, $class, $priority = 0, $subtree = '' ): void
    {
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_binding (wf_identifier, class_identifier, subtree_path, section_id, language_code, priority, enabled) VALUES ('"
            . $db->escapeString( $definition ) . "', '" . $db->escapeString( $class ) . "', '" . $db->escapeString( $subtree ) . "', 0, '', " . (int) $priority . ', 1)' );
    }

    public function testOperationIsStoredAndRead(): void
    {
        $this->saveDefinition( 'moved' );
        $this->definitions->publish( 'moved', 1 );
        list( $id, $findings ) = $this->bindings->add( new expWorkflowBinding( array( 'definition' => 'moved', 'class' => 'article', 'operation' => 'move' ) ) );
        self::assertNotNull( $id );
        $this->insertRule( 'moved', 'folder' );
        $rules = $this->bindings->listRules();
        self::assertSame( 'move', $rules[0]->operation );
        self::assertSame( 'publish', $rules[1]->operation );
        $db = eZDB::instance();
        foreach ( array( "''" ) as $empty )
        {
            $db->query( 'UPDATE expwf_binding SET operation = ' . $empty . ' WHERE id = ' . (int) $rules[1]->id );
            self::assertSame( 'publish', $this->bindings->listRules()[1]->operation, "operation $empty reads as publish" );
        }
    }

    /** D:add-workflow-object-state-trigger/2 */
    public function testPublishRuleAndStateRuleWithEqualQualifiersAreBothStored(): void
    {
        $this->saveDefinition( 'news' );
        $this->definitions->publish( 'news', 1 );
        list( $a ) = $this->bindings->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article' ) ) );
        list( $b ) = $this->bindings->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article', 'start_state' => 'rights/cleared' ) ) );
        self::assertNotNull( $a );
        self::assertNotNull( $b );
        $rules = $this->bindings->listRules();
        self::assertSame( array( '', 'rights/cleared' ), array( $rules[0]->startState, $rules[1]->startState ) );
    }

    public function testRowWithoutStartStateReadsAsPublishRule(): void
    {
        $this->insertRule( 'news', 'article' );
        self::assertSame( '', $this->bindings->listRules()[0]->startState );
    }

    public function testCheckWarnsForAnEnabledRuleWithAMissingStateOnly(): void
    {
        $this->saveDefinition( 'news' );
        $this->definitions->publish( 'news', 1 );
        $this->bindings->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article', 'start_state' => 'rights/gone' ) ) );
        $this->bindings->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'folder', 'start_state' => 'rights/gone', 'enabled' => false ) ) );
        $this->bindings->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'page', 'start_state' => 'rights/cleared' ) ) );
        $env = new expWorkflowArrayEnvironment( array( 'stateGroups' => array( 'rights' => array( 'cleared' ) ) ) );
        $rules = $this->bindings->listRules();
        $findings = ( new expWorkflowBindingResolver() )->check( $rules, $this->bindings->publishedIdentifiers(), $env );
        self::assertSame( array( 'binding_unknown_state' ), array_map( static function ( $f ) { return $f->key; }, $findings ) );
        self::assertSame( array( 'rule' => $rules[0]->id, 'state' => 'rights/gone' ), $findings[0]->params );
        self::assertSame( array(), ( new expWorkflowBindingResolver() )->check( $rules, $this->bindings->publishedIdentifiers() ), 'no environment, no state check' );
    }

    private function facts(): array
    {
        return array( 'class' => 'article', 'paths' => array( '/1/2/55/' ), 'section' => 1, 'language' => 'eng-GB' );
    }

    public function testRuleForADraftOnlyDefinitionIsSkippedAndWarned(): void
    {
        $this->saveDefinition( 'general' );
        $this->definitions->publish( 'general', 1 );
        $this->saveDefinition( 'special' ); // draft only
        $this->insertRule( 'general', '*' );
        $this->insertRule( 'special', 'article' );

        $resolver = new expWorkflowBindingResolver();
        $rules = $this->bindings->listRules();
        $published = $this->bindings->publishedIdentifiers();
        self::assertSame( array( 'general' ), $published );
        self::assertSame( 'general', $resolver->resolve( $rules, $this->facts(), $published )->definition );
        $findings = $resolver->check( $rules, $published );
        self::assertSame( array( 'binding_unpublished_definition' ), array_map( static function ( $f ) { return $f->key; }, $findings ) );
        self::assertSame( 'special', $findings[0]->params['definition'] );
    }

    public function testUnresolvedTieIsWarnedAndTheOlderRuleWins(): void
    {
        foreach ( array( 'first', 'second' ) as $identifier )
        {
            $this->saveDefinition( $identifier );
            $this->definitions->publish( $identifier, 1 );
        }
        $this->insertRule( 'first', 'article', 5 );
        $this->insertRule( 'second', 'article', 5 );

        $resolver = new expWorkflowBindingResolver();
        $rules = $this->bindings->listRules();
        $published = $this->bindings->publishedIdentifiers();
        self::assertSame( 'first', $resolver->resolve( $rules, $this->facts(), $published )->definition );
        $findings = $resolver->check( $rules, $published );
        self::assertCount( 1, $findings );
        self::assertSame( 'binding_tie', $findings[0]->key );
        self::assertSame( array( 'rule' => $rules[0]->id, 'other' => $rules[1]->id ), $findings[0]->params );
    }

    private function timerEnvironment(): expWorkflowArrayEnvironment
    {
        return new expWorkflowArrayEnvironment( array( 'attributes' => array( 'news_article' => array( 'expiry_date' => 'ezdatetime' ), 'folder' => array() ) ) );
    }

    public function testBindingAClassWithoutTheTimerAttributeIsRefused(): void
    {
        $env = $this->timerEnvironment();
        $this->definitions = new expWorkflowDefinitionStore( eZDB::instance(), $env );
        $this->definitions->save( $this->timerDefinition() );
        self::assertSame( array(), $this->definitions->publish( 'news', 1 ) );
        $store = new expWorkflowBindingStore( eZDB::instance(), $env );

        list( $id, $findings ) = $store->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'folder' ) ) );
        self::assertNull( $id );
        self::assertSame( 'timer_attribute_missing', $findings[0]->key );
        self::assertSame( array( 'class' => 'folder', 'attribute' => 'expiry_date' ), $findings[0]->params );
        self::assertSame( array(), $store->listRules() );

        list( $id, $findings ) = $store->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'news_article' ) ) );
        self::assertGreaterThan( 0, $id );
        self::assertSame( array(), $findings );
        list( $star, $findings ) = $store->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => '*' ) ) );
        self::assertGreaterThan( 0, $star );
    }

    public function testEnablingARuleRunsTheCheckToo(): void
    {
        $env = $this->timerEnvironment();
        $this->definitions = new expWorkflowDefinitionStore( eZDB::instance(), $env );
        $this->definitions->save( $this->timerDefinition() );
        $this->definitions->publish( 'news', 1 );
        $store = new expWorkflowBindingStore( eZDB::instance(), $env );
        list( $id ) = $store->add( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'folder', 'enabled' => false ) ) );
        self::assertGreaterThan( 0, $id );

        $findings = $store->setEnabled( $id, true );
        self::assertSame( 'timer_attribute_missing', $findings[0]->key );
        self::assertFalse( $store->listRules()[0]->enabled );
        self::assertSame( array(), $store->setEnabled( $id, false ) );
    }

    private function conditionDefinition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'gate',
            'name' => 'Gate',
            'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'check', 'name' => 'Check', 'kind' => 'waiting' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'check', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'ready', 'from' => 'check', 'to' => 'published', 'by' => 'condition', 'when' => array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'lead' ) ) ) ),
            ),
        ) );
    }

    /** D:add-workflow-condition-transitions/6 */
    public function testBindingAClassWithoutTheConditionAttributeIsRefusedAndEnablingToo(): void
    {
        $env = new expWorkflowArrayEnvironment( array( 'attributes' => array( 'article' => array( 'lead' => 'ezstring' ), 'blog_post' => array( 'title' => 'ezstring' ) ) ) );
        $this->definitions = new expWorkflowDefinitionStore( eZDB::instance(), $env );
        $this->definitions->save( $this->conditionDefinition() );
        self::assertSame( array(), $this->definitions->publish( 'gate', 1 ) );
        $store = new expWorkflowBindingStore( eZDB::instance(), $env );

        list( $id, $findings ) = $store->add( new expWorkflowBinding( array( 'definition' => 'gate', 'class' => 'blog_post' ) ) );
        self::assertNull( $id );
        self::assertSame( 'condition_attribute_missing', $findings[0]->key );
        self::assertSame( array( 'class' => 'blog_post', 'attribute' => 'lead' ), $findings[0]->params );
        self::assertSame( array(), $store->listRules() );

        list( $ok ) = $store->add( new expWorkflowBinding( array( 'definition' => 'gate', 'class' => 'article' ) ) );
        self::assertGreaterThan( 0, $ok );
        list( $off ) = $store->add( new expWorkflowBinding( array( 'definition' => 'gate', 'class' => 'blog_post', 'enabled' => false ) ) );
        self::assertGreaterThan( 0, $off );
        self::assertSame( 'condition_attribute_missing', $store->setEnabled( $off, true )[0]->key );
        list( $star ) = $store->add( new expWorkflowBinding( array( 'definition' => 'gate', 'class' => '*' ) ) );
        self::assertGreaterThan( 0, $star );
    }

    private function timerDefinition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'news',
            'name' => 'News',
            'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
                array( 'id' => 'expired', 'name' => 'Expired', 'kind' => 'waiting' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'published', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'expire', 'from' => 'published', 'to' => 'expired', 'by' => 'timer', 'at' => array( 'attribute' => 'expiry_date' ) ),
                array( 'id' => 'revive', 'from' => 'expired', 'to' => 'draft', 'by' => 'person' ),
            ),
        ) );
    }
}
