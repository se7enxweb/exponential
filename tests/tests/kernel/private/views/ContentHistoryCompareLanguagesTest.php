<?php
/**
 * File containing the ContentHistoryCompareLanguagesTest class
 *
 * The comparison of two versions of content/history with a language per side (FromLanguage/ToLanguage) and the
 * requests that exist today (Language, CompareButton[n], nothing).
 *
 * Measured (read from the code, kernel/content/module.php and kernel/classes/ezcontentobject.php): there is no Language
 * limitation for content read/diff (read: Class, Section, Owner, Group, Node, Subtree and the states; diff: Class,
 * Section, Owner, Node, Subtree). An unknown locale maps to language ID 0 in checkAccessWithoutMemberGuard() and so
 * matches no Language limitation. FromLanguage/ToLanguage are not parameters of the history view, only of the
 * content/edit post action.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

use Exponential\View\Kernel\Content\History;

#[\PHPUnit\Framework\Attributes\Group('database')]
class ContentHistoryCompareLanguagesTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    /** @var eZUser|null the user to restore in tearDown() */
    private $previousUser;
    /** @var object the view under test */
    private $view;
    /** @var string[] the POST variables set by a test */
    private $posted = array();

    public function setUp(): void
    {
        parent::setUp();
        eZContentLanguage::addLanguage( 'ger-DE' );
        eZContentLanguage::addLanguage( 'fre-FR' );
        $this->previousUser = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
    }

    public function tearDown(): void
    {
        $this->clearPost();
        if ( $this->previousUser instanceof eZUser )
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        eZContentLanguage::clearPrioritizedLanguages();
        parent::tearDown();
    }

    public function testSameVersionTwoLanguages()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $tpl = $this->compare( $object, array( 'FromVersion' => $both, 'ToVersion' => $both, 'FromLanguage' => 'ger-DE', 'ToLanguage' => 'fre-FR' ) );
        $this->assertFalse( $this->view->refused );
        $this->assertSame( 'languages', $tpl->variable( 'compare_layout' ) );
        $this->assertSame( 'ger-DE', $tpl->variable( 'oldLanguage' ) );
        $this->assertSame( 'fre-FR', $tpl->variable( 'newLanguage' ) );
        $this->assertSame( array(), $tpl->variable( 'diff' ) );
    }

    public function testCrossLanguageCallsNoDiff()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $tpl = $this->compare( $object, array( 'FromVersion' => $both, 'ToVersion' => $both, 'FromLanguage' => 'ger-DE', 'ToLanguage' => 'fre-FR' ) );
        // every diff() call of the inline layout adds an entry; here none was made
        $this->assertSame( array(), $tpl->variable( 'diff' ) );
        $this->assertNotEmpty( $tpl->variable( 'compare_fields' ) );
        $tpl = $this->compare( $object, array( 'FromVersion' => $both, 'ToVersion' => $both, 'FromLanguage' => 'ger-DE', 'ToLanguage' => 'ger-DE' ) );
        $this->assertSame( array(), $tpl->variable( 'compare_fields' ) );
        $this->assertNotEmpty( $tpl->variable( 'diff' ) );
    }

    public function testFieldsCarryBothAttributes()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $tpl = $this->compare( $object, array( 'FromVersion' => $both, 'ToVersion' => $both, 'FromLanguage' => 'ger-DE', 'ToLanguage' => 'fre-FR' ) );
        $fields = $tpl->variable( 'compare_fields' );
        $this->assertSame( $this->classAttributeIDs( $object ), array_keys( $fields ) );
        foreach ( $fields as $id => $field )
        {
            $this->assertSame( $id, (int)$field['old']->attribute( 'contentclassattribute_id' ) );
            $this->assertSame( 'ger-DE', $field['old']->attribute( 'language_code' ) );
            $this->assertSame( 'fre-FR', $field['new']->attribute( 'language_code' ) );
            $this->assertArrayHasKey( 'identical', $field );
            $this->assertIsBool( $field['translatable'] );
        }
        $name = $fields[$this->classAttributeIDs( $object )[0]];
        $this->assertFalse( $name['identical'] );
    }

    public function testDifferentVersionAndLanguage()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $tpl = $this->compare( $object, array( 'FromVersion' => $germanOnly, 'ToVersion' => $both, 'FromLanguage' => 'ger-DE', 'ToLanguage' => 'fre-FR' ) );
        $this->assertFalse( $this->view->refused );
        $this->assertSame( 'languages', $tpl->variable( 'compare_layout' ) );
        $this->assertSame( $germanOnly, (int)$tpl->variable( 'oldVersion' ) );
        $this->assertSame( $both, (int)$tpl->variable( 'newVersion' ) );
        $this->assertSame( array(), $tpl->variable( 'diff' ) );

        // the same language on both sides is a diff
        $tpl = $this->compare( $object, array( 'FromVersion' => $germanOnly, 'ToVersion' => $both, 'FromLanguage' => 'ger-DE', 'ToLanguage' => 'ger-DE' ) );
        $this->assertSame( 'inline', $tpl->variable( 'compare_layout' ) );
        $this->assertSame( $this->classAttributeIDs( $object ), array_keys( $tpl->variable( 'diff' ) ) );
    }

    public function testOnlyOneSideGivenTheOtherIsItsInitialLanguage()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $tpl = $this->compare( $object, array( 'FromVersion' => $germanOnly, 'ToVersion' => $both, 'ToLanguage' => 'fre-FR' ) );
        $this->assertFalse( $this->view->refused );
        $this->assertSame( 'ger-DE', $tpl->variable( 'oldLanguage' ) );
        $this->assertSame( 'fre-FR', $tpl->variable( 'newLanguage' ) );
        $this->assertSame( 'languages', $tpl->variable( 'compare_layout' ) );
    }

    public function testRefusalNamesOnlyCleanLocales()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $this->compare( $object, array( 'FromVersion' => $both, 'ToVersion' => $both, 'FromLanguage' => "ger-DE\n<b>x", 'ToLanguage' => 'ger-DE' ) );
        $this->assertSame( 'diff-language', $this->view->refused['action'] );
        $this->assertSame( array( 'ger-DEbx' ), $this->view->refused['language'] );
    }

    /** @return int[] the ids of the class attributes of the folder, in the order the diff lists them */
    private function classAttributeIDs( eZContentObject $object )
    {
        $ids = array();
        foreach ( $object->currentVersion()->dataMap() as $attribute )
            $ids[] = (int)$attribute->attribute( 'contentclassattribute_id' );
        return $ids;
    }

    public function testOldRequestsKeepWorking()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $pair = array( 'FromVersion' => $germanOnly, 'ToVersion' => $both );

        $tpl = $this->compare( $object, $pair + array( 'Language' => 'ger-DE' ) );
        $this->assertSame( 'inline', $tpl->variable( 'compare_layout' ) );
        $this->assertSame( $this->classAttributeIDs( $object ), array_keys( $tpl->variable( 'diff' ) ) );
        $this->assertSame( array( 'ger-DE', 'ger-DE' ), array( $tpl->variable( 'oldLanguage' ), $tpl->variable( 'newLanguage' ) ) );
        $this->assertSame( 'ger-DE', $tpl->variable( 'diff_language' ) );

        // a language the version lacks still falls back, for the bare Language
        $tpl = $this->compare( $object, $pair + array( 'Language' => 'fre-FR' ) );
        $this->assertFalse( $this->view->refused );
        $this->assertSame( 'inline', $tpl->variable( 'compare_layout' ) );
        // fre-FR exists in the newer version only; the older side shows what it really read
        $this->assertSame( 'ger-DE', $tpl->variable( 'oldLanguage' ) );
        $this->assertSame( 'fre-FR', $tpl->variable( 'newLanguage' ) );

        $tpl = $this->compare( $object, $pair );
        $this->assertSame( 'inline', $tpl->variable( 'compare_layout' ) );
        $this->assertSame( $this->classAttributeIDs( $object ), array_keys( $tpl->variable( 'diff' ) ) );
        $this->assertSame( array( 'ger-DE', 'fre-FR' ), array( $tpl->variable( 'oldLanguage' ), $tpl->variable( 'newLanguage' ) ) ); // each version's initial language
        $this->assertFalse( $tpl->variable( 'diff_language' ) );

        $tpl = $this->compare( $object, array( 'CompareButton' => array( $germanOnly => 'x' ) ) );
        $this->assertSame( 'inline', $tpl->variable( 'compare_layout' ) );
        $this->assertSame( $this->classAttributeIDs( $object ), array_keys( $tpl->variable( 'diff' ) ) );
        $this->assertSame( array( 'ger-DE', 'fre-FR' ), array( $tpl->variable( 'oldLanguage' ), $tpl->variable( 'newLanguage' ) ) );
        $this->assertFalse( $tpl->variable( 'diff_language' ) );
    }

    public function testVersionWithoutTheTranslationRefused()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $tpl = $this->compare( $object, array( 'FromVersion' => $germanOnly, 'ToVersion' => $both, 'FromLanguage' => 'fre-FR', 'ToLanguage' => 'fre-FR' ) );
        $refused = $this->view->refused;
        $this->assertSame( 'diff-language', $refused['action'] );
        $this->assertSame( array( $germanOnly ), $refused['versions'] );
        $this->assertSame( array( 'fre-FR' ), $refused['language'] );
        $this->assertFalse( $tpl->hasVariable( 'diff' ) );
    }

    public function testVersionTheUserMayNotSeeRefused()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $tpl = $this->compare( $object, array( 'FromVersion' => $germanOnly, 'ToVersion' => $both, 'FromLanguage' => 'fre-FR', 'ToLanguage' => 'fre-FR' ),
                               array( $both ) );
        // the version the user may not see is refused as such, not for its missing language
        $this->assertSame( 'diff', $this->view->refused['action'] );
        $this->assertSame( array( $germanOnly ), $this->view->refused['versions'] );
        $this->assertFalse( $tpl->hasVariable( 'diff' ) );
    }

    public function testNoDiffRightIsAccessDenied()
    {
        list( $object, $both, $germanOnly ) = $this->object();
        $this->logInWithoutDiff();
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $this->assertFalse( (bool)$object->attribute( 'can_diff' ) );
        $tpl = $this->compare( $object, array( 'FromVersion' => $germanOnly, 'ToVersion' => $both ) );
        $this->assertSame( 1, $this->view->errors, 'handleError() is called' );
        $this->assertFalse( $tpl->hasVariable( 'diff' ) );
    }

    private function clearPost()
    {
        foreach ( $this->posted as $name )
            unset( $_POST[$name] );
        $this->posted = array();
    }

    /**
     * Runs compare() of a view with the POST variables given; $seen are the versions the user may see
     * (all of the object's by default).
     */
    private function compare( eZContentObject $object, array $post, ?array $seen = null )
    {
        $http = eZHTTPTool::instance();
        $this->clearPost();
        foreach ( $post as $name => $value )
        {
            $http->setPostVariable( $name, $value );
            $this->posted[] = $name;
        }
        if ( !isset( $post['DiffButton'] ) && !isset( $post['CompareButton'] ) )
        {
            $http->setPostVariable( 'DiffButton', 'x' );
            $this->posted[] = 'DiffButton';
        }
        $tpl = eZTemplate::factory();
        // the factory's template is shared: forget what an earlier comparison set
        foreach ( array( 'diff', 'compare_layout', 'oldLanguage', 'newLanguage', 'diff_language', 'compare_fields' ) as $name )
            $tpl->unsetVariable( $name );
        $module = new class
        {
            public $errors = 0;
            public function handleError()
            {
                $this->errors++;
                return 'error';
            }
        };
        $view = ( new ReflectionClass( History::class ) )->newInstanceWithoutConstructor();
        $set = function ( $name, $value ) use ( $view )
        {
            $property = new ReflectionProperty( History::class, $name );
            $property->setValue( $view, $value );
        };
        $versions = array();
        foreach ( $object->versions() as $version )
            $versions[] = (int)$version->attribute( 'version' );
        $set( 'tpl', $tpl );
        $set( 'http', $http );
        $set( 'module', $module );
        $set( 'object', $object );
        $set( 'canEdit', true );
        $set( 'canRead', true );
        $set( 'userID', (int)eZUser::currentUserID() );
        $set( 'contentVersions', $seen === null ? $versions : $seen );

        $method = new ReflectionMethod( History::class, 'compare' );
        $method->invoke( $view );

        $refused = new ReflectionProperty( History::class, 'refused' );
        $this->view = new class( $refused->getValue( $view ), $module ) { public $refused; private $m;
            public function __construct( $r, $m ) { $this->refused = $r; $this->m = $m; }
            public function __get( $n ) { return $n === 'errors' ? $this->m->errors : null; } };
        return $tpl;
    }

    /**
     * A folder with two versions: 1 in German only, 2 (made by the translation) in German and French.
     *
     * @return array array( object, version with both languages, an older version with German only )
     */
    private function object()
    {
        $object = new ezpObject( 'folder', 2, 14, 1, 'ger-DE' );
        $object->name = 'Vergleich';
        $object->publish();
        $germanOnly = (int)eZContentObject::fetch( $object->id )->attribute( 'current_version' );
        $object->addTranslation( 'fre-FR', array( 'name' => 'Comparaison' ) );
        $object->refresh();
        $fetched = eZContentObject::fetch( $object->id );
        $both = 0;
        foreach ( $fetched->versions() as $version )
        {
            if ( in_array( 'fre-FR', $version->translationList( false, false ) ?: array(), true ) )
                $both = max( $both, (int)$version->attribute( 'version' ) );
        }
        return array( $fetched, $both, $germanOnly );
    }

    private function logInWithoutDiff()
    {
        $userObject = eZContentClass::fetchByIdentifier( 'user' )->instantiate( 14 );
        $userID = (int)$userObject->attribute( 'id' );
        $login = 'reader-' . bin2hex( random_bytes( 4 ) );
        $user = eZUser::fetch( $userID ) ?: eZUser::create( $userID );
        $user->setAttribute( 'login', $login );
        $user->setAttribute( 'email', $login . '@example.invalid' );
        $user->setAttribute( 'password_hash', eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) );
        $user->setAttribute( 'password_hash_type', eZUser::hashType() );
        $user->store();
        $setting = eZUserSetting::fetch( $userID ) ?: eZUserSetting::create( $userID, 1 );
        $setting->setAttribute( 'is_enabled', 1 );
        $setting->store();
        $role = eZRole::create( 'Reader ' . $login );
        $role->store();
        $role->appendPolicy( 'content', 'read' );
        $role->assignToUser( $userID );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userID );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userID ), $userID, eZUser::NO_SESSION_REGENERATE );
    }
}
