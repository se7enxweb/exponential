<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The pure part of expWorkflowEditorConfig: version choice, next version, date attributes, bindings.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowEditorConfigBuildTest extends TestCase
{
    private function v( $n, $status ): array
    {
        return array( 'def_version' => $n, 'status' => $status );
    }

    public function testNewestDraftWinsOverPublished(): void
    {
        $this->assertSame( 3, expWorkflowEditorConfig::chooseVersion( array( $this->v( 3, 'draft' ), $this->v( 2, 'published' ), $this->v( 1, 'archived' ) ) ) );
    }

    public function testPublishedWinsOverOlderDraft(): void
    {
        $this->assertSame( 3, expWorkflowEditorConfig::chooseVersion( array( $this->v( 3, 'published' ), $this->v( 2, 'draft' ) ) ) );
    }

    public function testArchivedOnlyAndNone(): void
    {
        $this->assertSame( 2, expWorkflowEditorConfig::chooseVersion( array( $this->v( 2, 'archived' ), $this->v( 1, 'archived' ) ) ) );
        $this->assertNull( expWorkflowEditorConfig::chooseVersion( array() ) );
    }

    public function testBuildListsOnlyDateAttributesAndNextVersion(): void
    {
        $rules = array( new expWorkflowBinding( array( 'id' => 4, 'definition' => 'news', 'class' => 'article' ) ),
                        new expWorkflowBinding( array( 'id' => 5, 'definition' => 'news', 'class' => '*' ) ) );
        $attributes = array( 'article' => array(
            array( 'identifier' => 'title', 'name' => 'Title', 'datatype' => 'ezstring' ),
            array( 'identifier' => 'publish_at', 'name' => 'Publish at', 'datatype' => 'ezdatetime' ) ) );
        $conf = expWorkflowEditorConfig::build( 'news', array( $this->v( 2, 'draft' ), $this->v( 1, 'published' ) ), array( 'identifier' => 'news' ),
            $rules, array( array( 'id' => 1, 'name' => 'Editor' ) ), array(), $attributes, array( array( 'name' => 'x', 'label' => 'X' ) ) );

        $this->assertSame( 3, $conf['nextVersion'] );
        $this->assertSame( 2, $conf['version'] );
        $this->assertSame( 'draft', $conf['status'] );
        $this->assertSame( array( 'article' ), array_keys( $conf['dateAttributes'] ) );
        $this->assertSame( 'publish_at', $conf['dateAttributes']['article'][0]['identifier'] );
        $this->assertCount( 1, $conf['dateAttributes']['article'] );
        $this->assertCount( 2, $conf['bindings'] );
        $this->assertSame( 'publish', $conf['bindings'][0]['operation'], 'the editor gets the operation of each rule' );
    }

    public function testBuildListsVersionsPublishedAndRunningCounts(): void
    {
        $rows = array( array( 'def_version' => 3, 'status' => 'published', 'modified' => 30, 'creator_name' => 'Ann' ),
                       array( 'def_version' => 2, 'status' => 'archived', 'modified' => 20 ),
                       array( 'def_version' => 1, 'status' => 'archived', 'modified' => 10 ) );
        $conf = expWorkflowEditorConfig::build( 'news', $rows, array( 'identifier' => 'news' ), array(), array(), array(), array(), array(), array(), array(), array(), array( 2 => 12, '1' => 0 ) );

        $this->assertSame( 3, $conf['published'] );
        $this->assertSame( array( '2' => 12 ), (array) $conf['running'] );
        $this->assertSame( '{"2":12}', json_encode( $conf['running'] ) );
        $this->assertSame( '{}', json_encode( expWorkflowEditorConfig::build( 'news', $rows, null, array(), array(), array(), array(), array() )['running'] ) );
        $this->assertSame( array( 3, 2, 1 ), array_column( $conf['versions'], 'version' ) );
        $this->assertSame( 'published', $conf['versions'][0]['status'] );
        $this->assertSame( 30, $conf['versions'][0]['modified'] );
        $this->assertSame( 'Ann', $conf['versions'][0]['creator'] );
        $this->assertSame( '', $conf['versions'][1]['creator'] );
    }

    private function build( array $rows, $requested = null, int $limit = 20 ): array
    {
        $none = array();
        return expWorkflowEditorConfig::build( 'news', $rows, array( 'identifier' => 'news' ), $none, $none, $none, $none, $none, $none, $none, $none, $none, $requested, $limit );
    }

    /** Scenario: Open an archived version */
    public function testRequestedOlderVersionIsChosenAndReadOnly(): void
    {
        $rows = array( $this->v( 3, 'draft' ), $this->v( 2, 'published' ), $this->v( 1, 'archived' ) );
        $conf = $this->build( $rows, 1 );
        $this->assertSame( 1, $conf['version'] );
        $this->assertSame( 'archived', $conf['status'] );
        $this->assertTrue( $conf['readOnly'] );
        $this->assertSame( 4, $conf['nextVersion'] );
    }

    public function testDefaultAndRequestedDefaultVersionAreEditable(): void
    {
        $rows = array( $this->v( 3, 'draft' ), $this->v( 2, 'published' ) );
        $this->assertFalse( $this->build( $rows )['readOnly'] );
        $this->assertFalse( $this->build( $rows, 3 )['readOnly'] );
        $this->assertSame( 3, $this->build( $rows, 3 )['version'] );
    }

    public function testUnknownRequestedVersionFallsBackToTheDefault(): void
    {
        $conf = $this->build( array( $this->v( 2, 'published' ), $this->v( 1, 'archived' ) ), 9 );
        $this->assertSame( 2, $conf['version'] );
        $this->assertFalse( $conf['readOnly'] );
    }

    public function testVersionListIsLimitedButKeepsTheChosenVersion(): void
    {
        $rows = array();
        for ( $n = 5; $n >= 1; --$n )
            $rows[] = $this->v( $n, $n === 5 ? 'published' : 'archived' );
        $conf = $this->build( $rows, null, 2 );
        $this->assertSame( array( 5, 4 ), array_column( $conf['versions'], 'version' ) );
        $this->assertSame( 5, $conf['versionsTotal'] );
        $conf = $this->build( $rows, 1, 2 );
        $this->assertSame( array( 5, 4, 1 ), array_column( $conf['versions'], 'version' ) );
        $this->assertSame( 6, $conf['nextVersion'] );
    }

    public function testPublishedIsZeroWithoutAPublishedVersion(): void
    {
        $conf = expWorkflowEditorConfig::build( 'news', array( $this->v( 1, 'draft' ) ), null, array(), array(), array(), array(), array() );
        $this->assertSame( 0, $conf['published'] );
    }

    public function testBuildSendsOwnStateGroupAndBindingStartState(): void
    {
        $rules = array( new expWorkflowBinding( array( 'id' => 4, 'definition' => 'news', 'class' => 'article', 'start_state' => 'editorial:approved' ) ),
                        new expWorkflowBinding( array( 'id' => 5, 'definition' => 'news', 'class' => 'article' ) ) );
        $conf = expWorkflowEditorConfig::build( 'news', array(), array( 'identifier' => 'news', 'state_group' => 'review', 'stages' => array() ), $rules, array(), array(), array(), array() );
        $this->assertSame( 'review', $conf['ownStateGroup'] );
        $this->assertSame( 'editorial:approved', $conf['bindings'][0]['start_state'] );
        $this->assertSame( '', $conf['bindings'][1]['start_state'] );
        $this->assertSame( 'wf_news', expWorkflowEditorConfig::build( 'news', array(), array( 'identifier' => 'news', 'stages' => array() ), array(), array(), array(), array(), array() )['ownStateGroup'] );
        $this->assertSame( '', expWorkflowEditorConfig::build( '', array(), null, array(), array(), array(), array(), array() )['ownStateGroup'] );
    }

    public function testNewDefinitionIsEmpty(): void
    {
        $conf = expWorkflowEditorConfig::build( '', array(), null, array(), array(), array(), array(), array() );
        $this->assertSame( 1, $conf['nextVersion'] );
        $this->assertSame( 0, $conf['version'] );
        $this->assertSame( array(), $conf['definition']['stages'] );
    }

    public function testBuildPassesStateGroupsAndDropsKernelReservedOnes(): void
    {
        $groups = array( array( 'identifier' => 'editorial', 'name' => 'Editorial workflow', 'states' => array( 'approved' => 'Approved' ) ),
                         array( 'identifier' => 'ez_lock', 'name' => 'Lock', 'states' => array( 'locked' => 'Locked' ) ),
                         array( 'identifier' => 'ibexa_lock', 'name' => 'Lock', 'states' => array( 'locked' => 'Locked' ) ) );
        $conf = expWorkflowEditorConfig::build( 'news', array(), null, array(), array(), array(), array(), array(), $groups );
        $this->assertCount( 1, $conf['stateGroups'] );
        $this->assertSame( 'editorial', $conf['stateGroups'][0]['identifier'] );
        $this->assertSame( array(), expWorkflowEditorConfig::build( 'news', array(), null, array(), array(), array(), array(), array() )['stateGroups'] );
        $this->assertSame( array( $groups[0] ), expWorkflowEditorConfig::usableStateGroups( $groups ) );
    }

    public function testBuildCarriesActionSchemasHooksTextAttributesAndLanguages(): void
    {
        $rules = array( new expWorkflowBinding( array( 'id' => 4, 'definition' => 'news', 'class' => 'article' ) ) );
        $attributes = array( 'article' => array(
            array( 'identifier' => 'title', 'name' => 'Title', 'datatype' => 'ezstring' ),
            array( 'identifier' => 'body', 'name' => 'Body', 'datatype' => 'ezxmltext' ),
            array( 'identifier' => 'image', 'name' => 'Image', 'datatype' => 'ezimage' ) ) );
        $actions = array(
            array( 'name' => 'notify', 'label' => 'Notify', 'params' => array( array( 'name' => 'to', 'type' => 'tokens' ) ), 'job' => false ),
            array( 'name' => 'hide', 'label' => 'Hide' ),
            array( 'name' => 'expai.draft', 'label' => 'Draft', 'job' => true ) );
        $conf = expWorkflowEditorConfig::build( 'news', array(), null, $rules, array(), array(), $attributes, $actions, array(),
            array( 'crm', 'chat' ), array( array( 'locale' => 'ger-DE', 'name' => 'Deutsch' ) ) );

        $this->assertSame( array( 'to' ), array_column( $conf['actions'][0]['params'], 'name' ) );
        $this->assertSame( array(), $conf['actions'][1]['params'] );
        $this->assertFalse( $conf['actions'][1]['job'] );
        $this->assertTrue( $conf['actions'][2]['job'] );
        $this->assertSame( array( 'title', 'body' ), array_column( $conf['textAttributes']['article'], 'identifier' ) );
        $this->assertSame( array( 'crm', 'chat' ), $conf['hooks'] );
        $this->assertSame( array( 'ezstring', 'ezxmltext' ), array_column( $conf['textAttributes']['article'], 'datatype' ) );
        $this->assertSame( 'ger-DE', $conf['languages'][0]['locale'] );
    }

    public function testBuildDefaultsForTheNewKeys(): void
    {
        $conf = expWorkflowEditorConfig::build( '', array(), null, array(), array(), array(), array(), array() );
        $this->assertSame( array(), $conf['hooks'] );
        $this->assertSame( array(), $conf['languages'] );
        $this->assertSame( array(), $conf['textAttributes'] );
    }

    /** The binding form offers the classes and sections as choices. */
    public function testClassesAndSectionsForTheBindingForm(): void
    {
        $conf = expWorkflowEditorConfig::build( 'news', array(), null, array(), array(), array(), array(), array(), array(), array(), array(), array(), null, 20,
            array( array( 'identifier' => 'article', 'name' => 'Article' ) ), array( array( 'id' => '3', 'name' => 'Media' ) ) );
        $this->assertSame( array( array( 'identifier' => 'article', 'name' => 'Article' ) ), $conf['classes'] );
        $this->assertSame( array( array( 'id' => 3, 'name' => 'Media' ) ), $conf['sections'] );
        $this->assertSame( array(), expWorkflowEditorConfig::build( 'news', array(), null, array(), array(), array(), array(), array() )['classes'] );
    }

    /** The condition rows need every attribute of the bound classes and the test-to-datatype map. D:add-workflow-condition-transitions/7 */
    public function testBuildCarriesClassAttributesAndConditionTests(): void
    {
        $rules = array( new expWorkflowBinding( array( 'id' => 4, 'definition' => 'news', 'class' => 'article' ) ) );
        $attributes = array( 'article' => array(
            array( 'identifier' => 'title', 'name' => 'Title', 'datatype' => 'ezstring' ),
            array( 'identifier' => 'image', 'name' => 'Image', 'datatype' => 'ezimage' ) ),
            'folder' => array( array( 'identifier' => 'name', 'name' => 'Name', 'datatype' => 'ezstring' ) ) );
        $conf = expWorkflowEditorConfig::build( 'news', array(), null, $rules, array(), array(), $attributes, array() );

        $this->assertSame( array( 'article' ), array_keys( (array) $conf['classAttributes'] ), 'only bound classes' );
        $this->assertSame( array( 'title', 'image' ), array_column( $conf['classAttributes']->article, 'identifier' ) );
        $this->assertSame( array( 'ezstring', 'ezimage' ), array_column( $conf['classAttributes']->article, 'datatype' ) );
        $this->assertSame( expWorkflowCondition::TESTS, $conf['conditionTests']['tests'] );
        $this->assertSame( expWorkflowCondition::MAX_TESTS, $conf['conditionTests']['max'] );
        $this->assertEquals( (object) expWorkflowCondition::DATATYPES, $conf['conditionTests']['datatypes'] );

        $none = expWorkflowEditorConfig::build( 'news', array(), null, array(), array(), array(), array(), array() );
        $this->assertSame( array(), (array) $none['classAttributes'] );
    }
}
