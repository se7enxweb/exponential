<?php
/**
 * eZContentObjectPackageHandler::installContentObjects() resolves the references of every object it installed: the
 * remote id of an embedded object or of a link in a text becomes the local id, and the relation is made. The names of
 * the object files do not matter, and an installation that stops to ask what to do and goes on covers all its objects.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentObjectPackageHandlerReferencesTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false;

    private $root;

    private $previousUser;

    /** @var string the language of the folders */
    private $language;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousUser = eZUser::currentUser();
        $admin = eZUser::fetchByName( 'admin' );
        eZUser::setCurrentlyLoggedInUser( $admin, $admin->attribute( 'contentobject_id' ) );
        $this->root = eZSys::rootDir() . '/var/tmp/package-references-test-' . getmypid() . '-' . mt_rand();
        mkdir( $this->root . '/ezcontentobject', 0777, true );
    }

    protected function tearDown(): void
    {
        // the tests of a class share its database
        foreach ( eZDB::instance()->arrayQuery( "SELECT id FROM ezcontentobject WHERE remote_id LIKE 'ref-%'" ) as $row )
            eZContentObject::fetch( $row['id'] )->purge();
        if ( $this->root )
            eZDir::recursiveDelete( $this->root );
        if ( $this->previousUser )
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ) );
        parent::tearDown();
    }

    /** What the handler needs of a package. */
    private function package()
    {
        return new class( $this->root ) {
            private $root;
            public function __construct( $root ) { $this->root = $root; }
            public function path() { return $this->root; }
            public function attribute( $name ) { return $name === 'name' ? 'references_test' : null; }
            public function fetchDOMFromFile( $path )
            {
                $dom = new DOMDocument( '1.0', 'utf-8' );
                return $dom->load( $path ) ? $dom : false;
            }
        };
    }

    /**
     * Three folders as object files, each with an embed of the next one by remote id; the folders themselves are gone.
     *
     * @param string[] $fileNames file name by remote id
     * @param string[] $keep remote ids of folders that stay in the database
     * @return DOMNodeList the object-file nodes
     */
    private function objectFiles( array $fileNames, array $keep = array() )
    {
        $remoteIDs = array_keys( $fileNames );
        $list = new DOMDocument( '1.0', 'utf-8' );
        $listNode = $list->appendChild( $list->createElement( 'object-files-list' ) );
        $objects = array();
        foreach ( $remoteIDs as $i => $remoteID )
        {
            $target = $remoteIDs[( $i + 1 ) % count( $remoteIDs )];
            $object = eZContentFunctions::createAndPublishObject( array(
                'parent_node_id' => 2, 'class_identifier' => 'folder', 'remote_id' => $remoteID,
                'attributes' => array( 'name' => "Folder $remoteID" ) ) );
            self::assertInstanceOf( 'eZContentObject', $object );
            $nodeID = $object->attribute( 'main_node_id' );
            $this->language = $object->attribute( 'initial_language_code' );
            $node = $object->serialize( $this->package(), true, array( 'node_assignment' => 'main', 'language_array' => array( $this->language ) ),
                                        array( $nodeID => $nodeID ), array( $nodeID => $nodeID ) );
            self::assertInstanceOf( 'DOMElement', $node );
            $file = new DOMDocument( '1.0', 'utf-8' );
            $file->appendChild( $file->importNode( $node, true ) );
            $xpath = new DOMXPath( $file );
            $attribute = $xpath->query( "//*[@*[local-name() = 'identifier'] = 'short_description']" )->item( 0 );
            self::assertInstanceOf( 'DOMElement', $attribute );
            while ( $attribute->firstChild )
                $attribute->removeChild( $attribute->firstChild );
            $attribute->appendChild( $file->createElement( 'section' ) )->appendChild( $file->createElement( 'paragraph' ) )
                ->appendChild( $file->createElement( 'embed' ) )->setAttribute( 'object_remote_id', $target );
            $file->save( $this->root . '/ezcontentobject/' . $fileNames[$remoteID] );
            $listNode->appendChild( $list->createElement( 'object-file' ) )->setAttribute( 'filename', $fileNames[$remoteID] );
            $objects[$remoteID] = $object;
        }
        foreach ( $objects as $remoteID => $object )
        {
            if ( !in_array( $remoteID, $keep ) )
                $object->purge();
        }
        eZContentObject::clearCache();
        return $listNode->getElementsByTagName( 'object-file' );
    }

    private function parameters( array $more = array() )
    {
        return $more + array( 'site_access_map' => array( '*' => false ), 'top_nodes_map' => array( '*' => 2 ),
                              'design_map' => array( '*' => false ), 'language_map' => array( $this->language => $this->language ),
                              'user_id' => eZUser::currentUserID() );
    }

    private function install( $objectFiles, array &$parameters )
    {
        $handler = new eZContentObjectPackageHandler();
        $handler->Package = $this->package();
        return $handler->installContentObjects( $objectFiles, null, $parameters );
    }

    private function assertReferencesResolved( array $remoteIDs, array $skipped = array() )
    {
        eZContentObject::clearCache();
        foreach ( $remoteIDs as $i => $remoteID )
        {
            if ( in_array( $remoteID, $skipped ) )
                continue;
            $target = eZContentObject::fetchByRemoteID( $remoteIDs[( $i + 1 ) % count( $remoteIDs )] );
            $object = eZContentObject::fetchByRemoteID( $remoteID );
            self::assertInstanceOf( 'eZContentObject', $object, $remoteID );
            $dataMap = $object->dataMap();
            $text = $dataMap['short_description']->attribute( 'data_text' );
            self::assertStringNotContainsString( 'object_remote_id', $text, $remoteID );
            self::assertStringContainsString( 'object_id="' . $target->attribute( 'id' ) . '"', $text, $remoteID );
            $related = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS count FROM ezcontentobject_link WHERE from_contentobject_id = '
                . (int)$object->attribute( 'id' ) . ' AND to_contentobject_id = ' . (int)$target->attribute( 'id' ) );
            self::assertSame( 1, (int)$related[0]['count'], "relation of $remoteID" );
        }
    }

    public static function fileNames()
    {
        return array(
            'named after the remote id' => array( array( 'ref-a' => 'object-ref-a.xml', 'ref-b' => 'object-ref-b.xml', 'ref-c' => 'object-ref-c.xml' ) ),
            'the first one has another name' => array( array( 'ref-a' => 'object-41.xml', 'ref-b' => 'object-ref-b.xml', 'ref-c' => 'object-ref-c.xml' ) ),
            'one in the middle has another name' => array( array( 'ref-a' => 'object-ref-a.xml', 'ref-b' => 'object-42.xml', 'ref-c' => 'object-ref-c.xml' ) ),
            'none is named after it' => array( array( 'ref-a' => 'folder one.xml', 'ref-b' => 'object-ref-a.xml', 'ref-c' => 'object-42.xml' ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fileNames')]
    public function testFileNamesDoNotMatter( array $fileNames )
    {
        $files = $this->objectFiles( $fileNames );
        $parameters = $this->parameters();
        self::assertTrue( $this->install( $files, $parameters ) );
        $this->assertReferencesResolved( array_keys( $fileNames ) );
        self::assertArrayNotHasKey( 'installed-objects', $parameters );
    }

    public static function actions()
    {
        return array( 'skip' => array( eZContentObject::PACKAGE_SKIP ), 'replace' => array( eZContentObject::PACKAGE_REPLACE ),
                      'new' => array( eZContentObject::PACKAGE_NEW ), 'update' => array( eZContentObject::PACKAGE_UPDATE ) );
    }

    /** The second folder is there already: the installation stops, asks, and goes on with the answer in a new call. */
    #[\PHPUnit\Framework\Attributes\DataProvider('actions')]
    public function testInstallationThatStopsAndGoesOn( $action )
    {
        $names = array( 'ref-a' => 'object-41.xml', 'ref-b' => 'object-42.xml', 'ref-c' => 'object-ref-c.xml' );
        $files = $this->objectFiles( $names, array( 'ref-b' ) );
        $parameters = $this->parameters();
        self::assertFalse( $this->install( $files, $parameters ) );
        self::assertSame( 'ref-b', $parameters['error']['element_id'] );
        self::assertSame( eZContentObject::PACKAGE_ERROR_EXISTS, $parameters['error']['error_code'] );
        self::assertArrayHasKey( $action, $parameters['error']['actions'] );
        self::assertSame( array( 'ref-a' ), $parameters['installed-objects'] );

        // as the installation wizard keeps the parameters between two requests
        $parameters = unserialize( serialize( $parameters ) );
        $parameters['error']['choosen_action'] = $action;
        self::assertTrue( $this->install( $files, $parameters ), print_r( $parameters['error'], true ) );
        // a skipped folder stays as it is, without the text of the package
        $this->assertReferencesResolved( array_keys( $names ), $action === eZContentObject::PACKAGE_SKIP ? array( 'ref-b' ) : array() );
        self::assertArrayNotHasKey( 'installed-objects', $parameters );
    }

    /** What an installation that was given up left behind is not part of the next one. */
    public function testNewInstallationStartsWithAnEmptyList()
    {
        $names = array( 'ref-a' => 'object-41.xml', 'ref-b' => 'object-42.xml' );
        $files = $this->objectFiles( $names );
        $parameters = $this->parameters( array( 'installed-objects' => array( 'something-else' ) ) );
        self::assertTrue( $this->install( $files, $parameters ) );
        $this->assertReferencesResolved( array_keys( $names ) );
        self::assertArrayNotHasKey( 'installed-objects', $parameters );
    }
}
