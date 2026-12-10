<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The kernel import source on the throwaway database: a publish-before workflow with an approval and a
 * wait-until-date event, an INI file of an extension that is not active. Skipped without the exp_test account.
 * D:add-workflow-webhooks-and-importers/11
 *
 * @group database
 */
class expWorkflowKernelImportSourceTest extends expWorkflowDatabaseTestCase
{
    private $dir;
    private $attribute;

    protected function setUp(): void
    {
        parent::setUp();
        $db = eZDB::instance();
        foreach ( array( 'ezworkflow_event', 'eztrigger', 'ezwaituntildatevalue' ) as $table )
            $db->query( "DELETE FROM $table" );
        $db->query( "INSERT INTO eztrigger ( connect_type, function_name, module_name, name, workflow_id ) VALUES ( 'b', 'publish', 'content', 'pre_publish', 7 )" );
        $db->query( "INSERT INTO ezworkflow_event ( id, version, workflow_id, workflow_type_string, placement, description, data_text1, data_text4 ) VALUES ( 21, 0, 7, 'event_ezapprove', 1, '', '1', '12' )" );
        $db->query( "INSERT INTO ezworkflow_event ( id, version, workflow_id, workflow_type_string, placement, description ) VALUES ( 22, 0, 7, 'event_ezwaituntildate', 2, '' )" );
        $attribute = $db->arrayQuery( "SELECT a.id AS attribute_id, a.identifier AS attribute, a.contentclass_id AS class_id FROM ezcontentclass_attribute a WHERE a.version = 0 LIMIT 1" );
        self::assertNotEmpty( $attribute, 'the saved schema has a class attribute' );
        $this->attribute = $attribute[0];
        $db->query( 'INSERT INTO ezwaituntildatevalue ( contentclass_attribute_id, contentclass_id, workflow_event_id, workflow_event_version ) VALUES ( '
            . (int) $this->attribute['attribute_id'] . ', ' . (int) $this->attribute['class_id'] . ', 22, 0 )' );

        $this->dir = sys_get_temp_dir() . '/expwf-kernel-source-' . getmypid();
        mkdir( $this->dir . '/extension/gone/settings', 0777, true );
        file_put_contents( $this->dir . '/extension/gone/settings/gone.ini.append.php', "<?php /* #?ini charset=\"utf-8\"?\n[Settings]\nKey=extension\nOnly=1\n*/ ?>\n" );
        mkdir( $this->dir . '/settings/override', 0777, true );
        file_put_contents( $this->dir . '/settings/override/gone.ini.append.php', "<?php /* #?ini charset=\"utf-8\"?\n[Settings]\nKey=override\n*/ ?>\n" );
    }

    protected function tearDown(): void
    {
        foreach ( array( '/extension/gone/settings/gone.ini.append.php', '/settings/override/gone.ini.append.php' ) as $file )
            @unlink( $this->dir . $file );
        foreach ( array( '/extension/gone/settings', '/extension/gone', '/extension', '/settings/override', '/settings', '' ) as $dir )
            @rmdir( $this->dir . $dir );
        parent::tearDown();
    }

    public function testEventsAndWaitUntilDateRows(): void
    {
        $source = new expWorkflowKernelImportSource( eZDB::instance(), 'lernapp', $this->dir );
        $events = $source->events();
        $this->assertSame( array( 'event_ezapprove', 'event_ezwaituntildate' ), array_column( $events, 'type' ) );
        $this->assertSame( array( 7, 7 ), array_column( $events, 'workflow' ) );
        $rows = $source->rows( 'wait_until_date' );
        $this->assertCount( 1, $rows );
        $this->assertSame( '22', (string) $rows[0]['workflow_event_id'] );
        $this->assertSame( $this->attribute['attribute'], $rows[0]['attribute'] );
        $this->assertSame( array(), $source->rows( 'nothing' ) );
    }

    public function testIniOfAnInactiveExtensionIsReadAndOverrideWins(): void
    {
        $this->assertNotContains( 'gone', eZINI::instance( 'site.ini' )->variable( 'ExtensionSettings', 'ActiveExtensions' ) );
        $source = new expWorkflowKernelImportSource( eZDB::instance(), 'lernapp', $this->dir );
        $this->assertSame( array( 'Settings' => array( 'Key' => 'override', 'Only' => '1' ) ), $source->iniFile( 'settings/gone.ini' ) );
        $this->assertSame( array(), $source->iniFile( 'settings/absent.ini' ) );
    }
}
