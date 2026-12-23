<?php
/**
 * The server functions of the administration's editing behind the ezjscore/call policy, and the AJAX uploader's
 * check of the draft it uploads for.
 *
 *  SP-01  [ezjscServer_ezajaxuploader] RequirePolicy=enabled, Functions[]=ezajaxuploader, listed in FunctionList[]
 *  SP-02  [ezjscServer_ezoe] Functions[]=ezoe with RequirePolicy=enabled, i18n public; ezoe in FunctionList[]
 *  SP-03  without the policy ezajaxuploader and ezoe::browse/bookmarks are refused with 403 ('policy-required'),
 *         ezoe::i18n (the packer's translations) is not; with it they are accepted
 *  SP-04  the uploader stores a file only for the user's own draft of an object it may edit: another user's draft,
 *         a published version and an object the user may not edit are refused
 *
 * Run: php vendor/bin/phpunit tests/tests/extension/ezjscore/ezjscServerShippedPoliciesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

$ezjscoreRoot = dirname( __DIR__, 4 ) . '/extension/ezjscore';
require_once $ezjscoreRoot . '/classes/ezjscserverrouter.php';
require_once $ezjscoreRoot . '/classes/ezjscserverfunctions.php';
require_once $ezjscoreRoot . '/classes/ezjscserverfunctionsajaxuploader.php';
require_once $ezjscoreRoot . '/classes/ajaxuploader/ezpajaxuploaderhandlerinterface.php';
require_once $ezjscoreRoot . '/classes/ajaxuploader/ezprelationlistajaxuploader.php';
require_once $ezjscoreRoot . '/classes/ajaxuploader/ezprelationajaxuploader.php';
require_once dirname( __DIR__, 4 ) . '/extension/ezoe/classes/ezoeserverfunctions.php';
unset( $ezjscoreRoot );

/** A router whose policy check answers from a fixed value and records what it was asked */
class ezjscShippedPoliciesTestRouter extends ezjscServerRouter
{
    /** @var bool */
    public static $access = false;

    /** @var array */
    public static $asked = array();

    public static function hasAccess( $requiredFunctions, $functionName = null )
    {
        self::$asked[] = $requiredFunctions;
        return self::$access;
    }
}

/** The draft check of the relation list uploader, without a database */
class ezjscShippedPoliciesTestListHandler extends ezpRelationListAjaxUploader
{
    /** @var int */
    public $userID = 14;

    public function __construct( $attribute )
    {
        $this->attribute = $attribute;
    }

    protected function currentUserID()
    {
        return $this->userID;
    }

    public function target()
    {
        return $this->canEditTarget();
    }
}

/** The same for the single relation uploader, through canUpload() after its content/create check */
class ezjscShippedPoliciesTestHandler extends ezpRelationAjaxUploader
{
    /** @var int */
    public $userID = 14;

    public function __construct( $attribute )
    {
        $this->attribute = $attribute;
    }

    protected function currentUserID()
    {
        return $this->userID;
    }

    public function target()
    {
        return $this->canEditTarget();
    }
}

/** A version stand-in */
class ezjscShippedPoliciesTestVersion extends eZContentObjectVersion
{
    /** @var array */
    public $values = array();

    public function __construct( array $values )
    {
        $this->values = $values;
    }

    function attribute( $attr, $noFunction = false )
    {
        return isset( $this->values[$attr] ) ? $this->values[$attr] : null;
    }
}

/** An object stand-in: its versions and its answer to the edit check */
class ezjscShippedPoliciesTestObject extends eZContentObject
{
    /** @var array version number => ezjscShippedPoliciesTestVersion */
    public $versions = array();

    /** @var bool */
    public $editable = true;

    /** @var array the versions editAccess() was asked for */
    public $asked = array();

    public function __construct()
    {
    }

    function version( $version, $asObject = true )
    {
        return isset( $this->versions[$version] ) ? $this->versions[$version] : null;
    }

    function editAccess( $version = null, $language = false, $userID = false )
    {
        $this->asked[] = $version;
        return $this->editable;
    }
}

/** An attribute stand-in: the object and the version number it belongs to */
class ezjscShippedPoliciesTestAttribute
{
    /** @var array */
    public $values;

    public function __construct( array $values )
    {
        $this->values = $values;
    }

    public function attribute( $name )
    {
        return isset( $this->values[$name] ) ? $this->values[$name] : null;
    }
}

class ezjscServerShippedPoliciesTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    protected $cwd;

    protected function setUp(): void
    {
        $this->cwd = getcwd();
        chdir( dirname( __DIR__, 4 ) );
        $ini = eZINI::instance( 'ezjscore.ini' );
        $ini->setReadOnlySettingsCheck( false );
        $ini->setVariables( eZINI::fetchFromFile( 'extension/ezjscore/settings/ezjscore.ini' )->groups() );
        $ezoe = eZINI::fetchFromFile( 'extension/ezoe/settings/ezjscore.ini.append.php' );
        $ini->setVariable( 'ezjscServer', 'FunctionList',
                           array_merge( (array)$ini->variable( 'ezjscServer', 'FunctionList' ), (array)$ezoe->variable( 'ezjscServer', 'FunctionList' ) ) );
        foreach ( $ezoe->group( 'ezjscServer_ezoe' ) as $name => $value )
            $ini->setVariable( 'ezjscServer_ezoe', $name, $value );
        ezjscShippedPoliciesTestRouter::$access = false;
        ezjscShippedPoliciesTestRouter::$asked = array();
    }

    protected function tearDown(): void
    {
        eZINI::resetInstance( 'ezjscore.ini' );
        chdir( $this->cwd );
    }

    /** SP-01, SP-02 */
    public function testShippedSettings()
    {
        $ini = eZINI::instance( 'ezjscore.ini' );
        $this->assertSame( 'enabled', $ini->variable( 'ezjscServer_ezajaxuploader', 'RequirePolicy' ) );
        $this->assertSame( array( 'ezajaxuploader' ), $ini->variable( 'ezjscServer_ezajaxuploader', 'Functions' ) );
        $this->assertSame( 'enabled', $ini->variable( 'ezjscServer_ezoe', 'RequirePolicy' ) );
        $this->assertSame( array( 'ezoe' ), $ini->variable( 'ezjscServer_ezoe', 'Functions' ) );
        $this->assertSame( array( 'i18n' ), $ini->variable( 'ezjscServer_ezoe', 'PublicFunctions' ) );
        foreach ( array( 'ezajaxuploader', 'ezoe', 'ezjscnode' ) as $name )
            $this->assertContains( $name, $ini->variable( 'ezjscServer', 'FunctionList' ), "the role editor offers $name" );
    }

    public static function guardedCalls()
    {
        return array(
            'uploader form' => array( 'ezajaxuploader::uploadform::ezobjectrelationlist', 'ezajaxuploader' ),
            'uploader upload' => array( 'ezajaxuploader::upload::ezobjectrelationlist', 'ezajaxuploader' ),
            'uploader preview' => array( 'ezajaxuploader::preview::ezobjectrelationlist', 'ezajaxuploader' ),
            'oe browse' => array( 'ezoe::browse::2::0::10', 'ezoe' ),
            'oe bookmarks' => array( 'ezoe::bookmarks::0::10::tree', 'ezoe' ),
        );
    }

    /**
     * SP-03
     * @dataProvider guardedCalls
     */
    #[PHPUnit\Framework\Attributes\DataProvider( 'guardedCalls' )]
    public function testGuardedWithoutAndWithThePolicy( $call, $function )
    {
        $this->assertNull( ezjscShippedPoliciesTestRouter::getInstance( explode( '::', $call ), true, true, $refusal ) );
        $this->assertSame( 'policy-required', $refusal );
        $this->assertSame( array( array( $function ) ), ezjscShippedPoliciesTestRouter::$asked );
        $this->assertSame( 403, ezjscServerRouter::refusedStatus( array( $refusal ) ) );

        ezjscShippedPoliciesTestRouter::$access = true;
        $this->assertInstanceOf( 'ezjscServerRouter', ezjscShippedPoliciesTestRouter::getInstance( explode( '::', $call ), true, true, $refusal ) );
        $this->assertNull( $refusal );
    }

    /** SP-03: the packer generates the editor's translations for every user */
    public function testOnlineEditorTranslationsStayPublic()
    {
        $packed = ezjscShippedPoliciesTestRouter::getInstance( array( 'ezoe', 'i18n', 'eng-GB' ) );
        $this->assertInstanceOf( 'ezjscServerRouter', $packed );
        $this->assertTrue( $packed->hasFunction() );
        $this->assertSame( array(), ezjscShippedPoliciesTestRouter::$asked );
    }

    /**
     * @param int $status
     * @param int $creator
     * @param bool $editable
     * @return array attribute, object
     */
    protected static function draftFor( $status, $creator, $editable = true )
    {
        $object = new ezjscShippedPoliciesTestObject();
        $object->editable = $editable;
        $object->versions[3] = new ezjscShippedPoliciesTestVersion( array( 'status' => $status, 'creator_id' => $creator, 'version' => 3 ) );
        return array( new ezjscShippedPoliciesTestAttribute( array( 'object' => $object, 'version' => 3 ) ), $object );
    }

    /** SP-04 */
    public function testUploaderStoresOnlyForTheUsersOwnEditableDraft()
    {
        foreach ( array( 'ezjscShippedPoliciesTestListHandler', 'ezjscShippedPoliciesTestHandler' ) as $handlerClass )
        {
            list( $attribute, $object ) = self::draftFor( eZContentObjectVersion::STATUS_DRAFT, 14 );
            $handler = new $handlerClass( $attribute );
            $this->assertTrue( $handler->target(), "$handlerClass: the own draft" );
            $this->assertSame( array( $object->versions[3] ), $object->asked, 'asked like content/edit, with the version' );

            list( $attribute ) = self::draftFor( eZContentObjectVersion::STATUS_INTERNAL_DRAFT, 14 );
            $this->assertTrue( ( new $handlerClass( $attribute ) )->target(), "$handlerClass: the own internal draft" );

            list( $attribute ) = self::draftFor( eZContentObjectVersion::STATUS_DRAFT, 15 );
            $this->assertFalse( ( new $handlerClass( $attribute ) )->target(), "$handlerClass: another user's draft" );

            list( $attribute ) = self::draftFor( eZContentObjectVersion::STATUS_PUBLISHED, 14 );
            $this->assertFalse( ( new $handlerClass( $attribute ) )->target(), "$handlerClass: a published version" );

            list( $attribute ) = self::draftFor( eZContentObjectVersion::STATUS_DRAFT, 14, false );
            $this->assertFalse( ( new $handlerClass( $attribute ) )->target(), "$handlerClass: an object the user may not edit" );

            $missing = new ezjscShippedPoliciesTestAttribute( array( 'object' => null, 'version' => 3 ) );
            $this->assertFalse( ( new $handlerClass( $missing ) )->target(), "$handlerClass: no object" );
            list( $attribute ) = self::draftFor( eZContentObjectVersion::STATUS_DRAFT, 14 );
            $attribute->values['version'] = 4;
            $this->assertFalse( ( new $handlerClass( $attribute ) )->target(), "$handlerClass: no such version" );
        }
    }

    /** SP-04: the check runs in canUpload(), which upload() asks before it stores the file */
    public function testUploadAsksCanUploadBeforeStoring()
    {
        $code = (string)file_get_contents( dirname( __DIR__, 4 ) . '/extension/ezjscore/classes/ezjscserverfunctionsajaxuploader.php' );
        $start = strpos( $code, 'static function upload(' );
        $this->assertNotFalse( $start );
        $body = substr( $code, $start );
        $this->assertLessThan( strpos( $body, '$file->store(' ), strpos( $body, '$handler->canUpload()' ) );
        foreach ( array( 'ezprelationlistajaxuploader.php', 'ezprelationajaxuploader.php' ) as $file )
        {
            $handler = (string)file_get_contents( dirname( __DIR__, 4 ) . '/extension/ezjscore/classes/ajaxuploader/' . $file );
            $this->assertMatchesRegularExpression( '/function canUpload\(\)[\s\S]*?canEditTarget\(\)/', $handler, $file );
        }
    }
}
