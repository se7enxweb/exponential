<?php
/**
 * File containing the eZContentObjectTranslationAccessTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * Removing a translation honours the language limitation of the edit policy:
 * - testEditorLimitedToOtherLanguageCannotRemoveTranslation
 * - testEditorLimitedToTheLanguageRemovesIt
 * - testMainLanguageIsRefused
 * - testLanguageTheObjectLacksIsRefused
 * - testUnknownLanguageIdIsRefused
 * - testNumericStringIdWorks
 * - testUnknownLocaleMatchesNoLanguageLimitation
 * - testUnknownLocaleDoesNotRefuseAnUnlimitedEditor
 * - testVersionCheckIsUnchanged
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentObjectTranslationAccessTest extends ezpDatabaseTestCase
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
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        eZContentLanguage::clearPrioritizedLanguages();
        parent::tearDown();
    }

    public function testEditorLimitedToOtherLanguageCannotRemoveTranslation()
    {
        $object = $this->bilingualFolder( 'ger-DE', 'eng-US' );
        $english = (int)eZContentLanguage::fetchByLocale( 'eng-US' )->attribute( 'id' );

        $this->logInLimitedTo( 'ger-DE' );
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );

        $this->assertFalse( $object->canRemoveTranslation( $english ) );
        $this->assertFalse( $object->removeTranslation( $english ) );
        $this->assertContains( 'eng-US', $this->languageCodes( $object->attribute( 'id' ) ), 'the translation remains' );
    }

    public function testEditorLimitedToTheLanguageRemovesIt()
    {
        $object = $this->bilingualFolder( 'ger-DE', 'eng-US' );
        $english = (int)eZContentLanguage::fetchByLocale( 'eng-US' )->attribute( 'id' );

        $this->logInLimitedTo( 'eng-US' );
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );

        $this->assertTrue( $object->canRemoveTranslation( $english ) );
        $this->assertNotFalse( $object->removeTranslation( $english ) );
        $this->assertNotContains( 'eng-US', $this->languageCodes( $object->attribute( 'id' ) ) );
    }

    public function testMainLanguageIsRefused()
    {
        $object = $this->bilingualFolder( 'ger-DE', 'eng-US' );
        $german = (int)eZContentLanguage::fetchByLocale( 'ger-DE' )->attribute( 'id' );

        $this->assertFalse( $object->canRemoveTranslation( $german ) );
        $this->assertFalse( $object->removeTranslation( $german ) );
        $this->assertContains( 'ger-DE', $this->languageCodes( $object->attribute( 'id' ) ) );
    }

    public function testLanguageTheObjectLacksIsRefused()
    {
        $object = $this->bilingualFolder( 'ger-DE', null );
        $english = (int)eZContentLanguage::fetchByLocale( 'eng-US' )->attribute( 'id' );

        $this->assertFalse( $object->canRemoveTranslation( $english ) );
        $this->assertFalse( $object->removeTranslation( $english ) );
    }

    public function testUnknownLanguageIdIsRefused()
    {
        $object = $this->bilingualFolder( 'ger-DE', 'eng-US' );

        $this->assertFalse( $object->canRemoveTranslation( 99999 ) );
        $this->assertFalse( $object->removeTranslation( 99999 ) );
    }

    public function testNumericStringIdWorks()
    {
        $object = $this->bilingualFolder( 'ger-DE', 'eng-US' );
        $english = (string)eZContentLanguage::fetchByLocale( 'eng-US' )->attribute( 'id' );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );

        $this->assertTrue( $object->canRemoveTranslation( $english ) );
        $this->assertNotFalse( $object->removeTranslation( $english ) );
        $this->assertNotContains( 'eng-US', $this->languageCodes( $object->attribute( 'id' ) ) );
    }

    public function testUnknownLocaleMatchesNoLanguageLimitation()
    {
        // fre-CA is a valid locale but no content language of the installation
        $object = $this->bilingualFolder( 'eng-US', null );
        $node = $object->mainNode();
        $folderClassID = (int)$object->attribute( 'contentclass_id' );

        $this->logInLimitedTo( 'eng-US' );
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $node = eZContentObjectTreeNode::fetch( $node->attribute( 'node_id' ) );

        $this->assertSame( 0, (int)$object->checkAccess( 'edit', false, false, false, 'fre-CA' ) );
        $this->assertSame( 1, (int)$object->checkAccess( 'edit', false, false, false, 'eng-US' ) );
        $this->assertSame( 0, (int)$node->checkAccess( 'create', $folderClassID, false, false, 'fre-CA' ) );
    }

    public function testUnknownLocaleDoesNotRefuseAnUnlimitedEditor()
    {
        $object = $this->bilingualFolder( 'eng-US', null );
        $node = $object->mainNode();
        $folderClassID = (int)$object->attribute( 'contentclass_id' );

        // A role with edit and create but no Language limitation
        $this->logInLimitedTo( null );
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $node = eZContentObjectTreeNode::fetch( $node->attribute( 'node_id' ) );

        $this->assertSame( 1, (int)$object->checkAccess( 'edit', false, false, false, 'fre-CA' ) );
        $this->assertSame( 1, (int)$node->checkAccess( 'create', $folderClassID, false, false, 'fre-CA' ) );
    }

    public function testVersionCheckIsUnchanged()
    {
        $object = $this->bilingualFolder( 'eng-US', null );
        $version = $object->currentVersion();

        $this->logInLimitedTo( 'eng-US' );
        $version = eZContentObjectVersion::fetch( $version->attribute( 'id' ) );

        $withoutLanguage = $version->checkAccess( 'edit' );
        $this->assertSame( $withoutLanguage, $version->checkAccess( 'edit', false, false, false, 'fre-CA' ) );
    }

    /** A folder created in $main, with a translation in $other when given. */
    private function bilingualFolder( $main, $other )
    {
        $object = new ezpObject( 'folder', 2, 14, 1, $main );
        $object->name = 'Translation access';
        $object->publish();
        if ( $other !== null )
        {
            $object->addTranslation( $other, array( 'name' => 'Translation access ' . $other ) );
        }
        return eZContentObject::fetch( $object->id );
    }

    private function languageCodes( $objectID )
    {
        $object = eZContentObject::fetch( (int)$objectID );
        return array_keys( $object->allLanguages() );
    }

    private function logInLimitedTo( $locale )
    {
        $userObject = eZContentClass::fetchByIdentifier( 'user' )->instantiate( 14 );
        $userID = (int)$userObject->attribute( 'id' );
        $login = 'editor-' . bin2hex( random_bytes( 4 ) );
        $user = eZUser::fetch( $userID ) ?: eZUser::create( $userID );
        $user->setAttribute( 'login', $login );
        $user->setAttribute( 'email', $login . '@example.invalid' );
        $user->setAttribute( 'password_hash', eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) );
        $user->setAttribute( 'password_hash_type', eZUser::hashType() );
        $user->store();
        $setting = eZUserSetting::fetch( $userID ) ?: eZUserSetting::create( $userID, 1 );
        $setting->setAttribute( 'is_enabled', 1 );
        $setting->store();

        $role = eZRole::create( 'Translation editor ' . $login );
        $role->store();
        $role->appendPolicy( 'content', 'read' );
        if ( $locale === null )
        {
            $role->appendPolicy( 'content', 'edit' );
            $role->appendPolicy( 'content', 'create' );
        }
        else
        {
            $role->appendPolicy( 'content', 'edit', array( 'Language' => array( $locale ) ) );
        }
        $role->assignToUser( $userID );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userID );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userID ), $userID, eZUser::NO_SESSION_REGENERATE );
    }
}
