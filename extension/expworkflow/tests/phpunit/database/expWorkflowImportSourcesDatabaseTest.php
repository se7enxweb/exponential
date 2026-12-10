<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The import runner writing on the throwaway database with the ports of `import`: an ezapprove event is imported
 * without touching its kernel row, and the OWEditorial settings of an extension that is not active are read with its
 * state group. D:add-workflow-webhooks-and-importers/13 D:add-workflow-webhooks-and-importers/14
 *
 * @group database
 */
class expWorkflowImportSourcesDatabaseTest extends expWorkflowDatabaseTestCase
{
    private $dir;

    protected function setUp(): void
    {
        parent::setUp();
        list( , $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        $db = eZDB::instance();
        foreach ( array( 'expwf_binding', 'expwf_definition', 'ezworkflow_event', 'eztrigger' ) as $table )
            $db->query( 'DELETE FROM ' . $table );
        $this->dir = sys_get_temp_dir() . '/expwf-import-runner-' . getmypid();
    }

    protected function tearDown(): void
    {
        @unlink( $this->dir . '/extension/oweditorial/settings/oweditorial.ini.append.php' );
        foreach ( array( '/extension/oweditorial/settings', '/extension/oweditorial', '/extension', '' ) as $dir )
            @rmdir( $this->dir . $dir );
        parent::tearDown();
    }

    /** The runner with the ports of expWorkflowCommand::cmdImport(). */
    private function runner( expWorkflowImporter $importer, array &$lines ): expWorkflowImportRunner
    {
        $store = new expWorkflowDefinitionStore();
        return new expWorkflowImportRunner( $importer, function ( $identifier ) use ( $store )
        {
            $versions = $store->listVersions( $identifier );
            $row = $versions ? $store->fetch( $identifier, (int) $versions[0]['def_version'] ) : null;
            return $row ? json_decode( $row['body'], true ) : null;
        }, function ( $line ) use ( &$lines ) { $lines[] = $line; },
        function ( $identifier, array $body ) use ( $store )
        {
            return $store->save( new expWorkflowDefinition( $body ) );
        },
        function ( array $binding )
        {
            list( , $findings ) = ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( $binding ) );
            if ( $findings )
                throw new RuntimeException( 'binding refused: ' . json_encode( $findings ) );
        } );
    }

    /** Scenario: Approval imported. The approval event row is unchanged after the import; the draft is stored. */
    public function testApprovalEventRowIsUnchangedAfterTheImport(): void
    {
        $db = eZDB::instance();
        $db->query( "INSERT INTO eztrigger ( connect_type, function_name, module_name, name, workflow_id ) VALUES ( 'b', 'publish', 'content', 'pre_publish', 7 )" );
        $db->query( "INSERT INTO ezworkflow_event ( id, version, workflow_id, workflow_type_string, placement, description, data_text1, data_text3 ) VALUES ( 21, 0, 7, 'event_ezapprove', 1, '', '1', '14' )" );
        $before = $db->arrayQuery( 'SELECT * FROM ezworkflow_event ORDER BY id' );

        $lines = array();
        $exit = $this->runner( new expWorkflowEzApproveImporter(), $lines )
            ->write( new expWorkflowKernelImportSource( $db, 'test', $this->dir ), 'test' );

        self::assertNotSame( 1, $exit, implode( "\n", $lines ) );
        self::assertSame( $before, $db->arrayQuery( 'SELECT * FROM ezworkflow_event ORDER BY id' ) );
        $identifier = expWorkflowImportRunner::identifier( 'ezapprove', '21' );
        self::assertNotEmpty( ( new expWorkflowDefinitionStore() )->listVersions( $identifier ), implode( "\n", $lines ) );
        foreach ( $db->arrayQuery( 'SELECT enabled FROM expwf_binding' ) as $row )
            self::assertSame( 0, (int) $row['enabled'] );
    }

    /** Scenario: Source extension removed. The settings file of an inactive OWEditorial directory and its state group are read. */
    public function testOwEditorialSettingsOfAnInactiveExtensionCreateTheDefinition(): void
    {
        self::assertNotContains( 'oweditorial', eZINI::instance( 'site.ini' )->variable( 'ExtensionSettings', 'ActiveExtensions' ) );
        mkdir( $this->dir . '/extension/oweditorial/settings', 0777, true );
        file_put_contents( $this->dir . '/extension/oweditorial/settings/oweditorial.ini.append.php',
            "<?php /* #?ini charset=\"utf-8\"?\n[Workflows]\nWorkflows[]=wf_ow_import\n\n[wf_ow_import]\nFirstState=draft\n"
            . "none[draft]=Create draft\ndraft[review]=Submit for review\nreview[draft]=Back to draft\nreview[published]=Publish\n*/ ?>\n" );
        // Created the way expWorkflowStateSync creates a group: the source reads only the identifiers.
        if ( !eZContentObjectStateGroup::fetchByIdentifier( 'wf_ow_import' ) )
        {
            $group = new eZContentObjectStateGroup();
            $group->setAttribute( 'identifier', 'wf_ow_import' );
            $translation = $group->translationByLocale( self::FIXTURE_LANGUAGE );
            $group->setAttribute( 'default_language_id', (int) $translation->realLanguageID() );
            $translation->setAttribute( 'name', 'OW import' );
            $translation->setAttribute( 'description', '' );
            $group->store();
            foreach ( array( 'none', 'draft', 'review', 'published' ) as $state )
            {
                $group = eZContentObjectStateGroup::fetchByIdentifier( 'wf_ow_import' );
                $new = $group->newState( $state );
                $stateTranslation = $new->translationByLocale( self::FIXTURE_LANGUAGE );
                $new->setAttribute( 'default_language_id', (int) $stateTranslation->realLanguageID() );
                $stateTranslation->setAttribute( 'name', ucfirst( $state ) );
                $stateTranslation->setAttribute( 'description', '' );
                $new->store();
            }
        }

        $lines = array();
        $exit = $this->runner( new expWorkflowOwEditorialImporter(), $lines )
            ->write( new expWorkflowKernelImportSource( eZDB::instance(), 'test', $this->dir ), 'test' );

        self::assertSame( 0, $exit, implode( "\n", $lines ) );
        $store = new expWorkflowDefinitionStore();
        $identifier = expWorkflowImportRunner::identifier( 'oweditorial', 'wf_ow_import' );
        $versions = $store->listVersions( $identifier );
        self::assertNotEmpty( $versions, implode( "\n", $lines ) );
        $body = json_decode( $store->fetch( $identifier, (int) $versions[0]['def_version'] )['body'], true );
        self::assertSame( 'wf_ow_import', $body['state_group'] );
        self::assertSame( array( 'draft', 'review', 'published' ), array_column( $body['stages'], 'id' ) );
    }
}
