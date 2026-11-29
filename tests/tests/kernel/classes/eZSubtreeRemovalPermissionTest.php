<?php
/**
 * File containing the eZSubtreeRemovalPermissionTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * Tests of the permission checks around removing subtrees:
 * - testChildCountIgnoresReadLimitation
 * - testRealRunSkipsEntryTheRemovePolicyDoesNotCover
 * - testRealRunRemovesSubtreeThePolicyCovers
 * - testUnlimitedRemovePolicyRemovesAnySubtree
 * - testRemovalTakesChildrenTheSiteaccessDoesNotShow
 * - testSoleNodeCountCoversOnlyTheSubtree
 * - testTrashDecisionFollowsWhatLosesItsLastLocation
 * - testReverseRelatedCountSkipsStaleNodeIds
 * - testConfirmedRemovalViewRefusesAndShowsConfirmation
 * - testLocationRemovalViewShowsConfirmationForUnreadableChildren
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZSubtreeRemovalPermissionTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var eZUser|null the user to restore in tearDown() */
    private $previousUser;

    public function setUp(): void
    {
        parent::setUp();
        eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        $this->previousUser = null;
    }

    public function tearDown(): void
    {
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        eZContentLanguage::setCronjobMode( false );
        eZContentLanguage::clearPrioritizedLanguages();
        ezpINIHelper::restoreINISettings();
        parent::tearDown();
    }

    /**
     * The count shown before a removal covers every node the removal deletes, not only
     * those the current user may read, and not only those shown in the prioritized languages.
     */
    public function testChildCountIgnoresReadLimitation()
    {
        $folderClassID = (int)eZContentClass::fetchByIdentifier( 'folder' )->attribute( 'id' );
        eZContentLanguage::addLanguage( 'nor-NO' );

        $o = $this->folder( 2, 'Original' );
        $b = $this->folder( 2, 'Branch' );
        $lNode = $o->addNode( (int)$b->attribute( 'main_node_id' ) );
        $lNodeID = (int)$lNode->attribute( 'node_id' );
        $this->article( $lNodeID, 'Visible article' );
        $hidden = $this->folder( $lNodeID, 'Hidden folder' );
        eZContentObjectTreeNode::hideSubTree( eZContentObjectTreeNode::fetch( (int)$hidden->attribute( 'main_node_id' ) ) );
        $untranslated = new ezpObject( 'article', $lNodeID, 14, 1, 'nor-NO' );
        $untranslated->title = 'Nur norwegisch';
        $untranslated->publish();

        $this->loginWithPolicies( 'Reader', array(
            array( 'content', 'read', array( 'Class' => array( $folderClassID ) ) ),
            array( 'content', 'remove' ),
        ) );
        ezpINIHelper::setINISetting( 'site.ini', 'RegionalSettings', 'ShowUntranslatedObjects', 'disabled' );
        eZContentLanguage::setPrioritizedLanguages( array( 'eng-GB' ) );

        $node = eZContentObjectTreeNode::fetch( $lNodeID );
        $info = eZContentObjectTreeNode::subtreeRemovalInformation( array( $lNodeID ) );

        $this->assertSame( 3, $info['total_child_count'] );
        $this->assertSame( 3, $info['delete_list'][0]['child_count'] );
        $this->assertSame( 3, $node->subtreeTotalNodeCount() );
    }

    /**
     * A confirmed removal applies a limited remove policy to every node below the entry, as the
     * confirmation page does: an entry the policy does not cover is skipped, the others are removed.
     */
    public function testRealRunSkipsEntryTheRemovePolicyDoesNotCover()
    {
        $folderClassID = (int)eZContentClass::fetchByIdentifier( 'folder' )->attribute( 'id' );
        $f = $this->folder( 2, 'Folder with article' );
        $a = $this->article( (int)$f->attribute( 'main_node_id' ), 'Article' );
        $g = $this->folder( 2, 'Folder with folder' );
        $this->folder( (int)$g->attribute( 'main_node_id' ), 'Inner folder' );
        $fNodeID = (int)$f->attribute( 'main_node_id' );
        $aNodeID = (int)$a->attribute( 'main_node_id' );
        $gNodeID = (int)$g->attribute( 'main_node_id' );

        $this->loginWithPolicies( 'Folder remover', array(
            array( 'content', 'read' ),
            array( 'content', 'remove', array( 'Class' => array( $folderClassID ) ) ),
        ) );

        $this->assertTrue( eZContentObjectTreeNode::removeSubtrees( array( $fNodeID, $gNodeID ), true ) );
        $this->assertTrue( $this->hasNode( $fNodeID ) );
        $this->assertTrue( $this->hasNode( $aNodeID ) );
        $this->assertFalse( $this->inTrash( (int)$f->attribute( 'id' ) ) );
        $this->assertFalse( $this->hasNode( $gNodeID ) );

        $this->assertTrue( eZContentObjectTreeNode::removeSubtrees( array( $fNodeID, $aNodeID ), true ) );
        $this->assertTrue( $this->hasNode( $fNodeID ) );
        $this->assertTrue( $this->hasNode( $aNodeID ) );

        $this->loginWithPolicies( 'Section remover', array(
            array( 'content', 'read' ),
            array( 'content', 'remove', array( 'Section' => array( 1 ) ) ),
        ) );
        eZContentObjectTreeNode::assignSectionToSubTree( $aNodeID, 3 );
        eZContentObjectTreeNode::removeSubtrees( array( $fNodeID ), true );
        $this->assertTrue( $this->hasNode( $fNodeID ) );
        $this->assertTrue( $this->hasNode( $aNodeID ) );

        eZContentObjectTreeNode::assignSectionToSubTree( $aNodeID, 1 );
        eZContentObjectTreeNode::removeSubtrees( array( $fNodeID ), true );
        $this->assertFalse( $this->hasNode( $fNodeID ) );
        $this->assertFalse( $this->hasNode( $aNodeID ) );
    }

    /**
     * An entry whose whole subtree the remove policy covers is removed and moved to the trash.
     */
    public function testRealRunRemovesSubtreeThePolicyCovers()
    {
        $folderClassID = (int)eZContentClass::fetchByIdentifier( 'folder' )->attribute( 'id' );
        $g = $this->folder( 2, 'Folder with folder' );
        $this->folder( (int)$g->attribute( 'main_node_id' ), 'Inner folder' );
        $gNodeID = (int)$g->attribute( 'main_node_id' );

        $this->loginWithPolicies( 'Folder remover', array(
            array( 'content', 'read' ),
            array( 'content', 'remove', array( 'Class' => array( $folderClassID ) ) ),
        ) );

        $this->assertTrue( eZContentObjectTreeNode::removeSubtrees( array( $gNodeID ), true ) );
        $this->assertFalse( $this->hasNode( $gNodeID ) );
        $this->assertTrue( $this->inTrash( (int)$g->attribute( 'id' ) ) );
    }

    /**
     * An unlimited remove policy removes any subtree.
     */
    public function testUnlimitedRemovePolicyRemovesAnySubtree()
    {
        $f = $this->folder( 2, 'Folder with article' );
        $a = $this->article( (int)$f->attribute( 'main_node_id' ), 'Article' );
        $fNodeID = (int)$f->attribute( 'main_node_id' );
        $aNodeID = (int)$a->attribute( 'main_node_id' );

        $this->loginWithPolicies( 'Remover', array(
            array( 'content', 'read' ),
            array( 'content', 'remove' ),
        ) );

        $this->assertTrue( eZContentObjectTreeNode::removeSubtrees( array( $fNodeID ), true ) );
        $this->assertFalse( $this->hasNode( $fNodeID ) );
        $this->assertFalse( $this->hasNode( $aNodeID ) );
    }

    /**
     * A removal finds every child below the entry, also those not translated into the languages
     * the siteaccess shows, and leaves the language settings of the caller as they were.
     */
    public function testRemovalTakesChildrenTheSiteaccessDoesNotShow()
    {
        $folderClassID = (int)eZContentClass::fetchByIdentifier( 'folder' )->attribute( 'id' );
        $articleClassID = (int)eZContentClass::fetchByIdentifier( 'article' )->attribute( 'id' );
        $this->loginWithPolicies( 'Remover', array(
            array( 'content', 'read' ),
            array( 'content', 'remove' ),
        ) );
        eZContentLanguage::addLanguage( 'nor-NO' );
        ezpINIHelper::setINISetting( 'site.ini', 'RegionalSettings', 'ShowUntranslatedObjects', 'disabled' );
        eZContentLanguage::setPrioritizedLanguages( array( eZContentLanguage::topPriorityLanguage()->attribute( 'locale' ) ) );
        $GLOBALS['eZContentLanguageCronjobMode'] = false;
        $codesBefore = eZContentLanguage::prioritizedLanguageCodes();

        // Unlimited user
        $e = $this->folder( 2, 'Entry' );
        $v = $this->article( (int)$e->attribute( 'main_node_id' ), 'Shown article' );
        $u = new ezpObject( 'article', (int)$e->attribute( 'main_node_id' ), 14, 1, 'nor-NO' );
        $u->title = 'Only in the other language';
        $u->publish();
        $eNodeID = (int)$e->attribute( 'main_node_id' );
        $info = eZContentObjectTreeNode::subtreeRemovalInformation( array( $eNodeID ) );
        $this->assertSame( 2, $info['total_child_count'] );
        $this->assertTrue( $info['can_remove_all'] );
        $this->assertSame( $codesBefore, eZContentLanguage::prioritizedLanguageCodes() );
        $this->assertEmpty( $GLOBALS['eZContentLanguageCronjobMode'] );

        eZContentObjectTreeNode::removeSubtrees( array( $eNodeID ), true );
        foreach ( array( $e, $v, $u ) as $object )
        {
            $this->assertFalse( $this->hasNode( (int)$object->attribute( 'main_node_id' ) ) );
            $this->assertTrue( $this->inTrash( (int)$object->attribute( 'id' ) ) );
        }
        $this->assertSame( $codesBefore, eZContentLanguage::prioritizedLanguageCodes() );
        $this->assertEmpty( $GLOBALS['eZContentLanguageCronjobMode'] );

        // User limited to folders and articles
        $e2 = $this->folder( 2, 'Entry limited' );
        $e2NodeID = (int)$e2->attribute( 'main_node_id' );
        $u2 = new ezpObject( 'article', $e2NodeID, 14, 1, 'nor-NO' );
        $u2->title = 'Only in the other language, limited';
        $u2->publish();
        $this->loginWithPolicies( 'Limited', array(
            array( 'content', 'read' ),
            array( 'content', 'remove', array( 'Class' => array( $folderClassID, $articleClassID ) ) ),
        ) );
        $info = eZContentObjectTreeNode::subtreeRemovalInformation( array( $e2NodeID ) );
        $this->assertTrue( $info['can_remove_all'] );
        eZContentObjectTreeNode::removeSubtrees( array( $e2NodeID ), true );
        $this->assertFalse( $this->hasNode( $e2NodeID ) );
        $this->assertFalse( $this->hasNode( (int)$u2->attribute( 'main_node_id' ) ) );
        $this->assertTrue( $this->inTrash( (int)$u2->attribute( 'id' ) ) );
        $this->assertSame( $codesBefore, eZContentLanguage::prioritizedLanguageCodes() );
        $this->assertEmpty( $GLOBALS['eZContentLanguageCronjobMode'] );
    }

    /**
     * A removal that fails half way still leaves the language settings of the caller as they were.
     */
    public function testFailedRemovalRestoresLanguageSettings()
    {
        $entryNodeID = (int)$this->folder( 2, 'Entry failing' )->attribute( 'main_node_id' );
        $this->previousUser = eZUser::currentUser();
        $failing = new eZSubtreeRemovalFailingUser( array( 'contentobject_id' => 10 ) );
        eZUser::setCurrentlyLoggedInUser( $failing, 10, eZUser::NO_SESSION_REGENERATE );

        foreach ( array( false, true ) as $modeBefore )
        {
            // setCronjobMode() drops the cached list, so both lists are built fresh
            eZContentLanguage::setCronjobMode( $modeBefore );
            $codesBefore = eZContentLanguage::prioritizedLanguageCodes();
            try
            {
                eZContentObjectTreeNode::removeSubtrees( array( $entryNodeID ), true );
                $this->fail( 'The removal must fail half way' );
            }
            catch ( RuntimeException $e )
            {
                $this->assertSame( 'permission lookup failed', $e->getMessage() );
            }
            $this->assertSame( $modeBefore, !empty( $GLOBALS['eZContentLanguageCronjobMode'] ) );
            $this->assertSame( $codesBefore, eZContentLanguage::prioritizedLanguageCodes() );
            $this->assertTrue( $this->hasNode( $entryNodeID ), 'Nothing is removed by a failed run' );
        }
    }

    /**
     * Creates a user with a role of the given policies and logs it in; returns the user that was logged in before.
     *
     * @param array $policies array( array( module, function, limitations ), ... )
     * @return eZUser
     */
    private function loginWithPolicies( $name, array $policies )
    {
        $login = strtolower( $name ) . '-' . bin2hex( random_bytes( 3 ) );
        $userObject = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user',
            'parent_node_id'   => 12,
            'attributes'       => array(
                'first_name'   => 'Removal test',
                'last_name'    => $name,
                'user_account' => $login . '|' . $login . '@example.invalid|' .
                                  eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|' .
                                  eZUser::passwordHashTypeName( eZUser::hashType() ),
            ),
        ) );
        $userID = (int)$userObject->attribute( 'id' );

        $role = eZRole::create( "Removal test $login" );
        $role->store();
        foreach ( $policies as $policy )
        {
            $role->appendPolicy( $policy[0], $policy[1], isset( $policy[2] ) ? $policy[2] : array() );
        }
        $role->assignToUser( $userID );
        eZRole::expireCache();

        $previousUser = eZUser::currentUser();
        if ( $this->previousUser === null )
        {
            $this->previousUser = $previousUser;
        }
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userID ), $userID, eZUser::NO_SESSION_REGENERATE );
        return $previousUser;
    }

    /**
     * The sole-location figure of a location counts its own subtree only, as a whole number.
     */
    public function testSoleNodeCountCoversOnlyTheSubtree()
    {
        $a = $this->folder( 2, 'Sibling A' );
        $b = $this->folder( 2, 'Sibling B' );
        $aNodeID = (int)$a->attribute( 'main_node_id' );
        $bNodeID = (int)$b->attribute( 'main_node_id' );
        for ( $i = 1; $i <= 2; $i++ )
        {
            $this->article( $aNodeID, "In A $i" );
        }
        for ( $i = 1; $i <= 5; $i++ )
        {
            $this->article( $bNodeID, "In B $i" );
        }

        $this->assertSame( 2, eZContentObjectTreeNode::fetch( $aNodeID )->subtreeSoleNodeCount() );
        $this->assertSame( 5, eZContentObjectTreeNode::fetch( $bNodeID )->subtreeSoleNodeCount() );
    }

    /**
     * Moving to the trash is offered only when a selected location is the last one of an object.
     */
    public function testTrashDecisionFollowsWhatLosesItsLastLocation()
    {
        $a = $this->folder( 2, 'Trash A' );
        $b = $this->folder( 2, 'Trash B' );
        $aNodeID = (int)$a->attribute( 'main_node_id' );
        $x = $this->article( $aNodeID, 'Two locations' );
        $xMainNodeID = (int)$x->attribute( 'main_node_id' );
        $secondary = $x->addNode( (int)$b->attribute( 'main_node_id' ) );
        $sNodeID = (int)$secondary->attribute( 'node_id' );

        $this->loginWithPolicies( 'Remover', array(
            array( 'content', 'read' ),
            array( 'content', 'remove' ),
        ) );

        $info = eZContentObjectTreeNode::subtreeRemovalInformation( array( $sNodeID ) );
        $this->assertFalse( $info['move_to_trash'] );

        $info = eZContentObjectTreeNode::subtreeRemovalInformation( array( $xMainNodeID, $sNodeID ) );
        $this->assertTrue( $info['move_to_trash'] );

        $info = eZContentObjectTreeNode::subtreeRemovalInformation( array( $aNodeID ) );
        $this->assertTrue( $info['move_to_trash'] );
    }

    /**
     * A selected location that no longer exists is skipped, and the others are still counted.
     */
    public function testReverseRelatedCountSkipsStaleNodeIds()
    {
        $y = $this->folder( 2, 'Relations Y' );
        $yNodeID = (int)$y->attribute( 'main_node_id' );
        $target = $this->article( $yNodeID, 'Relation target' );
        $r = $this->article( 2, 'Relation source' );
        $r->object->addContentObjectRelation( (int)$target->attribute( 'id' ) );
        $r->publish();

        $x = $this->folder( 2, 'Relations X' );
        $xNodeID = (int)$x->attribute( 'main_node_id' );
        $this->loginWithPolicies( 'Remover', array(
            array( 'content', 'read' ),
            array( 'content', 'remove' ),
        ) );
        eZContentObjectTreeNode::removeSubtrees( array( $xNodeID ), false );
        $this->assertFalse( $this->hasNode( $xNodeID ) );

        $warnings = array();
        set_error_handler( function ( $errno, $errstr ) use ( &$warnings ) {
            $warnings[] = $errstr;
            return true;
        }, E_WARNING );
        try
        {
            $count = eZContentObjectTreeNode::reverseRelatedCount( array( (string)$xNodeID, $yNodeID, $yNodeID ) );
            $none = eZContentObjectTreeNode::reverseRelatedCount( array( $xNodeID ) );
        }
        finally
        {
            restore_error_handler();
        }

        $this->assertSame( array(), $warnings );
        $this->assertSame( 1, $count );
        $this->assertSame( 0, $none );
    }

    /**
     * A posted confirmation, or a configuration without the confirmation page, does not remove what
     * the removal information does not allow: the confirmation page is shown instead.
     */
    public function testConfirmedRemovalViewRefusesAndShowsConfirmation()
    {
        $folderClassID = (int)eZContentClass::fetchByIdentifier( 'folder' )->attribute( 'id' );
        $f = $this->folder( 2, 'Folder with article' );
        $a = $this->article( (int)$f->attribute( 'main_node_id' ), 'Article' );
        $fNodeID = (int)$f->attribute( 'main_node_id' );
        $aNodeID = (int)$a->attribute( 'main_node_id' );

        $this->loginWithPolicies( 'Folder remover', array(
            array( 'content', 'read' ),
            array( 'content', 'remove', array( 'Class' => array( $folderClassID ) ) ),
        ) );

        $module = $this->runRemoveObject( array( $fNodeID ), array( 'ConfirmButton' => 1 ) );
        $this->assertNotSame( eZModule::STATUS_REDIRECT, $module->exitStatus() );
        $this->assertTrue( $this->hasNode( $fNodeID ) );
        $this->assertTrue( $this->hasNode( $aNodeID ) );
        $info = eZTemplate::factory()->variable( 'remove_info' );
        $this->assertFalse( $info['can_remove_all'] );

        ezpINIHelper::setINISetting( 'content.ini', 'RemoveSettings', 'HideRemoveConfirmation', 'true' );
        $module = $this->runRemoveObject( array( $fNodeID ), array() );
        $this->assertNotSame( eZModule::STATUS_REDIRECT, $module->exitStatus() );
        $this->assertTrue( $this->hasNode( $fNodeID ) );
        $this->assertTrue( $this->hasNode( $aNodeID ) );
        $info = eZTemplate::factory()->variable( 'remove_info' );
        $this->assertFalse( $info['can_remove_all'] );
    }

    /**
     * Removing a secondary location whose children the user cannot read shows the confirmation instead
     * of removing at once; a secondary location without children is removed at once.
     */
    public function testLocationRemovalViewShowsConfirmationForUnreadableChildren()
    {
        $folderClassID = (int)eZContentClass::fetchByIdentifier( 'folder' )->attribute( 'id' );
        $o = $this->folder( 2, 'Original' );
        $b = $this->folder( 2, 'Branch' );
        $lNodeID = (int)$o->addNode( (int)$b->attribute( 'main_node_id' ) )->attribute( 'node_id' );
        $c = $this->article( $lNodeID, 'Unreadable article' );
        $cNodeID = (int)$c->attribute( 'main_node_id' );

        $o2 = $this->folder( 2, 'Second original' );
        $l2NodeID = (int)$o2->addNode( (int)$b->attribute( 'main_node_id' ) )->attribute( 'node_id' );

        $this->loginWithPolicies( 'Reader', array(
            array( 'content', 'read', array( 'Class' => array( $folderClassID ) ) ),
            array( 'content', 'remove' ),
        ) );

        $module = $this->runRemoveObject( array( $lNodeID ), array() );
        $this->assertNotSame( eZModule::STATUS_REDIRECT, $module->exitStatus() );
        $this->assertTrue( $this->hasNode( $lNodeID ) );
        $this->assertTrue( $this->hasNode( $cNodeID ) );

        $module = $this->runRemoveObject( array( $l2NodeID ), array() );
        $this->assertSame( eZModule::STATUS_REDIRECT, $module->exitStatus() );
        $this->assertFalse( $this->hasNode( $l2NodeID ) );
    }

    /**
     * Removing a secondary location from the location list asks for confirmation when a child sits below it
     * that the siteaccess does not show (not translated into its languages); nothing is removed.
     */
    public function testLocationListRemovalAsksForConfirmation()
    {
        $this->loginWithPolicies( 'Remover', array(
            array( 'content', 'read' ),
            array( 'content', 'edit' ),
            array( 'content', 'remove' ),
        ) );
        eZContentLanguage::addLanguage( 'nor-NO' );
        $o = $this->folder( 2, 'Original' );
        $b = $this->folder( 2, 'Branch' );
        $oNodeID = (int)$o->attribute( 'main_node_id' );
        $lNodeID = (int)$o->addNode( (int)$b->attribute( 'main_node_id' ) )->attribute( 'node_id' );
        $c = new ezpObject( 'article', $lNodeID, 14, 1, 'nor-NO' );
        $c->title = 'Only in the other language';
        $c->publish();
        $cNodeID = (int)$c->attribute( 'main_node_id' );

        ezpINIHelper::setINISetting( 'site.ini', 'RegionalSettings', 'ShowUntranslatedObjects', 'disabled' );
        eZContentLanguage::setPrioritizedLanguages( array( eZContentLanguage::topPriorityLanguage()->attribute( 'locale' ) ) );
        $node = eZContentObjectTreeNode::fetch( $lNodeID );
        $this->assertSame( 0, (int)$node->childrenCount( false ) );

        $http = eZHTTPTool::instance();
        $GLOBALS['eZRequestedURI'] = new eZURI( '/content/action' );
        $_POST = array(
            'RemoveAssignmentButton' => 1,
            'ContentObjectID' => (int)$o->attribute( 'id' ),
            'ContentNodeID' => $oNodeID,
            'ViewMode' => 'full',
            'LocationIDSelection' => array( $lNodeID ),
        );
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $module = eZModule::findModule( 'content' );
        $module->run( 'action', array() );
        $_POST = array();

        $this->assertSame( eZModule::STATUS_REDIRECT, $module->exitStatus() );
        $this->assertStringContainsString( 'removeobject', (string)$module->redirectURI() );
        $this->assertSame( array( $lNodeID ), $http->sessionVariable( 'DeleteIDArray' ) );
        $this->assertTrue( $this->hasNode( $lNodeID ) );
        $this->assertTrue( $this->hasNode( $cNodeID ) );
    }

    /**
     * Runs the content/removeobject view as the current user with the given selection and POST data.
     *
     * @param array $deleteIDs node IDs in the session's DeleteIDArray
     * @param array $post
     * @return eZModule
     */
    private function runRemoveObject( array $deleteIDs, array $post )
    {
        $http = eZHTTPTool::instance();
        $http->setSessionVariable( 'DeleteIDArray', $deleteIDs );
        $http->setSessionVariable( 'CurrentViewMode', 'full' );
        $http->setSessionVariable( 'ContentNodeID', 2 );
        $GLOBALS['eZRequestedURI'] = new eZURI( '/content/removeobject' );
        $_POST = $post;
        $_SERVER['REQUEST_METHOD'] = 'POST';

        $module = eZModule::findModule( 'content' );
        $module->run( 'removeobject', array() );
        $_POST = array();
        return $module;
    }

    private function folder( $parentNodeID, $name )
    {
        $object = new ezpObject( 'folder', $parentNodeID );
        $object->name = $name;
        $object->publish();
        return $object;
    }

    private function article( $parentNodeID, $title )
    {
        $object = new ezpObject( 'article', $parentNodeID );
        $object->title = $title;
        $object->publish();
        return $object;
    }

    private function hasNode( $nodeID )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT node_id FROM ezcontentobject_tree WHERE node_id = ' . (int)$nodeID );
        return count( $rows ) > 0;
    }

    private function inTrash( $objectID )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT node_id FROM ezcontentobject_trash WHERE contentobject_id = ' . (int)$objectID );
        return count( $rows ) > 0;
    }
}

/** A user whose permission lookup fails, to make a removal fail half way. */
class eZSubtreeRemovalFailingUser extends eZUser
{
    public function hasAccessTo( $module, $function = false, $accessParameters = false )
    {
        throw new RuntimeException( 'permission lookup failed' );
    }
}
