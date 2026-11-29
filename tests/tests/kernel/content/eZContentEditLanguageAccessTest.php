<?php
/**
 * File containing the eZContentEditLanguageAccessTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * The content/edit view only works with content languages:
 * - an edit or source language that is a valid locale but no content language is "language not found"
 * - a refused request creates no draft
 * - a configured content language proceeds as before
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentEditLanguageAccessTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var eZUser|null the user to restore in tearDown() */
    private $previousUser;

    public function setUp(): void
    {
        parent::setUp();
        eZContentLanguage::addLanguage( 'ger-DE' );
        $this->previousUser = eZUser::currentUser();
    }

    public function tearDown(): void
    {
        $_POST = array();
        unset( $_SERVER['REQUEST_METHOD'] );
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        eZContentLanguage::clearPrioritizedLanguages();
        parent::tearDown();
    }

    public function testUnknownEditLanguageIsNotFound()
    {
        $object = $this->bilingualFolder();
        $this->logInLimitedTo( 'ger-DE' );
        $before = $this->versionCount( $object->attribute( 'id' ) );
        $run = $this->runEditView( array( $object->attribute( 'id' ), 'f', 'fre-CA' ), array() );
        $this->assertSame( eZError::KERNEL_LANGUAGE_NOT_FOUND, $run['module']->errorCode() );
        $this->assertSame( $before, $this->versionCount( $object->attribute( 'id' ) ) );
    }

    public function testUnknownFromLanguageIsNotFound()
    {
        $object = $this->bilingualFolder();
        $this->logInLimitedTo( 'ger-DE' );
        $before = $this->versionCount( $object->attribute( 'id' ) );
        $run = $this->runEditView( array( $object->attribute( 'id' ), 'f', 'ger-DE', 'fre-CA' ), array() );
        $this->assertSame( eZError::KERNEL_LANGUAGE_NOT_FOUND, $run['module']->errorCode() );
        $this->assertSame( $before, $this->versionCount( $object->attribute( 'id' ) ) );
    }

    public function testLanguageSelectionRefusesAnUnknownLanguage()
    {
        $object = $this->bilingualFolder();
        $this->logInLimitedTo( 'ger-DE' );
        $before = $this->versionCount( $object->attribute( 'id' ) );
        $run = $this->runEditView( array( $object->attribute( 'id' ) ),
            array( 'LanguageSelection' => 'Edit', 'EditLanguage' => 'fre-CA' ) );
        $this->assertSame( eZError::KERNEL_LANGUAGE_NOT_FOUND, $run['module']->errorCode() );
        $this->assertSame( $before, $this->versionCount( $object->attribute( 'id' ) ) );
    }

    public function testLanguageSelectionRefusesAnUnknownSourceLanguage()
    {
        $object = $this->bilingualFolder();
        $this->logInLimitedTo( 'ger-DE' );
        $before = $this->versionCount( $object->attribute( 'id' ) );
        $run = $this->runEditView( array( $object->attribute( 'id' ) ),
            array( 'LanguageSelection' => 'Edit', 'EditLanguage' => 'ger-DE', 'FromLanguage' => 'fre-CA' ) );
        $this->assertSame( eZError::KERNEL_LANGUAGE_NOT_FOUND, $run['module']->errorCode() );
        $this->assertSame( $before, $this->versionCount( $object->attribute( 'id' ) ) );
    }

    public function testContentLanguageProceeds()
    {
        $object = $this->bilingualFolder();
        $this->logInLimitedTo( 'ger-DE' );
        $run = $this->runEditView( array( $object->attribute( 'id' ), 'f', 'ger-DE' ), array() );
        $this->assertNotSame( eZError::KERNEL_LANGUAGE_NOT_FOUND, $run['module']->errorCode() );
        $this->assertNotSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
        $this->assertSame( eZModule::STATUS_REDIRECT, $run['exit'] );
        $versions = eZContentObject::fetch( $object->attribute( 'id' ) )->versions();
        $languages = array();
        foreach ( $versions as $version )
        {
            $languages[] = $version->initialLanguageCode();
        }
        $this->assertContains( 'ger-DE', $languages );
    }

    public function testPostedLanguageDiffersFromTheAddress()
    {
        $object = $this->bilingualFolder();
        $this->limitVersionHistory( 2 );
        $id = $object->attribute( 'id' );
        $this->reachVersionHistoryLimit( $object );
        $this->logInLimitedTo( 'ger-DE' );
        $before = $this->versionCount( $id );
        $archivedBefore = $this->archivedVersionCount( $id );
        $this->assertGreaterThan( 0, $archivedBefore );
        $run = $this->runEditView( array( $id, 'f', 'ger-DE' ),
            array( 'NewDraftButton' => 'New draft', 'ContentObjectLanguageCode' => 'eng-US' ) );
        $this->assertSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
        $this->assertSame( $before, $this->versionCount( $id ) );
        $this->assertSame( $archivedBefore, $this->archivedVersionCount( $id ) );
    }

    public function testPostedLanguageTheUserMayEdit()
    {
        $object = $this->bilingualFolder();
        $this->logInLimitedTo( 'eng-US' );
        $id = $object->attribute( 'id' );
        $before = $this->versionCount( $id );
        $run = $this->runEditView( array( $id, 'f', 'ger-DE' ),
            array( 'NewDraftButton' => 'New draft', 'ContentObjectLanguageCode' => 'eng-US' ) );
        $this->assertNotSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
        $this->assertSame( $before + 1, $this->versionCount( $id ) );
        $newest = null;
        foreach ( eZContentObject::fetch( $id )->versions() as $version )
        {
            if ( $newest === null || $version->attribute( 'version' ) > $newest->attribute( 'version' ) )
            {
                $newest = $version;
            }
        }
        $this->assertSame( 'eng-US', $newest->initialLanguageCode() );
    }

    public function testNoEditLanguageCreatesNoDraft()
    {
        $object = $this->bilingualFolder();
        // Both translations shown, whatever the siteaccess lists: with one editable language the view
        // would redirect to it, which is not what this test is about
        eZContentLanguage::setPrioritizedLanguages( array( 'ger-DE', 'eng-US' ) );
        $this->logInWithPolicies( array( array( 'read', array() ), array( 'edit', array() ) ) );
        $id = $object->attribute( 'id' );
        $before = $this->versionCount( $id );
        $run = $this->runEditView( array( $id, 'f' ), array( 'NewDraftButton' => 'New draft' ) );
        $this->assertSame( $before, $this->versionCount( $id ) );
        $this->assertNotSame( eZModule::STATUS_REDIRECT, $run['exit'] );
        $this->assertNotEmpty( $run['content'] );
    }

    public function testDraftPageSlotsTable()
    {
        $class = '\\Exponential\\View\\Kernel\\Content\\Edit';
        $cases = array(
            'old form' => array( true, 'eng-US', '', false, array( 'f', 'eng-US', false ) ),
            'old form with source' => array( true, 'eng-US', 'ger-DE', false, array( 'f', 'eng-US', 'ger-DE' ) ),
            'not a draft page request' => array( false, 'eng-US', '', false, array( 'eng-US', '', false ) ),
            'numeric version' => array( true, '3', 'eng-US', false, array( '3', 'eng-US', false ) ),
            'f form' => array( true, 'f', 'eng-US', 'ger-DE', array( 'f', 'eng-US', 'ger-DE' ) ),
            'a form' => array( true, 'a', 'eng-US', false, array( 'a', 'eng-US', false ) ),
            'unknown language' => array( true, 'fre-CA', '', false, array( 'fre-CA', '', false ) ),
            'array slot' => array( true, array( 'eng-US' ), 'ger-DE', false, array( array( 'eng-US' ), 'ger-DE', false ) ),
        );
        foreach ( $cases as $name => $case )
        {
            list( $isDraftPage, $version, $edit, $from, $expected ) = $case;
            $this->assertSame( $expected, $class::draftPageSlots( $isDraftPage, $version, $edit, $from ), $name );
        }
    }

    public function testOldAddressFormCreatesADraftInThatLanguage()
    {
        $object = $this->bilingualFolder();
        $this->logInLimitedTo( 'eng-US' );
        $id = $object->attribute( 'id' );
        $before = $this->versionCount( $id );
        $run = $this->runEditView( array( $id, 'eng-US', '' ), array( 'NewDraftButton' => 'New draft' ) );
        $this->assertNotSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
        $this->assertSame( $before + 1, $this->versionCount( $id ) );
        $newest = null;
        foreach ( eZContentObject::fetch( $id )->versions() as $version )
        {
            if ( $newest === null || $version->attribute( 'version' ) > $newest->attribute( 'version' ) )
            {
                $newest = $version;
            }
        }
        $this->assertSame( 'eng-US', $newest->initialLanguageCode() );
    }

    public function testOldAddressFormEditButtonRedirectCarriesTheLanguage()
    {
        $object = $this->bilingualFolder();
        $this->logInLimitedTo( 'eng-US' );
        $id = $object->attribute( 'id' );
        $run = $this->runEditView( array( $id, 'eng-US', '' ), array( 'EditButton' => 'Edit', 'SelectedVersion' => '1' ) );
        $this->assertSame( eZModule::STATUS_REDIRECT, $run['exit'] );
        $this->assertStringContainsString( '/1/eng-US', (string)$run['module']->redirectURI() );
    }

    private function limitVersionHistory( $limit )
    {
        $ini = eZINI::instance( 'content.ini' );
        $ini->setVariable( 'VersionManagement', 'DefaultVersionHistoryLimit', (string)$limit );
    }

    /** Leaves the object with two versions, the older one archived. */
    private function reachVersionHistoryLimit( eZContentObject $object )
    {
        eZDB::instance()->query( 'UPDATE ezcontentobject_version SET status = ' . eZContentObjectVersion::STATUS_ARCHIVED
            . ' WHERE contentobject_id = ' . (int)$object->attribute( 'id' ) . ' AND version = 1' );
        $this->assertSame( 2, $this->versionCount( $object->attribute( 'id' ) ) );
    }

    private function archivedVersionCount( $id )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcontentobject_version WHERE status = '
            . eZContentObjectVersion::STATUS_ARCHIVED . ' AND contentobject_id = ' . (int)$id );
        return (int)$rows[0]['c'];
    }

    public function testIsContentLanguage()
    {
        $class = '\\Exponential\\View\\Kernel\\Content\\Edit';
        $this->assertTrue( $class::isContentLanguage( 'ger-DE' ) );
        foreach ( array( 'fre-CA', '', false, null, array() ) as $value )
        {
            $this->assertFalse( $class::isContentLanguage( $value ), var_export( $value, true ) );
        }
    }

    /** Runs content/edit as the dispatcher does; a non-empty $post makes it a POST request. */
    private function runEditView( array $params, array $post )
    {
        $_POST = $post;
        if ( $post )
        {
            $_SERVER['CONTENT_LENGTH'] = 1;
            $_SERVER['REQUEST_METHOD'] = 'POST';
        }
        $module = eZModule::exists( 'content' );
        $module->setExitStatus( eZModule::STATUS_OK );
        $module->setRedirectURI( false );
        $module->setCurrentAction( null );
        $result = $module->run( 'edit', $params );
        $_POST = array();
        unset( $_SERVER['REQUEST_METHOD'] );
        return array(
            'content' => ( is_array( $result ) && isset( $result['content'] ) ) ? $result['content'] : null,
            'exit' => $module->exitStatus(),
            'module' => $module );
    }

    private function versionCount( $id )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS c FROM ezcontentobject_version WHERE contentobject_id = ' . (int)$id );
        return (int)$rows[0]['c'];
    }

    /** A folder with main language ger-DE, with an eng-US translation unless $withEnglish is false. */
    private function bilingualFolder( $withEnglish = true )
    {
        $object = new ezpObject( 'folder', 2, 14, 1, 'ger-DE' );
        $object->name = 'Edit language access';
        $object->publish();
        if ( $withEnglish )
        {
            $object->addTranslation( 'eng-US', array( 'name' => 'Edit language access eng-US' ) );
        }
        // publishing may queue a re-index; only the removal is measured
        eZDB::instance()->query( "DELETE FROM ezpending_actions" );
        return eZContentObject::fetch( $object->id );
    }

    private function logInLimitedTo( $locale )
    {
        $this->logInWithPolicies( array( array( 'read', array() ), array( 'edit', array( 'Language' => array( $locale ) ) ) ) );
    }

    private function logInWithPolicies( array $policies )
    {
        $userObject = eZContentClass::fetchByIdentifier( 'user' )->instantiate( 14 );
        $userID = (int)$userObject->attribute( 'id' );
        $login = 'user-' . bin2hex( random_bytes( 4 ) );
        $user = eZUser::fetch( $userID ) ?: eZUser::create( $userID );
        $user->setAttribute( 'login', $login );
        $user->setAttribute( 'email', $login . '@example.invalid' );
        $user->setAttribute( 'password_hash', eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) );
        $user->setAttribute( 'password_hash_type', eZUser::hashType() );
        $user->store();
        $setting = eZUserSetting::fetch( $userID ) ?: eZUserSetting::create( $userID, 1 );
        $setting->setAttribute( 'is_enabled', 1 );
        $setting->store();

        $role = eZRole::create( 'Edit view role ' . $login );
        $role->store();
        foreach ( $policies as $policy )
        {
            $role->appendPolicy( 'content', $policy[0], $policy[1] );
        }
        $role->assignToUser( $userID );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userID );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userID ), $userID, eZUser::NO_SESSION_REGENERATE );
    }
}
