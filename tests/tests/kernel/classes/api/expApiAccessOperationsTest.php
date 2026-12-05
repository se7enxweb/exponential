<?php
/**
 * The set access (expApiAccessOperations, doc/eng-us/headless/access.md) without a database: the set is valid, public
 * and off by default; an access word is answered as yes, limited or no and never with its limitations; an unreadable
 * node answers nothing but read: false; the check answers each pair for the requester.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiAccessTestUser extends eZUser
{
    public $grants;

    public function __construct( array $grants )
    {
        parent::__construct( array( 'contentobject_id' => 14 ) );
        $this->grants = $grants;
    }
    public function hasAccessTo( $module, $function = false )
    {
        return isset( $this->grants["$module/$function"] ) ? $this->grants["$module/$function"] : array( 'accessWord' => 'no' );
    }
    public function isAnonymous() { return false; }
}

class expApiAccessOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    private function catalogue()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiAccessOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        return $catalogue;
    }

    public function testTheSetIsValidPublicAndOff()
    {
        $this->assertNotContains( 'access', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiAccessOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        foreach ( $this->catalogue()->operations() as $operation )
            $this->assertSame( array( 'public', 'query' ), array( $operation['policy'], $operation['kind'] ), $operation['id'] );
    }

    public function testWords()
    {
        $this->assertSame( 'yes', expApiAccessOperations::word( array( 'accessWord' => 'yes' ) ) );
        $this->assertSame( 'limited', expApiAccessOperations::word( array( 'accessWord' => 'limited', 'policies' => array( array( 'Section' => array( 1 ) ) ) ) ) );
        $this->assertSame( 'no', expApiAccessOperations::word( array( 'accessWord' => 'other' ) ) );
        $this->assertSame( 'no', expApiAccessOperations::word( null ) );
        $unreadable = expApiAccessOperations::unreadable( 9 );
        $this->assertFalse( $unreadable['read'] );
        $this->assertSame( array(), $unreadable['createClasses'] );
        $provider = new expApiAccessOperations();
        $this->assertSame( $provider->schemas()['AccessNode']['required'], array_keys( $unreadable ) );
    }

    public function testTheCheckAnswersThePairsWithoutLimitations()
    {
        $user = new expApiAccessTestUser( array( 'content/create' => array( 'accessWord' => 'limited', 'policies' => array( array( 'Subtree' => array( '/1/2/60/' ) ) ) ),
                                                 'shop/buy' => array( 'accessWord' => 'yes' ) ) );
        $answer = $this->catalogue()->run( 'access.check', array( 'functions' => array( 'content/create', 'shop/buy', 'setup/system_info', 'shop/buy' ) ),
                                           new expApiOperationCall( array(), $user, null, false ) );
        $this->assertSame( array( array( 'module' => 'content', 'function' => 'create', 'access' => 'limited' ),
                                  array( 'module' => 'shop', 'function' => 'buy', 'access' => 'yes' ),
                                  array( 'module' => 'setup', 'function' => 'system_info', 'access' => 'no' ) ), $answer['items'] );
        $this->assertStringNotContainsString( '/1/2/60/', json_encode( $answer ) );
    }
}
