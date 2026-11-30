<?php
/**
 * Event kinds of packages (doc/eng-us/features/6.0/graphql.md, "Event kinds of packages"): the names a kind, a
 * namespace and a core kind have, the interface expGraphQLEventExtension, and the registry expGraphQLEventKinds that
 * collects the declarations of the available schema extensions, refuses the ones it cannot accept with a reason, and
 * filters the fields of an event by its declaration.
 *
 * No database, no GraphQL library.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/graphql/expGraphQLEventKindsTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLEventKindsTest extends PHPUnit\Framework\TestCase
{
    protected static function fixture( ?array $kinds = null, $name = 'test/events' )
    {
        if ( interface_exists( 'expGraphQLEventExtension' ) )
            require_once __DIR__ . '/fixtures/expGraphQLEventKindsFixtureExtension.php';
        if ( !class_exists( 'expGraphQLEventKindsFixtureExtension', false ) )
            self::fail( 'the interface expGraphQLEventExtension is missing' );
        return new expGraphQLEventKindsFixtureExtension( $kinds, $name );
    }

    protected function tearDown(): void
    {
        if ( class_exists( 'expGraphQLEventKinds' ) )
            expGraphQLEventKinds::setCurrent( null );
    }

    public function testPackageKindPattern()
    {
        $this->assertTrue( expGraphQLEvents::isPackageKind( 'newsletter.subscription.confirmed' ) );
        $this->assertTrue( expGraphQLEvents::isPackageKind( 'shop2.order.paid' ) );
        foreach ( array( 'confirmed', 'publish', 'ping', 'Newsletter.x', 'a_b.c', 'a..b', 'a.', '.a', 'a.2b', 'newsletter.*', 'a-b.c', '' ) as $name )
            $this->assertFalse( expGraphQLEvents::isPackageKind( $name ), $name );
        $this->assertTrue( expGraphQLEvents::isPackageKind( 'a.' . str_repeat( 'b', 62 ) ), '64 characters' );
        $this->assertFalse( expGraphQLEvents::isPackageKind( 'a.' . str_repeat( 'b', 63 ) ), '65 characters' );

        $this->assertTrue( expGraphQLEvents::isNamespacePattern( 'newsletter.*' ) );
        $this->assertTrue( expGraphQLEvents::isNamespacePattern( 'newsletter.subscription.*' ) );
        foreach ( array( '*', 'newsletter*', 'newsletter', 'newsletter.', '.*', 'News.*', 'a.*.b' ) as $name )
            $this->assertFalse( expGraphQLEvents::isNamespacePattern( $name ), $name );

        $this->assertTrue( expGraphQLEvents::isCoreKind( 'mutation' ) );
        $this->assertTrue( expGraphQLEvents::isCoreKind( 'publish' ) );
        $this->assertFalse( expGraphQLEvents::isCoreKind( 'ping' ), 'ping is a test event, never in the journal' );
        $this->assertFalse( expGraphQLEvents::isCoreKind( 'newsletter.x' ) );

        $this->assertTrue( expGraphQLEvents::inNamespace( 'newsletter.subscription.confirmed', 'newsletter.*' ) );
        $this->assertTrue( expGraphQLEvents::inNamespace( 'newsletter.subscription.confirmed', 'newsletter.subscription.*' ) );
        $this->assertFalse( expGraphQLEvents::inNamespace( 'newsletters.x', 'newsletter.*' ) );
        $this->assertFalse( expGraphQLEvents::inNamespace( 'publish', 'newsletter.*' ) );
    }

    public function testFixtureImplementsTheInterface()
    {
        $this->assertTrue( interface_exists( 'expGraphQLEventExtension' ) );
        $fixture = self::fixture();
        $this->assertInstanceOf( 'expGraphQLEventExtension', $fixture );
        $this->assertInstanceOf( 'expGraphQLSchemaExtension', $fixture );
    }

    public function testAKindIsKnownWhileItsExtensionIsAvailable()
    {
        $kinds = expGraphQLEventKinds::fromExtensions( array( self::fixture() ) );
        $this->assertSame( array( 'test.thing.happened', 'test.account.changed' ), array_keys( $kinds->known() ) );
        $thing = $kinds->definition( 'test.thing.happened' );
        $this->assertSame( 'test/events', $thing['extension'] );
        $this->assertSame( 'A thing happened to the content.', $thing['description'] );
        $this->assertTrue( $thing['object'] );
        $this->assertNull( $thing['policy'] );
        $this->assertSame( array( 'listId' => 'int', 'state' => 'string', 'confirmed' => 'bool', 'tagIds' => 'int[]', 'labels' => 'string[]' ), $thing['fields'] );
        $this->assertSame( array( 'user', 'selfedit' ), $kinds->definition( 'test.account.changed' )['policy'] );
        $this->assertNull( $kinds->definition( 'test.other' ) );
        $this->assertNull( $kinds->definition( 'publish' ), 'a core kind is not a package kind' );
        $this->assertSame( array(), $kinds->refused() );
        $this->assertSame( array( 'test.*' ), $kinds->namespaces() );

        // an extension that is not available here contributes nothing; an extension without the interface neither
        $off = self::fixture();
        $off->available = false;
        $this->assertSame( array(), expGraphQLEventKinds::fromExtensions( array( $off ) )->known() );
        $this->assertSame( array(), expGraphQLEventKinds::fromExtensions( array( new expGraphQLEventKindsTestPlainExtension() ) )->known() );
        $this->assertTrue( expGraphQLEventKinds::fromExtensions( array() )->isEmpty() );
    }

    public function testRefusedDeclarationsAndTheirReasons()
    {
        $fields21 = array();
        for ( $i = 1; $i <= 21; $i++ )
            $fields21['f' . $i] = 'int';
        $kinds = expGraphQLEventKinds::fromExtensions( array(
            self::fixture( array(
                'test.ok' => array( 'description' => 'fine', 'object' => true ),
                'Newsletter-Confirmed' => array( 'object' => true ),
                'confirmed' => array( 'object' => true ),
                'publish' => array( 'object' => true ),
                'test.nobody' => array( 'object' => false, 'policy' => null ),
                'test.badpolicy' => array( 'object' => false, 'policy' => array( 'user' ) ),
                'test.many' => array( 'object' => true, 'fields' => $fields21 ),
                'test.badname' => array( 'object' => true, 'fields' => array( 'e_mail' => 'string' ) ),
                'test.badtype' => array( 'object' => true, 'fields' => array( 'when' => 'date' ) ),
                'test.notanarray' => 'x',
            ), 'first' ),
            self::fixture( array( 'test.ok' => array( 'object' => true ), 'other.ok' => array( 'object' => true ) ), 'second' ),
        ) );
        $this->assertSame( array( 'test.ok', 'other.ok' ), array_keys( $kinds->known() ), 'the other kinds of an extension are registered' );
        $this->assertSame( 'first', $kinds->definition( 'test.ok' )['extension'], 'the first in the list keeps a kind' );
        $reasons = array();
        foreach ( $kinds->refused() as $refusal )
            $reasons[$refusal['extension'] . ' ' . $refusal['kind']] = $refusal['reason'];
        $this->assertCount( 10, $reasons );
        $this->assertStringContainsString( 'name', $reasons['first Newsletter-Confirmed'] );
        $this->assertStringContainsString( 'name', $reasons['first confirmed'] );
        $this->assertStringContainsString( 'name', $reasons['first publish'] );
        $this->assertStringContainsString( 'object or a policy', $reasons['first test.nobody'] );
        $this->assertStringContainsString( 'policy', $reasons['first test.badpolicy'] );
        $this->assertStringContainsString( '20', $reasons['first test.many'] );
        $this->assertStringContainsString( 'e_mail', $reasons['first test.badname'] );
        $this->assertStringContainsString( 'when', $reasons['first test.badtype'] );
        $this->assertStringContainsString( 'declaration', $reasons['first test.notanarray'] );
        $this->assertStringContainsString( 'first', $reasons['second test.ok'], 'the duplicate names the extension that keeps it' );

        // an extension whose declaration fails is reported, never thrown
        $broken = expGraphQLEventKinds::fromExtensions( array( new expGraphQLEventKindsTestBrokenExtension() ) );
        $this->assertSame( array(), $broken->known() );
        $this->assertSame( 'test/broken', $broken->refused()[0]['extension'] );
    }

    public function testEnumNames()
    {
        $this->assertSame( 'newsletter_subscription_confirmed', expGraphQLEventKinds::enumName( 'newsletter.subscription.confirmed' ) );
        $this->assertSame( 'publish', expGraphQLEventKinds::enumName( 'publish' ), 'a core kind keeps its name' );
        $this->assertSame( 'newsletter.subscription.confirmed', expGraphQLEventKinds::kindOfEnumName( 'newsletter_subscription_confirmed' ) );
        $this->assertSame( 'publish', expGraphQLEventKinds::kindOfEnumName( 'publish' ) );
        $this->assertNull( expGraphQLEventKinds::kindOfEnumName( 'not a name' ) );
        foreach ( array( 'shop.order.paid', 'a.b', 'x2.y3.z4' ) as $kind )
            $this->assertSame( $kind, expGraphQLEventKinds::kindOfEnumName( expGraphQLEventKinds::enumName( $kind ) ) );
    }

    public function testTheFieldsOfAnEventAreFilteredByTheDeclaration()
    {
        $kinds = expGraphQLEventKinds::fromExtensions( array( self::fixture() ) );
        $filtered = $kinds->filterFields( 'test.thing.happened', array( 'listId' => '7', 'state' => 'confirmed', 'confirmed' => true,
                                                                         'tagIds' => array( 1, '2' ), 'labels' => array( 'a', 'b' ),
                                                                         'email' => 'someone@example.com', 'state2' => 1 ) );
        $this->assertSame( array( 'listId' => 7, 'state' => 'confirmed', 'confirmed' => true, 'tagIds' => array( 1, 2 ), 'labels' => array( 'a', 'b' ) ),
                           $filtered['data'] );
        $this->assertNull( $filtered['error'] );
        $this->assertCount( 2, $filtered['warnings'] );
        $this->assertStringContainsString( 'email', $filtered['warnings'][0] );
        $this->assertStringContainsString( 'test.thing.happened', $filtered['warnings'][0] );
        $this->assertStringNotContainsString( 'someone@example.com', implode( ' ', $filtered['warnings'] ), 'never the value' );

        // the wrong type is dropped, never converted
        $wrong = $kinds->filterFields( 'test.thing.happened', array( 'listId' => 'seven', 'confirmed' => 'yes', 'tagIds' => 5, 'labels' => array( array( 'x' ) ) ) );
        $this->assertSame( array(), $wrong['data'] );
        $this->assertCount( 4, $wrong['warnings'] );

        // too long: truncated or cut, with a warning
        $long = $kinds->filterFields( 'test.thing.happened', array( 'state' => str_repeat( 'x', 1200 ), 'tagIds' => range( 1, 150 ) ) );
        $this->assertSame( 1000, strlen( $long['data']['state'] ) );
        $this->assertCount( 100, $long['data']['tagIds'] );
        $this->assertCount( 2, $long['warnings'] );

        // more than 8 KB: no data at all, an error
        $kinds = expGraphQLEventKinds::fromExtensions( array( self::fixture( array( 'test.big' => array( 'object' => true, 'fields' => array( 'labels' => 'string[]' ) ) ) ) ) );
        $big = $kinds->filterFields( 'test.big', array( 'labels' => array_fill( 0, 90, str_repeat( 'y', 100 ) ) ) );
        $this->assertSame( array(), $big['data'] );
        $this->assertStringContainsString( '8192', (string)$big['error'] );
    }

    public function testTheCurrentRegistryAndItsDescription()
    {
        $kinds = expGraphQLEventKinds::fromExtensions( array( self::fixture(), self::fixture( array( 'bad' => array( 'object' => true ) ), 'test/bad' ) ) );
        expGraphQLEventKinds::setCurrent( $kinds );
        $this->assertSame( $kinds, expGraphQLEventKinds::forSiteAccess() );

        $lines = $kinds->statusLines();
        $text = implode( "\n", $lines );
        $this->assertStringContainsString( 'test.thing.happened', $text );
        $this->assertStringContainsString( 'test/events', $text );
        $this->assertStringContainsString( 'object', $text );
        $this->assertStringContainsString( 'policy user/selfedit', $text );
        $this->assertStringContainsString( 'listId:int', $text );
        $this->assertStringContainsString( 'refused', $text );
        $this->assertStringContainsString( 'bad', $text );

        // the part of the schema hash: kinds and their field names, sorted
        $this->assertSame( 'test.account.changed(accountId);test.thing.happened(confirmed,labels,listId,state,tagIds)', $kinds->hashPart() );
        $this->assertSame( '', expGraphQLEventKinds::fromExtensions( array() )->hashPart() );
    }
}

class expGraphQLEventKindsTestPlainExtension implements expGraphQLSchemaExtension
{
    public function isAvailable() { return true; }
    public function name() { return 'test/plain'; }
    public function queryFields( expGraphQLTypes $types ) { return array(); }
    public function locationFields( expGraphQLTypes $types ) { return array(); }
    public function datatypes() { return array(); }
    public function fieldMapping( array $attribute, expGraphQLTypes $types ) { return null; }
}

if ( interface_exists( 'expGraphQLEventExtension' ) )
{
    class expGraphQLEventKindsTestBrokenExtension extends expGraphQLEventKindsTestPlainExtension implements expGraphQLEventExtension
    {
        public function name() { return 'test/broken'; }
        public function eventKinds() { throw new RuntimeException( 'broken' ); }
    }
}

?>
