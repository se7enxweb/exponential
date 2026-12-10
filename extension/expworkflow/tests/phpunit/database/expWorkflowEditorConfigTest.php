<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenarios: the editor loads the newest draft, knows the next version, lists the date attributes of a bound
 * class and the registry's actions.
 *
 * @group database
 */
class expWorkflowEditorConfigTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_binding', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
    }

    private function definition( $identifier, $name ): expWorkflowDefinition
    {
        return expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => $identifier, 'name' => $name, 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published' ),
            ),
            'transitions' => array( array( 'id' => 'go', 'from' => 'draft', 'to' => 'live', 'by' => 'person', 'submit' => true ) ),
        ) ) );
    }

    public function testNewestDraftIsChosenAndNextVersionCounted(): void
    {
        $store = new expWorkflowDefinitionStore();
        $store->save( $this->definition( 'edit_news', 'First' ) );
        $store->publish( 'edit_news', 1 );
        $store->save( $this->definition( 'edit_news', 'Second' ) );

        $conf = expWorkflowEditorConfig::forIdentifier( 'edit_news' );

        self::assertSame( 2, $conf['version'] );
        self::assertSame( 'draft', $conf['status'] );
        self::assertSame( 'Second', $conf['definition']['name'] );
        self::assertSame( 3, $conf['nextVersion'] );
        self::assertSame( 'wf_edit_news', $conf['ownStateGroup'] );
    }

    public function testPublishedIsChosenWithoutNewerDraft(): void
    {
        $store = new expWorkflowDefinitionStore();
        $store->save( $this->definition( 'edit_pub', 'Only' ) );
        $store->publish( 'edit_pub', 1 );

        $conf = expWorkflowEditorConfig::forIdentifier( 'edit_pub' );

        self::assertSame( 1, $conf['version'] );
        self::assertSame( 'published', $conf['status'] );
    }

    public function testDateAttributesOfBoundClassAndActions(): void
    {
        $class = null;
        foreach ( eZContentClass::fetchAllClasses( true ) as $candidate )
        {
            foreach ( $candidate->fetchAttributes() as $attribute )
            {
                if ( $attribute->attribute( 'data_type_string' ) === 'ezdatetime' )
                {
                    $class = $candidate;
                    $date = $attribute->attribute( 'identifier' );
                    break 2;
                }
            }
        }
        if ( $class === null )
            self::markTestSkipped( 'The installation has no class with an ezdatetime attribute.' );

        ( new expWorkflowDefinitionStore() )->save( $this->definition( 'edit_dates', 'Dates' ) );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'edit_dates', 'class' => $class->attribute( 'identifier' ) ) ) );

        $conf = expWorkflowEditorConfig::forIdentifier( 'edit_dates' );

        $listed = array_column( $conf['dateAttributes'][$class->attribute( 'identifier' )], 'identifier' );
        self::assertContains( $date, $listed );
        $names = array_column( $conf['actions'], 'name' );
        foreach ( expWorkflowActionRegistry::fromIni()->names() as $name )
            self::assertContains( $name, $names );
        $outward = array_column( $conf['actions'], 'outward', 'name' );
        if ( isset( $outward['webhook'] ) )
            self::assertTrue( $outward['webhook'] );
        foreach ( $outward as $flag )
            self::assertIsBool( $flag );
        self::assertCount( 1, $conf['bindings'] );
        self::assertSame( '', $conf['bindings'][0]['start_state'] );
    }
}
