<?php
/**
 * File containing the eZContentTranslationLanguageAccessTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * The content/translation view and the removal operation honour edit access per language:
 * - the confirmation page is shown only for languages the user may remove
 * - the operation re-indexes and clears caches only when it removed something
 * - the main language can only become a translation the object has
 * - changing the main language needs edit access in the current main language and in the new one
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentTranslationLanguageAccessTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var eZUser|null the user to restore in tearDown() */
    private $previousUser;

    /** @var string the DelayedIndexing value to restore */
    private $previousDelayedIndexing;

    public function setUp(): void
    {
        parent::setUp();
        eZContentLanguage::addLanguage( 'ger-DE' );
        $this->previousUser = eZUser::currentUser();
        $ini = eZINI::instance( 'site.ini' );
        $this->previousDelayedIndexing = $ini->variable( 'SearchSettings', 'DelayedIndexing' );
        $ini->setVariable( 'SearchSettings', 'DelayedIndexing', 'enabled' );
    }

    public function tearDown(): void
    {
        eZINI::instance( 'site.ini' )->setVariable( 'SearchSettings', 'DelayedIndexing', $this->previousDelayedIndexing );
        $_POST = array();
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        eZContentLanguage::clearPrioritizedLanguages();
        parent::tearDown();
    }

    public function testReaderOpeningTheConfirmationIsDenied()
    {
        $object = $this->bilingualFolder();
        $english = $this->languageID( 'eng-US' );
        $this->logInWithPolicies( array( array( 'read', array() ) ) );

        $run = $this->runRemoval( $object, $english, false );

        $this->assertSame( eZModule::STATUS_FAILED, $run['exit'] );
        $this->assertSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
        $this->assertStringNotContainsString( 'ConfirmRemoval', (string)$run['content'], 'no confirmation page is rendered' );
        $this->assertContains( 'eng-US', $this->languageCodes( $object ) );
        $this->assertSame( 0, $this->indexRequests( $object ) );
    }

    public function testEditorLimitedToOtherLanguageIsDenied()
    {
        $object = $this->bilingualFolder();
        $english = $this->languageID( 'eng-US' );
        $this->logInLimitedTo( 'ger-DE' );

        foreach ( array( false, true ) as $confirm )
        {
            $run = $this->runRemoval( $object, $english, $confirm );
            $this->assertSame( eZModule::STATUS_FAILED, $run['exit'] );
            $this->assertSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
            $this->assertStringNotContainsString( 'ConfirmRemoval', (string)$run['content'] );
        }
        $this->assertContains( 'eng-US', $this->languageCodes( $object ), 'the translation remains' );
        $this->assertSame( 0, $this->indexRequests( $object ) );
    }

    public function testEditorRemovesHisLanguageThroughTheView()
    {
        $object = $this->bilingualFolder();
        $english = $this->languageID( 'eng-US' );
        $this->logInLimitedTo( 'eng-US' );

        $page = $this->runRemoval( $object, $english, false );
        $this->assertStringContainsString( 'ConfirmRemoval', (string)$page['content'], 'the confirmation page is shown' );

        // a single posted id, not a list
        $this->runRemoval( $object, (string)$english, true, false );

        $this->assertNotContains( 'eng-US', $this->languageCodes( $object ) );
        $this->assertSame( 1, $this->indexRequests( $object ) );
    }

    public function testMainLanguageIsDeniedThroughTheView()
    {
        $object = $this->bilingualFolder();
        $german = $this->languageID( 'ger-DE' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );

        $run = $this->runRemoval( $object, $german, true );

        $this->assertSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
        $this->assertContains( 'ger-DE', $this->languageCodes( $object ) );
    }

    public function testRemovableLanguageIDs()
    {
        $object = $this->bilingualFolder();
        $english = $this->languageID( 'eng-US' );
        $german = $this->languageID( 'ger-DE' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        $helper = '\Exponential\View\Kernel\Content\Translation';

        $this->assertSame( array( $english ), $helper::removableLanguageIDs( $object, array( (string)$english ) ) );
        $this->assertFalse( $helper::removableLanguageIDs( $object, array( $english, $german ) ), 'main language' );
        $this->assertFalse( $helper::removableLanguageIDs( $object, array( array( $english ) ) ), 'non-scalar element' );
        $this->assertFalse( $helper::removableLanguageIDs( $object, array( 99999 ) ), 'unknown language' );

        $lonely = $this->bilingualFolder( false );
        $this->assertFalse( $helper::removableLanguageIDs( $lonely, array( $english ) ), 'the object lacks the translation' );
    }

    public function testOperationWithMissingObjectHasNoSideEffects()
    {
        $result = eZContentOperationCollection::removeTranslation( 99999999, array( $this->languageID( 'eng-US' ) ) );

        $this->assertSame( array( 'status' => true ), $result );
        $this->assertSame( 0, $this->indexRequests( 99999999 ) );
    }

    public function testOperationRemovingNothingDoesNotReindex()
    {
        $object = $this->bilingualFolder();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );

        $this->logInLimitedTo( 'ger-DE' );
        eZContentOperationCollection::removeTranslation( $object->attribute( 'id' ), array( $this->languageID( 'eng-US' ) ) );
        $this->assertSame( 0, $this->indexRequests( $object ), 'language outside the mask of the policy' );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        eZContentOperationCollection::removeTranslation( $object->attribute( 'id' ), array( $this->languageID( 'ger-DE' ) ) );
        $this->assertSame( 0, $this->indexRequests( $object ), 'main language' );
    }

    public function testOperationRemovingSomethingReindexesOnce()
    {
        $object = $this->bilingualFolder();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );

        eZContentOperationCollection::removeTranslation( $object->attribute( 'id' ), array( $this->languageID( 'eng-US' ) ) );

        $this->assertNotContains( 'eng-US', $this->languageCodes( $object ) );
        $this->assertSame( 1, $this->indexRequests( $object ) );
    }

    public function testInitialLanguageOperationRefusesMissingTranslation()
    {
        $object = $this->bilingualFolder( false );
        $id = (int)$object->attribute( 'id' );
        $before = $this->mainState( $id );

        $result = eZContentOperationCollection::updateInitialLanguage( $id, $this->languageID( 'eng-US' ) );

        $this->assertSame( array( 'status' => true ), $result );
        $this->assertSame( $before, $this->mainState( $id ), 'name, main language and path are unchanged' );
    }

    public function testInitialLanguageOperationRefusesMissingObject()
    {
        $result = eZContentOperationCollection::updateInitialLanguage( 99999999, $this->languageID( 'eng-US' ) );

        $this->assertSame( array( 'status' => true ), $result );
    }

    public function testInitialLanguageOperationChangesToExistingTranslation()
    {
        $object = $this->bilingualFolder();
        $id = (int)$object->attribute( 'id' );

        eZContentOperationCollection::updateInitialLanguage( $id, $this->languageID( 'eng-US' ) );

        $state = $this->mainState( $id );
        $this->assertSame( $this->languageID( 'eng-US' ), $state['initial_language_id'] );
    }

    public function testLimitedEditorCannotMakeTheOtherTranslationMain()
    {
        $object = $this->bilingualFolder();
        $id = (int)$object->attribute( 'id' );
        $before = $this->mainState( $id );
        $this->logInLimitedTo( 'ger-DE' );

        $run = $this->runInitialLanguage( $object, $this->languageID( 'eng-US' ) );

        $this->assertSame( eZModule::STATUS_FAILED, $run['exit'] );
        $this->assertSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
        $this->assertSame( $before, $this->mainState( $id ) );
    }

    public function testPermittedChangeOfTheMainLanguage()
    {
        $object = $this->bilingualFolder();
        $id = (int)$object->attribute( 'id' );
        $before = $this->mainState( $id );
        $this->logInWithPolicies( array( array( 'read', array() ),
            array( 'edit', array( 'Language' => array( 'eng-US', 'ger-DE' ) ) ) ) );

        $run = $this->runInitialLanguage( $object, $this->languageID( 'eng-US' ) );

        $this->assertSame( eZModule::STATUS_REDIRECT, $run['exit'] );
        $state = $this->mainState( $id );
        $this->assertSame( $this->languageID( 'eng-US' ), $state['initial_language_id'] );
        $this->assertNotSame( $before['path'], $state['path'], 'the main node path follows the new main language name' );
        $this->assertStringContainsString( 'eng', strtolower( $state['path'] ) );
    }

    public function testCraftedMissingTranslationChangesNothing()
    {
        $object = $this->bilingualFolder( false );
        $id = (int)$object->attribute( 'id' );
        eZContentLanguage::addLanguage( 'fre-FR' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        $before = $this->mainState( $id );

        $run = $this->runInitialLanguage( $object, $this->languageID( 'fre-FR' ) );

        $this->assertSame( eZModule::STATUS_REDIRECT, $run['exit'] );
        $this->assertSame( $before, $this->mainState( $id ) );
    }

    public function testInitialLanguageCheck()
    {
        $object = $this->bilingualFolder();
        eZContentLanguage::addLanguage( 'fre-FR' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        $check = '\\Exponential\\View\\Kernel\\Content\\Translation::initialLanguageCheck';

        $this->assertSame( 'ok', $check( $object, $this->languageID( 'eng-US' ) ) );
        $this->assertSame( 'missing', $check( $object, $this->languageID( 'fre-FR' ) ) );
        $this->assertSame( 'missing', $check( $object, 99999999 ) );
        $this->assertSame( 'missing', $check( $object, array( 1 ) ) );
        $this->logInLimitedTo( 'ger-DE' );
        $this->assertSame( 'missing', $check( $object, $this->languageID( 'fre-FR' ) ), 'missing wins over denied' );
        $this->assertSame( 'denied', $check( $object, $this->languageID( 'eng-US' ) ) );
    }

    public function testChangeOfTheMainLanguageNeedsEditAccessInTheCurrentOne()
    {
        $object = $this->bilingualFolder();
        $id = (int)$object->attribute( 'id' );
        $check = '\\Exponential\\View\\Kernel\\Content\\Translation::initialLanguageCheck';
        $before = $this->mainState( $id );
        $this->assertSame( $this->languageID( 'ger-DE' ), $before['initial_language_id'] );

        // edit access in the new main language (eng-US) only, not in the current one (ger-DE)
        $this->logInLimitedTo( 'eng-US' );
        $this->assertSame( 'denied', $check( $object, $this->languageID( 'eng-US' ) ) );
        $this->assertSame( 'ok', $check( $object, $this->languageID( 'ger-DE' ) ), 'keeping the main language as it is' );
        $run = $this->runInitialLanguage( $object, $this->languageID( 'eng-US' ) );
        $this->assertSame( eZModule::STATUS_FAILED, $run['exit'] );
        $this->assertSame( eZError::KERNEL_ACCESS_DENIED, $run['module']->errorCode() );
        $this->assertSame( $before, $this->mainState( $id ), 'nothing changed' );

        // and through the REST service, for a user who passes its own declaration (content/translate)
        if ( !class_exists( 'expObjectServices' ) )
        {
            return;
        }
        $this->logInWithPolicies( array( array( 'read', array() ), array( 'translate', array() ),
            array( 'edit', array( 'Language' => array( 'eng-US' ) ) ) ) );
        $trust = expServiceBase::$trustRequest;
        expServiceBase::$trustRequest = true;
        try
        {
            expObjectServices::setInitialLanguage( array( $id, 'eng-US' ) );
            $this->fail( 'the REST service must refuse the change' );
        }
        catch ( expServiceException $e )
        {
            $this->assertSame( 403, $e->getCode() );
            $this->assertStringContainsString( 'main language is not allowed', $e->getMessage(), 'refused by the language check' );
        }
        finally
        {
            expServiceBase::$trustRequest = $trust;
        }
        $this->assertSame( $before, $this->mainState( $id ), 'nothing changed through REST either' );
    }

    /** Name, main language and main node path of the object as stored. */
    private function mainState( $id )
    {
        eZContentObject::clearCache( array( $id ) );
        $object = eZContentObject::fetch( $id );
        $node = $object->mainNode();
        return array(
            'name' => (string)$object->attribute( 'name' ),
            'initial_language_id' => (int)$object->attribute( 'initial_language_id' ),
            'path' => (string)$node->attribute( 'path_identification_string' ) );
    }

    /** Runs content/translation with RemoveTranslation as the dispatcher does. */
    private function runRemoval( $object, $languageID, $confirm, $asList = true )
    {
        $_POST = array(
            'RemoveTranslationButton' => 'Remove',
            'ContentNodeID' => $object->attribute( 'main_node_id' ),
            'ContentObjectID' => $object->attribute( 'id' ),
            'ContentObjectLanguageCode' => 'ger-DE',
            'LanguageID' => $asList ? array( $languageID ) : $languageID,
        );
        if ( $confirm )
        {
            $_POST['ConfirmRemoval'] = 1;
        }
        $module = eZModule::exists( 'content' );
        $module->setExitStatus( eZModule::STATUS_OK );
        $module->setRedirectURI( false );
        $module->setCurrentAction( null );
        $result = $module->run( 'translation', array() );
        $_POST = array();
        return array(
            'content' => ( is_array( $result ) && isset( $result['content'] ) ) ? $result['content'] : null,
            'exit' => $module->exitStatus(),
            'module' => $module );
    }

    /** Runs content/translation with UpdateInitialLanguageButton as the dispatcher does. */
    private function runInitialLanguage( $object, $languageID )
    {
        $_POST = array(
            'UpdateInitialLanguageButton' => 'Update',
            'ContentNodeID' => $object->attribute( 'main_node_id' ),
            'ContentObjectID' => $object->attribute( 'id' ),
            'ContentObjectLanguageCode' => 'ger-DE',
            'InitialLanguageID' => $languageID,
        );
        $module = eZModule::exists( 'content' );
        $module->setExitStatus( eZModule::STATUS_OK );
        $module->setRedirectURI( false );
        $module->setCurrentAction( null );
        $module->run( 'translation', array() );
        $_POST = array();
        return array( 'exit' => $module->exitStatus(), 'module' => $module );
    }

    /** Number of queued re-index requests for the object. */
    private function indexRequests( $object )
    {
        $id = is_object( $object ) ? (int)$object->attribute( 'id' ) : (int)$object;
        $rows = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS c FROM ezpending_actions WHERE action = 'index_object' AND param = '$id'" );
        return (int)$rows[0]['c'];
    }

    /** A folder with main language ger-DE, with an eng-US translation unless $withEnglish is false. */
    private function bilingualFolder( $withEnglish = true )
    {
        $object = new ezpObject( 'folder', 2, 14, 1, 'ger-DE' );
        $object->name = 'Translation view access';
        $object->publish();
        if ( $withEnglish )
        {
            $object->addTranslation( 'eng-US', array( 'name' => 'Translation view access eng-US' ) );
        }
        // publishing may queue a re-index; only the removal is measured
        eZDB::instance()->query( "DELETE FROM ezpending_actions" );
        return eZContentObject::fetch( $object->id );
    }

    private function languageID( $locale )
    {
        return (int)eZContentLanguage::fetchByLocale( $locale )->attribute( 'id' );
    }

    private function languageCodes( $object )
    {
        return array_keys( eZContentObject::fetch( (int)$object->attribute( 'id' ) )->allLanguages() );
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

        $role = eZRole::create( 'Translation view role ' . $login );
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
