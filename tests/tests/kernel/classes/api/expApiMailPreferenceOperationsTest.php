<?php
/**
 * The set mailpreferences (expApiMailPreferenceOperations, doc/eng-us/headless/mail-preferences.md) without a database:
 * the set is valid, public and off by default; the changes need only the key scope read (a person's own
 * preferences, also by a link); a request that is neither signed in nor carries a link's token answers 401.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiMailPreferenceTestAnonymous extends eZUser
{
    public function __construct()
    {
        parent::__construct( array( 'contentobject_id' => 10 ) );
    }
    public function isAnonymous() { return true; }
    public function hasAccessTo( $module, $function = false ) { return array( 'accessWord' => 'no' ); }
}

class expApiMailPreferenceOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    private function catalogue()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiMailPreferenceOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        return $catalogue;
    }

    public function testTheSetIsValidPublicAndOff()
    {
        $this->assertNotContains( 'mailpreferences', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiMailPreferenceOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        foreach ( $this->catalogue()->operations() as $operation )
        {
            $this->assertSame( 'public', $operation['policy'], $operation['id'] );
            $this->assertSame( 'read', $operation['scope'], $operation['id'] . ': a person\'s own preferences' );
        }
    }

    public function testNeitherSignedInNorALink()
    {
        foreach ( array( 'mailpreferences.get', 'mailpreferences.unsubscribeAll' ) as $id )
        {
            try
            {
                $this->catalogue()->run( $id, array(), new expApiOperationCall( array(), new expApiMailPreferenceTestAnonymous(), null, true ) );
                $this->fail( "$id: 401" );
            }
            catch ( expApiProblem $problem )
            {
                $this->assertSame( 401, $problem->status, $id );
            }
        }
    }
}
