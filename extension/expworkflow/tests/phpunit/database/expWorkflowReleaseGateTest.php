<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The publish gate and pages in preparation, against the throwaway database and through the kernel's operations:
 * publications below a hidden page whose object carries the remote id prefix `expai-page-` and its proof (the site data
 * row expai writes) pass the gate, the show operation of that page (content/hide, trigger pre_hide) is held until a
 * reviewer accepts, a rejected release leaves the tree hidden. The gate is installed by expWorkflowGateInstaller in
 * both triggers.
 *
 * @group database
 */
class expWorkflowReleaseGateTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    /** @var int node of the folder the workflow is bound to (subtree) */
    private $site = 0;

    /** @var int a hidden folder below the site without the prefix */
    private $plainHidden = 0;

    private $settings = array();

    /** @var array node id => hidden, as raised by the kernel event content/hide */
    private $shown = array();

    private $listener = null;

    protected function setUp(): void
    {
        parent::setUp();
        list( , $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_definition', 'expwf_binding', 'ezworkflow_event', 'ezworkflow',
                         'ezworkflow_group_link', 'eztrigger', 'ezworkflow_process', 'ezoperation_memento' ) as $table )
            eZDB::instance()->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN );

        $ini = eZINI::instance( 'expworkflow.ini' );
        foreach ( array( 'PassHiddenPreparation', 'ReviewRelease' ) as $name )
            $this->settings[$name] = $ini->hasVariable( 'PublishGate', $name ) ? $ini->variable( 'PublishGate', $name ) : null;
        $this->setting( 'PassHiddenPreparation', 'enabled' );
        $this->setting( 'ReviewRelease', 'enabled' );

        // fixtures before the gate is installed: they are published without it
        list( , $site ) = $this->newObject( 2, 'Site' );
        $this->site = (int) $site->attribute( 'main_node_id' );
        list( , $plain ) = $this->newObject( $this->site, 'Hidden without prefix', '', true );
        $this->plainHidden = (int) $plain->attribute( 'main_node_id' );
        self::assertSame( array( 1, 1 ), $this->visibility( $this->plainHidden ) );

        $this->installWorkflow( $site->mainNode()->attribute( 'path_string' ) );
        self::assertNotSame( expWorkflowGateInstallerLogic::ACTION_NONE, expWorkflowGateInstaller::install( self::ADMIN ) );
        self::assertSame( expWorkflowGateInstallerLogic::ACTION_CREATE, expWorkflowGateInstaller::installRelease( self::ADMIN ) );

        $this->shown = array();
        $this->listener = ezpEvent::getInstance()->attach( 'content/hide', function ( $nodeId, $hidden ) {
            $this->shown[] = array( (int) $nodeId, (bool) $hidden );
        } );
    }

    protected function tearDown(): void
    {
        if ( $this->listener !== null )
            ezpEvent::getInstance()->detach( 'content/hide', $this->listener );
        $ini = eZINI::instance( 'expworkflow.ini' );
        foreach ( $this->settings as $name => $value )
        {
            if ( $value === null )
                $ini->removeSetting( 'PublishGate', $name );
            else
                $ini->setVariable( 'PublishGate', $name, $value );
        }
        parent::tearDown();
    }

    private function setting( $name, $value )
    {
        eZINI::instance( 'expworkflow.ini' )->setVariable( 'PublishGate', $name, $value );
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_release', 'name' => 'Release', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ), array( 'id' => 'review', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'comment' => 'optional' ),
            ),
        ) );
    }

    /** Publishes the definition and binds it to the subtree of the site. */
    private function installWorkflow( $subtree )
    {
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_release', 1, 'published', 'Release', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'expwf_release', 'subtree' => $subtree ) ) );
    }

    /**
     * A new folder published through the kernel's publish operation (and so through the gate, once installed).
     * @return array operation status, object
     */
    private function newObject( $parentNodeId, $name, $remoteId = '', $hidden = false, $proof = true )
    {
        $object = eZContentClass::fetchByIdentifier( 'folder' )->instantiate( self::ADMIN, 1 );
        if ( $remoteId !== '' )
        {
            $object->setAttribute( 'remote_id', $remoteId );
            $object->store();
            // the row expai writes with a page it creates
            if ( $proof )
                eZSiteData::createNew( expWorkflowPreparation::PROOF_PREFIX . (int) $object->attribute( 'id' ), $remoteId );
        }
        $objectId = (int) $object->attribute( 'id' );
        eZNodeAssignment::create( array( 'contentobject_id' => $objectId, 'contentobject_version' => 1, 'parent_node' => (int) $parentNodeId,
                                         'is_main' => 1, 'is_hidden' => $hidden ? 1 : 0 ) )->store();
        $dataMap = $object->version( 1 )->dataMap();
        $dataMap['name']->fromString( $name );
        $dataMap['name']->store();
        $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectId, 'version' => 1 ) );
        eZContentObject::clearCache( array( $objectId ) );
        return array( (int) ( $result['status'] ?? 0 ), eZContentObject::fetch( $objectId ) );
    }

    /** A hidden page in preparation below the site, published through the gate. */
    private function page( $name = 'Landing page' ): eZContentObject
    {
        list( , $page ) = $this->newObject( $this->site, $name, 'expai-page-' . bin2hex( random_bytes( 6 ) ), true );
        self::assertSame( eZContentObject::STATUS_PUBLISHED, (int) $page->attribute( 'status' ), 'the page in preparation passes the gate' );
        return $page;
    }

    /** @return array is_hidden, is_invisible of the node as stored now */
    private function visibility( $nodeId )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT is_hidden, is_invisible FROM ezcontentobject_tree WHERE node_id = ' . (int) $nodeId );
        return $rows ? array( (int) $rows[0]['is_hidden'], (int) $rows[0]['is_invisible'] ) : array();
    }

    /** Shows (or hides) the node through the kernel's hide operation, as the administration interface does. */
    private function toggle( $nodeId )
    {
        self::assertTrue( eZOperationHandler::operationIsAvailable( 'content_hide' ), 'expworkflow makes content_hide an operation with triggers' );
        $result = eZOperationHandler::execute( 'content', 'hide', array( 'node_id' => (int) $nodeId ), null, true );
        return (int) ( $result['status'] ?? 0 );
    }

    /** The kernel's workflow cron part, run once. */
    private function cron()
    {
        $cli = eZCLI::instance();
        $quiet = $cli->isQuiet();
        $cli->setIsQuiet( true );
        try
        {
            \Exponential\Cronjob\Kernel\Workflow::create()->run( array( 'cli' => $cli, 'isQuiet' => true ) );
        }
        finally
        {
            $cli->setIsQuiet( $quiet );
        }
    }

    private function running( eZContentObject $object )
    {
        return ( new expWorkflowDbInstanceRepository() )->runningForVersion( (int) $object->attribute( 'id' ), (int) $object->attribute( 'current_version' ) );
    }

    private function fire( expWorkflowInstance $instance, $transition, $comment = '' )
    {
        $engine = new expWorkflowEngine( new expWorkflowDbInstanceRepository(), new expWorkflowKernelStageEffects() );
        $fired = $engine->fire( $instance, $this->definition(), $transition, 'person', array( 'gate' => true, 'userId' => self::ADMIN, 'comment' => $comment ) );
        self::assertTrue( $fired->ok, (string) $fired->reason );
    }

    private function processCount()
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS n FROM ezworkflow_process' );
        return (int) $rows[0]['n'];
    }

    private function instanceCount( eZContentObject $object )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS n FROM expwf_instance WHERE object_id = ' . (int) $object->attribute( 'id' ) );
        return (int) $rows[0]['n'];
    }

    /** A publication below the page and the page itself pass; nothing starts. */
    public function testPublicationBelowAHiddenPageInPreparationPasses(): void
    {
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ) );
        list( , $faq ) = $this->newObject( $pageNode, 'FAQ' );
        list( , $entry ) = $this->newObject( (int) $faq->attribute( 'main_node_id' ), 'Question 1' );

        foreach ( array( $page, $faq, $entry ) as $object )
        {
            self::assertSame( eZContentObject::STATUS_PUBLISHED, (int) $object->attribute( 'status' ) );
            self::assertSame( 0, $this->instanceCount( $object ) );
        }
        self::assertSame( array( 0, 1 ), $this->visibility( (int) $entry->attribute( 'main_node_id' ) ) );
        self::assertSame( array( 0, 1 ), $this->visibility( (int) $faq->attribute( 'main_node_id' ) ) );
    }

    /** A second version of an object below the page (a translation, a correction) passes as well. */
    public function testANewVersionBelowThePagePasses(): void
    {
        $page = $this->page();
        list( , $faq ) = $this->newObject( (int) $page->attribute( 'main_node_id' ), 'FAQ' );
        $version = $faq->createNewVersion();
        $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => (int) $faq->attribute( 'id' ), 'version' => (int) $version->attribute( 'version' ) ) );
        self::assertSame( eZModuleOperationInfo::STATUS_CONTINUE, (int) $result['status'] );
        eZContentObject::clearCache( array( (int) $faq->attribute( 'id' ) ) );
        self::assertSame( (int) $version->attribute( 'version' ), (int) eZContentObject::fetch( (int) $faq->attribute( 'id' ) )->attribute( 'current_version' ) );
        self::assertSame( 0, $this->instanceCount( $faq ) );
    }

    /** PassHiddenPreparation disabled: the same publication is gated. */
    public function testWithoutPassHiddenPreparationThePublicationIsGated(): void
    {
        $page = $this->page();
        $this->setting( 'PassHiddenPreparation', 'disabled' );
        list( , $faq ) = $this->newObject( (int) $page->attribute( 'main_node_id' ), 'FAQ' );

        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) $faq->attribute( 'status' ) );
        $instance = ( new expWorkflowDbInstanceRepository() )->runningForVersion( (int) $faq->attribute( 'id' ), 1 );
        self::assertNotNull( $instance );
        self::assertSame( 'review', $instance->stage );
    }

    /** Without ReviewRelease the release would not be reviewed, so nothing passes either. */
    public function testWithoutReviewReleaseThePublicationIsGated(): void
    {
        $page = $this->page();
        $this->setting( 'ReviewRelease', 'disabled' );
        list( , $faq ) = $this->newObject( (int) $page->attribute( 'main_node_id' ), 'FAQ' );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) $faq->attribute( 'status' ) );
        self::assertSame( 1, $this->instanceCount( $faq ) );
    }

    /** Without the gate in the content/hide/before workflow nothing passes. */
    public function testWithoutTheReleaseGateThePublicationIsGated(): void
    {
        $page = $this->page();
        eZDB::instance()->query( "DELETE FROM eztrigger WHERE function_name = 'hide'" );
        list( , $faq ) = $this->newObject( (int) $page->attribute( 'main_node_id' ), 'FAQ' );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) $faq->attribute( 'status' ) );
        self::assertSame( 1, $this->instanceCount( $faq ) );
    }

    /** A hidden node without the prefix is no page in preparation. */
    public function testPublicationBelowAHiddenNodeWithoutThePrefixIsGated(): void
    {
        list( , $child ) = $this->newObject( $this->plainHidden, 'Below a plain hidden folder' );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) $child->attribute( 'status' ) );
        $instance = ( new expWorkflowDbInstanceRepository() )->runningForVersion( (int) $child->attribute( 'id' ), 1 );
        self::assertNotNull( $instance );
        self::assertSame( 'review', $instance->stage );
    }

    /** The prefix alone (set through a service, an import, a tool) is no page in preparation: no pass, no held release. */
    public function testThePrefixWithoutItsProofIsGated(): void
    {
        list( , $forged ) = $this->newObject( $this->site, 'Forged page', 'expai-page-' . bin2hex( random_bytes( 6 ) ), true, false );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) $forged->attribute( 'status' ), 'the page itself is gated' );

        // published with the proof, then the proof holds no page remote id: neither counts
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        $proof = eZSiteData::fetchByName( expWorkflowPreparation::PROOF_PREFIX . (int) $page->attribute( 'id' ) );
        $proof->setAttribute( 'value', 'other' );
        $proof->store();
        self::assertFalse( expWorkflowPreparation::isHeldRelease( eZContentObjectTreeNode::fetch( $pageNode ) ) );
        list( , $child ) = $this->newObject( $pageNode, 'Below a page without its proof' );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) $child->attribute( 'status' ) );
        self::assertSame( 1, $this->instanceCount( $child ) );
    }

    /** Changing the remote id of a page in preparation does not free it from the review of its release. */
    public function testChangingTheRemoteIdKeepsTheReleaseHeld(): void
    {
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        $page->setAttribute( 'remote_id', 'changed-' . bin2hex( random_bytes( 6 ) ) );
        $page->store();
        self::assertTrue( expWorkflowPreparation::isHeldRelease( eZContentObjectTreeNode::fetch( $pageNode ) ) );
        list( , $child ) = $this->newObject( $pageNode, 'Below a changed page' );
        self::assertSame( eZContentObject::STATUS_PUBLISHED, (int) $child->attribute( 'status' ), 'it still passes below the page' );
        $child = eZContentObject::fetch( (int) $child->attribute( 'id' ) );
        $other = $this->newObject( $this->site, 'Visible target' )[1];
        $id = ezpEvent::getInstance()->attach( 'content/relocate', array( 'expWorkflowPreparation', 'mayRelocate' ) );
        try
        {
            self::assertFalse( eZContentObjectTreeNodeOperations::move( (int) $child->attribute( 'main_node_id' ), (int) $other->attribute( 'main_node_id' ) ),
                'content does not leave the page before its release' );
        }
        finally
        {
            ezpEvent::getInstance()->detach( 'content/relocate', $id );
        }
    }

    /** The workflow action unhide does not go around the reviewed release; hide still works. */
    public function testTheUnhideActionLeavesAPageInPreparationHidden(): void
    {
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        $instance = new expWorkflowInstance();
        $instance->objectId = (int) $page->attribute( 'id' );
        ( new expWorkflowUnhideAction() )->run( $instance, array() );
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ) );
        self::assertSame( array(), $this->shown );

        // the fixture hidden before the gate was installed (a new one would wait in the gate, without a node)
        $plainNode = $this->plainHidden;
        $instance->objectId = (int) eZContentObjectTreeNode::fetch( $plainNode )->attribute( 'contentobject_id' );
        ( new expWorkflowUnhideAction() )->run( $instance, array() );
        self::assertSame( array( 0, 0 ), $this->visibility( $plainNode ) );
        self::assertSame( array( array( $plainNode, false ) ), $this->shown, 'the action raises content/hide as the operation does' );
    }

    /** The edit form and the content job reveal ask content/show: a page in preparation stays hidden, other nodes are shown. */
    public function testTheShowFilterKeepsAPageInPreparationHidden(): void
    {
        $listeners = (array) eZINI::fetchFromFile( 'extension/expworkflow/settings/site.ini.append.php' )->variable( 'Event', 'Listeners' );
        self::assertContains( 'content/show@expWorkflowPreparation::mayShow', $listeners );

        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        self::assertFalse( expWorkflowPreparation::mayShow( true, eZContentObjectTreeNode::fetch( $pageNode ) ) );
        self::assertTrue( expWorkflowPreparation::mayShow( true, eZContentObjectTreeNode::fetch( $this->plainHidden ) ) );
        self::assertFalse( expWorkflowPreparation::mayShow( false, eZContentObjectTreeNode::fetch( $this->plainHidden ) ), 'a refusal stands' );

        $id = ezpEvent::getInstance()->attach( 'content/show', array( 'expWorkflowPreparation', 'mayShow' ) );
        try
        {
            $type = new expContentJobRevealSubtree();
            $step = new ReflectionMethod( $type, 'mainStep' );
            $cp = array( 'changed' => 0 );
            $args = array( new expContentJob( array( 'params' => array( 'node_id' => $pageNode ) ) ), &$cp );
            try
            {
                $step->invokeArgs( $type, $args );
                self::fail( 'the reveal job showed a page in preparation' );
            }
            catch ( expContentJobException $e )
            {
            }
            self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ) );
            self::assertSame( array(), $this->shown );

            $this->setting( 'ReviewRelease', 'disabled' );
            self::assertTrue( expWorkflowPreparation::mayShow( true, eZContentObjectTreeNode::fetch( $pageNode ) ), 'no review, nothing held' );
        }
        finally
        {
            ezpEvent::getInstance()->detach( 'content/show', $id );
        }
    }

    /** The prefix on a visible page does not open the gate. */
    public function testPublicationBelowAVisiblePageWithThePrefixIsGated(): void
    {
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        eZContentOperationCollection::changeHideStatus( $pageNode );
        self::assertSame( array( 0, 0 ), $this->visibility( $pageNode ) );
        list( , $child ) = $this->newObject( $pageNode, 'Below the released page' );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) $child->attribute( 'status' ) );
        self::assertSame( 1, $this->instanceCount( $child ) );
    }

    /** A new object below the page with a second, visible location is gated: one location is enough to show it. */
    public function testASecondVisibleLocationIsGated(): void
    {
        $page = $this->page();
        $object = eZContentClass::fetchByIdentifier( 'folder' )->instantiate( self::ADMIN, 1 );
        $objectId = (int) $object->attribute( 'id' );
        eZNodeAssignment::create( array( 'contentobject_id' => $objectId, 'contentobject_version' => 1,
                                         'parent_node' => (int) $page->attribute( 'main_node_id' ), 'is_main' => 1 ) )->store();
        eZNodeAssignment::create( array( 'contentobject_id' => $objectId, 'contentobject_version' => 1, 'parent_node' => $this->site, 'is_main' => 0 ) )->store();
        $dataMap = $object->version( 1 )->dataMap();
        $dataMap['name']->fromString( 'Two places' );
        $dataMap['name']->store();
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectId, 'version' => 1 ) );
        eZContentObject::clearCache( array( $objectId ) );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) eZContentObject::fetch( $objectId )->attribute( 'status' ) );
    }

    /** Scenario: Release reviewed by expworkflow — held, then accepted: the tree is shown and the kernel event raised. */
    public function testReleaseIsHeldUntilTheReviewerAccepts(): void
    {
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        list( , $faq ) = $this->newObject( $pageNode, 'FAQ' );
        $faqNode = (int) $faq->attribute( 'main_node_id' );

        $status = $this->toggle( $pageNode );
        self::assertContains( $status, array( eZModuleOperationInfo::STATUS_HALTED, eZModuleOperationInfo::STATUS_QUEUED, eZModuleOperationInfo::STATUS_REPEAT ) );
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ) );
        self::assertSame( array( 0, 1 ), $this->visibility( $faqNode ) );
        self::assertSame( array(), $this->shown );
        $instance = $this->running( $page );
        self::assertNotNull( $instance, 'the release starts the workflow for the published version of the page' );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( eZContentObjectVersion::STATUS_PUBLISHED,
            (int) eZContentObjectVersion::fetchVersion( (int) $page->attribute( 'current_version' ), (int) $page->attribute( 'id' ) )->attribute( 'status' ) );

        $this->cron();
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ), 'still waiting for the reviewer' );

        $this->fire( $instance, 'approve' );
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ), 'shown by the cron run, not by the vote' );
        $this->cron();
        self::assertSame( array( 0, 0 ), $this->visibility( $pageNode ) );
        self::assertSame( array( 0, 0 ), $this->visibility( $faqNode ) );
        self::assertSame( array( array( $pageNode, false ) ), $this->shown, 'content/hide (node, shown) lets explayouts publish the layout' );
        self::assertSame( 0, $this->processCount() );
        self::assertSame( eZContentObjectVersion::STATUS_PUBLISHED,
            (int) eZContentObjectVersion::fetchVersion( (int) $page->attribute( 'current_version' ), (int) $page->attribute( 'id' ) )->attribute( 'status' ) );
    }

    /** A second release while the first waits resumes the stored operation: no second process, no second instance. */
    public function testASecondReleaseWhileHeldStartsNothingNew(): void
    {
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        // halted: expAiPublisher::release() reports the state pending
        self::assertSame( eZModuleOperationInfo::STATUS_HALTED, $this->toggle( $pageNode ) );
        self::assertSame( 1, $this->processCount() );
        self::assertSame( 1, $this->instanceCount( $page ) );

        self::assertSame( eZModuleOperationInfo::STATUS_HALTED, $this->toggle( $pageNode ) );
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ), 'the toggle did not hide or show anything' );
        self::assertSame( 1, $this->processCount() );
        self::assertSame( 1, $this->instanceCount( $page ) );
        self::assertSame( 'review', $this->running( $page )->stage );

        $this->fire( $this->running( $page ), 'approve' );
        $this->cron();
        self::assertSame( array( 0, 0 ), $this->visibility( $pageNode ) );
        self::assertSame( array( array( $pageNode, false ) ), $this->shown );
    }

    /** Scenario: Release rejected — the tree stays hidden, the page stays published and editable, a new release is reviewed again. */
    public function testRejectedReleaseLeavesTheTreeHiddenAndCanBeRepeated(): void
    {
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        list( , $faq ) = $this->newObject( $pageNode, 'FAQ' );
        $this->toggle( $pageNode );
        $instance = $this->running( $page );
        $this->fire( $instance, 'send_back', 'The FAQ needs sources' );
        $this->cron();

        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ) );
        self::assertSame( array( 0, 1 ), $this->visibility( (int) $faq->attribute( 'main_node_id' ) ) );
        self::assertSame( array(), $this->shown );
        self::assertSame( 0, $this->processCount(), 'the held operation is dropped' );
        self::assertSame( eZContentObjectVersion::STATUS_PUBLISHED,
            (int) eZContentObjectVersion::fetchVersion( (int) $page->attribute( 'current_version' ), (int) $page->attribute( 'id' ) )->attribute( 'status' ),
            'the published version of the page is not set back to draft' );
        $history = ( new expWorkflowDbInstanceRepository() )->history( $instance->id );
        self::assertContains( 'The FAQ needs sources', array_map( static function ( $h ) { return (string) $h->note; }, $history ) );

        // the editor changes the tree: still passes below the hidden page
        list( , $entry ) = $this->newObject( (int) $faq->attribute( 'main_node_id' ), 'Question with source' );
        self::assertSame( eZContentObject::STATUS_PUBLISHED, (int) $entry->attribute( 'status' ) );

        // and releases again: reviewed again
        $this->toggle( $pageNode );
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ) );
        self::assertSame( 'review', $this->running( $page )->stage );
        $this->fire( $this->running( $page ), 'approve' );
        $this->cron();
        self::assertSame( array( 0, 0 ), $this->visibility( $pageNode ) );
        self::assertSame( array( 0, 0 ), $this->visibility( (int) $entry->attribute( 'main_node_id' ) ) );
    }

    /** A page hidden again after its release is reviewed again when shown: the earlier acceptance does not count. */
    public function testShowingAgainAfterAnAcceptedReleaseIsReviewedAgain(): void
    {
        $page = $this->page();
        $pageNode = (int) $page->attribute( 'main_node_id' );
        $this->toggle( $pageNode );
        $this->fire( $this->running( $page ), 'approve' );
        $this->cron();
        self::assertSame( array( 0, 0 ), $this->visibility( $pageNode ) );

        self::assertSame( eZModuleOperationInfo::STATUS_CONTINUE, $this->toggle( $pageNode ), 'hiding is not reviewed' );
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ) );
        $this->toggle( $pageNode );
        self::assertSame( array( 1, 1 ), $this->visibility( $pageNode ) );
        self::assertSame( 'review', $this->running( $page )->stage );
    }

    /** Showing a hidden node without the prefix is not held; neither is any show with ReviewRelease disabled. */
    public function testOtherShowsAreNotHeld(): void
    {
        self::assertSame( eZModuleOperationInfo::STATUS_CONTINUE, $this->toggle( $this->plainHidden ) );
        self::assertSame( array( 0, 0 ), $this->visibility( $this->plainHidden ) );

        $page = $this->page();
        $this->setting( 'ReviewRelease', 'disabled' );
        self::assertSame( eZModuleOperationInfo::STATUS_CONTINUE, $this->toggle( (int) $page->attribute( 'main_node_id' ) ) );
        self::assertSame( array( 0, 0 ), $this->visibility( (int) $page->attribute( 'main_node_id' ) ) );
        self::assertSame( 0, $this->instanceCount( $page ) );
    }

    /** No workflow bound to the page: the release is not held. */
    public function testReleaseWithoutABoundWorkflowIsNotHeld(): void
    {
        $page = $this->page();
        eZDB::instance()->query( 'DELETE FROM expwf_binding' );
        self::assertSame( eZModuleOperationInfo::STATUS_CONTINUE, $this->toggle( (int) $page->attribute( 'main_node_id' ) ) );
        self::assertSame( array( 0, 0 ), $this->visibility( (int) $page->attribute( 'main_node_id' ) ) );
    }
}
