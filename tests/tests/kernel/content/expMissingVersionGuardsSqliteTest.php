<?php
/**
 * An approval and the view content/removenode when the version they are about is gone or not named. A SQLite file under
 * var/tmp with the kernel schema and the clean data, removed afterwards.
 *
 *  MV-1 an approval whose version was removed, or that names none, ends the publishing for every decision: no error,
 *       the entry of the process is gone, and the published version is as it was
 *  MV-2 the approval of a version that is there goes as before: accepted, and a draft again when it is denied
 *  MV-3 content/removenode without a version, with 0 or with one that is not there answers "not available" and leaves
 *       the locations of the published version alone; with the version being edited it marks the location there
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/classes/migration/expMigrationRunnerEngineChecks.php';

class expMissingVersionGuardsSqliteTest extends PHPUnit\Framework\TestCase
{
    use expMigrationRunnerEngineChecks;

    const PROCESS = 4711;

    /** @var eZSQLite3DB|null */
    private $db;

    /** @var eZUser|null */
    private $previousUser;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->runnerDir() . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->runnerBegin( $this->db );
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, self::runnerRoot() . '/share/db_schema.dba', $messages ),
                           'the kernel schema: ' . implode( '; ', $messages ) );
        $this->assertNotFalse( $this->db->insertFile( self::runnerRoot() . '/kernel/sql/sqlite', 'cleandata.sql', false ), 'kernel/sql/sqlite/cleandata.sql loads' );
        $this->previousUser = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
    }

    protected function tearDown(): void
    {
        unset( $_POST['RemoveNodeID'] );
        if ( $this->previousUser instanceof eZUser )
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        $this->previousUser = null;
        $this->runnerEnd();
        if ( $this->db )
            $this->db->close();
        $this->db = null;
    }

    /** @return eZContentObject a published folder with version 1 and a draft, version 2 */
    private function folder()
    {
        $folder = new ezpObject( 'folder', 2 );
        $folder->name = 'Folder';
        $id = (int)$folder->publish();
        eZContentObject::clearCache();
        eZContentObject::fetch( $id )->createNewVersion();
        eZContentObject::clearCache();
        return eZContentObject::fetch( $id );
    }

    private function versionStatus( $objectID, $version )
    {
        $rows = $this->db->arrayQuery( 'SELECT status FROM ezcontentobject_version WHERE contentobject_id = ' . (int)$objectID . ' AND version = ' . (int)$version );
        return (int)$rows[0]['status'];
    }

    /** The answer of the event for an approval of $version with the decision $decision */
    private function decide( $objectID, $version, $decision )
    {
        $item = eZApproveCollaborationHandler::createApproval( $objectID, $version, 14, array( 14 ) );
        $item->setAttribute( 'data_int3', $decision );
        $item->store();
        $this->db->query( 'DELETE FROM ezapprove_items' );
        $this->db->query( 'INSERT INTO ezapprove_items ( collaboration_id, workflow_process_id ) VALUES ( ' . (int)$item->attribute( 'id' ) . ', ' . self::PROCESS . ' )' );
        return eZWorkflowType::createType( 'event_ezapprove' )->checkApproveCollaboration( new eZWorkflowProcess( array( 'id' => self::PROCESS ) ), null );
    }

    private function waitingEntries()
    {
        return count( $this->db->arrayQuery( 'SELECT * FROM ezapprove_items' ) );
    }

    /** MV-1 */
    public function testAnApprovalWithoutItsVersionEnds()
    {
        $id = (int)$this->folder()->attribute( 'id' );
        foreach ( array( 99, 0 ) as $version )
        {
            foreach ( array( eZApproveCollaborationHandler::STATUS_ACCEPTED, eZApproveCollaborationHandler::STATUS_DENIED,
                             eZApproveCollaborationHandler::STATUS_DEFERRED, 9 ) as $decision )
            {
                $case = "version $version, decision $decision";
                $this->assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->decide( $id, $version, $decision ), $case );
                $this->assertSame( 0, $this->waitingEntries(), $case );
                $this->assertSame( eZContentObjectVersion::STATUS_PUBLISHED, $this->versionStatus( $id, 1 ), $case );
            }
        }
    }

    /** MV-2 */
    public function testAnApprovalOfAVersionThatIsThere()
    {
        $id = (int)$this->folder()->attribute( 'id' );
        $this->db->query( 'UPDATE ezcontentobject_version SET status = ' . eZContentObjectVersion::STATUS_PENDING . " WHERE contentobject_id = $id AND version = 2" );
        $this->assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, $this->decide( $id, 2, eZApproveCollaborationHandler::STATUS_WAITING ) );
        $this->assertSame( 1, $this->waitingEntries() );
        $this->assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->decide( $id, 2, eZApproveCollaborationHandler::STATUS_ACCEPTED ) );
        $this->assertSame( eZContentObjectVersion::STATUS_PENDING, $this->versionStatus( $id, 2 ) );
        $this->assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->decide( $id, 2, eZApproveCollaborationHandler::STATUS_DENIED ) );
        $this->assertSame( 0, $this->waitingEntries() );
        $this->assertSame( eZContentObjectVersion::STATUS_DRAFT, $this->versionStatus( $id, 2 ) );
    }

    /** Whether the location of a version is marked to be removed */
    private function isMarked( $objectID, $version )
    {
        $rows = $this->db->arrayQuery( 'SELECT op_code FROM eznode_assignment WHERE contentobject_id = ' . (int)$objectID . ' AND contentobject_version = ' . (int)$version );
        $this->assertCount( 1, $rows );
        return (int)$rows[0]['op_code'] === eZNodeAssignment::OP_CODE_REMOVE;
    }

    /** MV-3 */
    public function testRemoveNodeNeedsTheVersionBeingEdited()
    {
        $id = (int)$this->folder()->attribute( 'id' );
        $module = new class
        {
            public $errors = array();
            public $redirects = array();

            public function handleError( $code, $type )
            {
                $this->errors[] = $code;
                return array( 'error' => $code );
            }

            public function isCurrentAction( $action )
            {
                return $action === 'ConfirmAssignmentRemove';
            }

            public function redirectToView( $view, $parameters )
            {
                $this->redirects[] = $parameters;
            }
        };
        $_POST['RemoveNodeID'] = '2';
        foreach ( array( null, '', '0', 0, '99' ) as $version )
        {
            $result = \Exponential\View\Kernel\Content\Removenode::main( 'kernel/content/removenode.php',
                array( 'Params' => array( 'Module' => $module, 'ObjectID' => $id, 'EditVersion' => $version, 'EditLanguage' => false, 'NodeID' => 2 ) ) );
            $this->assertSame( array( 'error' => eZError::KERNEL_NOT_AVAILABLE ), $result, var_export( $version, true ) );
            $this->assertFalse( $this->isMarked( $id, 1 ), var_export( $version, true ) );
        }
        $this->assertSame( array(), $module->redirects );
        \Exponential\View\Kernel\Content\Removenode::main( 'kernel/content/removenode.php',
            array( 'Params' => array( 'Module' => $module, 'ObjectID' => $id, 'EditVersion' => '2', 'EditLanguage' => false, 'NodeID' => 2 ) ) );
        $this->assertTrue( $this->isMarked( $id, 2 ), 'the version being edited' );
        $this->assertFalse( $this->isMarked( $id, 1 ), 'the published version' );
        $this->assertCount( 1, $module->redirects );
    }
}
