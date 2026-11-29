<?php
/**
 * File containing the eZContentUploadLanguageAccessTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * An upload into an existing object is checked in the language it is stored in:
 * - testUploadLanguageTable
 * - testLimitedEditorCannotUploadIntoOtherLanguage
 * - testPermittedUploadCreatesVersionInTheLanguage
 * - testHttpUploadLandsInTheNewVersion
 * - testHttpUploadOfANewObjectIsUnchanged
 */
#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentUploadLanguageAccessTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var eZUser|null the user to restore in tearDown() */
    private $previousUser;

    private $previousDefault;
    private $hadDefault;
    private $tempFiles = array();

    public function setUp(): void
    {
        parent::setUp();
        eZContentLanguage::addLanguage( 'ger-DE' );
        eZContentLanguage::addLanguage( 'eng-US' );
        $this->previousUser = eZUser::currentUser();
        $this->hadDefault = isset( $GLOBALS['eZContentObjectDefaultLanguage'] );
        $this->previousDefault = $this->hadDefault ? $GLOBALS['eZContentObjectDefaultLanguage'] : null;
    }

    public function tearDown(): void
    {
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        if ( $this->hadDefault )
        {
            $GLOBALS['eZContentObjectDefaultLanguage'] = $this->previousDefault;
        }
        else
        {
            unset( $GLOBALS['eZContentObjectDefaultLanguage'] );
        }
        eZContentLanguage::clearPrioritizedLanguages();
        foreach ( $this->tempFiles as $file )
        {
            @unlink( $file );
        }
        parent::tearDown();
    }

    public function testUploadLanguageTable()
    {
        eZContentLanguage::setPrioritizedLanguages( array( 'ger-DE', 'eng-US' ) );
        unset( $GLOBALS['eZContentObjectDefaultLanguage'] );

        $english = $this->fileObject( 'eng-US' );
        $german = $this->fileObject( 'ger-DE' );

        // a given locale wins
        $this->assertSame( 'eng-US', eZContentUpload::uploadLanguage( $german, 'eng-US' ) );
        $this->assertSame( 'eng-US', eZContentUpload::uploadLanguage( false, 'eng-US' ) );
        // a locale that is no content language of the installation: nothing can be stored in it
        $this->assertFalse( eZContentLanguage::fetchByLocale( 'tlh-QO' ) instanceof eZContentLanguage );
        $this->assertFalse( eZContentUpload::uploadLanguage( false, 'tlh-QO' ) );
        $this->assertFalse( eZContentUpload::uploadLanguage( $german, 'tlh-QO' ) );
        // no object: the default language
        $this->assertSame( 'ger-DE', eZContentUpload::uploadLanguage( false, false ) );
        $this->assertSame( 'ger-DE', eZContentUpload::uploadLanguage( false, '' ) );
        // the object has the default language
        $this->assertSame( 'ger-DE', eZContentUpload::uploadLanguage( $german, false ) );
        // the object lacks it: its own initial language
        $this->assertSame( 'eng-US', eZContentUpload::uploadLanguage( $english, false ) );
        $this->assertSame( 'eng-US', eZContentUpload::uploadLanguage( $english, '' ) );
    }

    public function testLimitedEditorCannotUploadIntoOtherLanguage()
    {
        eZContentLanguage::setPrioritizedLanguages( array( 'ger-DE', 'eng-US' ) );
        unset( $GLOBALS['eZContentObjectDefaultLanguage'] );

        $object = $this->fileObject( 'eng-US' );
        $nodeID = (int)$object->mainNodeID();
        $before = $this->englishName( $object->attribute( 'id' ) );

        $this->logInLimitedTo( 'ger-DE' );
        $node = eZContentObjectTreeNode::fetch( $nodeID );

        $result = array();
        $ok = ( new eZContentUpload() )->handleLocalFile( $result, $this->tempFile(), 'auto', $node, 'Replaced' );

        $this->assertFalse( $ok );
        $this->assertSame( eZContentUpload::STATUS_PERMISSION_DENIED, $result['status'] );
        $reloaded = eZContentObject::fetch( $object->attribute( 'id' ) );
        $this->assertSame( $before, $this->englishName( $reloaded->attribute( 'id' ) ) );
        $this->assertSame( (int)$object->attribute( 'current_version' ), (int)$reloaded->attribute( 'current_version' ) );
    }

    public function testPermittedUploadCreatesVersionInTheLanguage()
    {
        eZContentLanguage::setPrioritizedLanguages( array( 'ger-DE', 'eng-US' ) );
        unset( $GLOBALS['eZContentObjectDefaultLanguage'] );

        $object = $this->fileObject( 'eng-US' );
        $nodeID = (int)$object->mainNodeID();
        $oldVersion = (int)$object->attribute( 'current_version' );

        $this->logInLimitedTo( 'eng-US' );
        $node = eZContentObjectTreeNode::fetch( $nodeID );

        $result = array();
        $path = $this->tempFile();
        ( new eZContentUpload() )->handleLocalFile( $result, $path, 'auto', $node, 'Replaced', 'eng-US' );

        $this->assertSame( array(), $result['errors'] );
        $reloaded = eZContentObject::fetch( $object->attribute( 'id' ) );
        $this->assertGreaterThan( $oldVersion, (int)$reloaded->attribute( 'current_version' ) );
        $this->assertSame( 'Replaced', $this->englishName( $reloaded->attribute( 'id' ) ) );
        $dataMap = $reloaded->currentVersion()->dataMap();
        $this->assertSame( basename( $path ), $dataMap['file']->content()->attribute( 'original_filename' ) );
    }

    public function testHttpUploadLandsInTheNewVersion()
    {
        $this->logInAsAdministrator();
        $object = $this->fileObject( 'eng-US' );
        $nodeID = (int)$object->mainNodeID();
        $oldVersion = (int)$object->attribute( 'current_version' );
        $oldName = $this->storedFileName( $object->attribute( 'id' ), $oldVersion );

        $node = eZContentObjectTreeNode::fetch( $nodeID );
        $path = $this->tempFile();
        $upload = new eZContentUploadTestDouble( $path );
        $result = array();
        $draft = $upload->handleUpload( $result, 'UploadFile', 2, $node, 'Replaced', 'eng-US', false );

        $this->assertSame( array(), $result['errors'] );
        $newVersion = (int)$draft['contentobject_version'];
        $this->assertGreaterThan( $oldVersion, $newVersion );
        $this->assertSame( basename( $path ), $this->storedFileName( $object->attribute( 'id' ), $newVersion ) );
        // the published version still holds the old file
        $this->assertSame( $oldName, $this->storedFileName( $object->attribute( 'id' ), $oldVersion ) );
        $this->assertNotSame( basename( $path ), $oldName );
        // the name goes to the new version too, the published one keeps its own
        $this->assertSame( 'Upload access', $this->versionName( $object->attribute( 'id' ), $oldVersion ) );
        $this->assertSame( 'Replaced', $this->versionName( $object->attribute( 'id' ), $newVersion ) );
    }

    public function testHttpUploadOfANewObjectIsUnchanged()
    {
        $this->logInAsAdministrator();
        $path = $this->tempFile();
        $upload = new eZContentUploadTestDouble( $path );
        $result = array();
        $created = $upload->handleUpload( $result, 'UploadFile', 2, false, 'Fresh', 'eng-US', false );

        $this->assertSame( array(), $result['errors'] );
        $this->assertSame( basename( $path ), $this->storedFileName( $created['contentobject_id'], $created['contentobject_version'] ) );
    }

    private function logInAsAdministrator()
    {
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
    }

    private function versionName( $objectID, $version )
    {
        $object = eZContentObject::fetch( (int)$objectID );
        $dataMap = $object->version( (int)$version )->dataMap();
        return $dataMap['name']->attribute( 'data_text' );
    }

    private function storedFileName( $objectID, $version )
    {
        $object = eZContentObject::fetch( (int)$objectID );
        $dataMap = $object->version( (int)$version )->dataMap();
        $file = $dataMap['file']->content();
        return $file ? $file->attribute( 'original_filename' ) : null;
    }

    private function fileObject( $locale )
    {
        $object = new ezpObject( 'file', 2, 14, 1, $locale );
        $object->name = 'Upload access';
        $object->publish();
        return eZContentObject::fetch( $object->id );
    }

    private function englishName( $objectID )
    {
        $object = eZContentObject::fetch( (int)$objectID );
        $dataMap = $object->currentVersion()->dataMap();
        return $dataMap['name']->attribute( 'data_text' );
    }

    private function tempFile()
    {
        $path = sys_get_temp_dir() . '/upload-access-' . bin2hex( random_bytes( 4 ) ) . '.txt';
        file_put_contents( $path, "plain text\n" );
        $this->tempFiles[] = $path;
        return $path;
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

        $role = eZRole::create( 'Upload editor ' . $login );
        $role->store();
        $role->appendPolicy( 'content', 'read' );
        $role->appendPolicy( 'content', 'edit', array( 'Language' => array( $locale ) ) );
        $role->assignToUser( $userID );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userID );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userID ), $userID, eZUser::NO_SESSION_REGENERATE );
    }
}

/** An HTTP file whose store() copies, so no real upload is needed. */
class eZHTTPFileCopyDouble extends eZHTTPFile
{
    public function store( $sub_dir = false, $suffix = false, $mimeData = false )
    {
        $this->IsTemporary = false;
        $dir = eZSys::storageDirectory() . '/original/text';
        if ( !file_exists( $dir ) )
        {
            eZDir::mkdir( $dir, false, true );
        }
        $dest = $dir . '/' . bin2hex( random_bytes( 8 ) ) . '.txt';
        copy( $this->Filename, $dest );
        $this->Filename = $dest;
        return true;
    }
}

/** An upload that fetches its file from a local path instead of $_FILES. */
class eZContentUploadTestDouble extends eZContentUpload
{
    private $path;

    public function __construct( $path )
    {
        parent::__construct();
        $this->path = $path;
    }

    function fetchHTTPFile( $httpFileIdentifier, &$errors, &$file, &$mimeData )
    {
        $file = new eZHTTPFileCopyDouble( $httpFileIdentifier, array(
            'name' => basename( $this->path ),
            'type' => 'text/plain',
            'tmp_name' => $this->path,
            'size' => filesize( $this->path ),
        ) );
        $mimeData = eZMimeType::findByFileContents( basename( $this->path ) );
        return true;
    }
}
