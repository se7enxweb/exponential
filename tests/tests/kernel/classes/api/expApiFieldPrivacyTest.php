<?php
/**
 * The rule every operation that answers content fields applies (expApiOperationCall::fieldShown(), the GraphQL API's
 * rule of graphql.ini): HiddenFieldList[] and HiddenDatatypeList[] are never answered, an e-mail address
 * (AnonymousHiddenDatatypeList[]) only to signed-in requests unless AnonymousAllowedFieldList[] names it.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiFieldPrivacyTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCall::fieldRules( null );
    }

    public function testTheRule()
    {
        $rules = array( 'HiddenFieldList' => array( 'feedback_form/recipient', '*/secret_note' ), 'HiddenDatatypeList' => array( 'ezuser', 'ezpassword' ),
                        'AnonymousHiddenDatatypeList' => array( 'ezemail' ), 'AnonymousAllowedFieldList' => array( 'contact/public_email' ) );
        $shown = function ( $class, $attribute, $datatype, $signedIn ) use ( $rules ) {
            return expApiOperationCall::fieldShown( $class, $attribute, $datatype, $signedIn, $rules );
        };
        $this->assertFalse( $shown( 'feedback_form', 'recipient', 'ezemail', true ), 'hidden for everybody' );
        $this->assertFalse( $shown( 'article', 'secret_note', 'eztext', true ), '*/ hides it in every class' );
        $this->assertFalse( $shown( 'user', 'user_account', 'ezuser', true ) );
        $this->assertFalse( $shown( 'comment', 'email', 'ezemail', false ), 'an address: not for anonymous requests' );
        $this->assertTrue( $shown( 'comment', 'email', 'ezemail', true ), 'a signed-in request reads it as its rights allow' );
        $this->assertTrue( $shown( 'contact', 'public_email', 'ezemail', false ), 'an address meant to be public' );
        $this->assertTrue( $shown( 'article', 'title', 'ezstring', false ) );
        $this->assertFalse( expApiOperationCall::fieldShown( 'comment', 'email', 'ezemail', false, array() ), 'ezemail by default, without settings' );
    }

    public function testTheSecondFactorIsNeverAnswered()
    {
        $open = array( 'HiddenFieldList' => array(), 'HiddenDatatypeList' => array(), 'AnonymousHiddenDatatypeList' => array(), 'AnonymousAllowedFieldList' => array( 'user/two_factor' ) );
        $this->assertFalse( expApiOperationCall::fieldShown( 'user', 'two_factor', 'sevenxauthentication2fa', true, $open ), 'not even where a site\'s own list leaves it out' );
        $this->assertFalse( expApiOperationCall::fieldShown( 'user', 'two_factor', 'sevenxauthentication2fa', true, array() ), 'nor without settings' );
        expApiOperationCall::fieldRules( $open );
        $this->assertFalse( expApiOperationCall::fieldShown( 'user', 'two_factor', 'sevenxauthentication2fa', true ) );
        foreach ( array( 'expapiaccountoperations.php', 'expapiuseroperations.php' ) as $file )
            $this->assertStringContainsString( "'sevenxauthentication2fa'", file_get_contents( __DIR__ . '/../../../../../kernel/classes/api/sets/' . $file ), $file );
    }

    public function testThePublicReadKeyIsNotSignedIn()
    {
        $user = new eZUser( array( 'contentobject_id' => 14 ) );
        $public = new expApiOperationCall( array(), $user, null, true );
        $this->assertFalse( $public->signedIn(), 'a public request (a public read key) reads as anonymous' );
        $console = new expApiOperationCall( array(), $user, null, true, expApiOperationCall::TRANSPORT_CONSOLE );
        $this->assertTrue( $console->signedIn() );
    }

    public function testAFormDefinitionLeavesHiddenFieldsOut()
    {
        expApiOperationCall::fieldRules( array( 'HiddenFieldList' => array( 'ng_contact_form/recipient', 'ng_contact_form/sender_email' ) ) );
        $this->assertFalse( expApiOperationCall::fieldShown( 'ng_contact_form', 'sender_email', 'ezemail', true ), 'the definition asks as signed in: only the hidden lists count' );
        $this->assertTrue( expApiOperationCall::fieldShown( 'feedback_form', 'email', 'ezemail', true ), 'a visitor\'s own address field stays where it is not hidden' );
        $source = file_get_contents( __DIR__ . '/../../../../../kernel/classes/api/sets/expapiformoperations.php' );
        $this->assertStringContainsString( 'expApiOperationCall::fieldShown(', $source );
        $this->assertStringContainsString( "'apiSubmittable' => \$submittable", $source, 'a hidden required field is said up front' );
        $this->assertStringContainsString( 'not_api_submittable', $source );
    }

    /** Sets that read content fields but answer none of their values, with the reason */
    const NO_FIELD_VALUES = array(
        'expApiMediaOperations' => 'reads image and file fields only, found through the class catalogue, which applies HiddenFieldList[] and HiddenDatatypeList[]',
    );

    /**
     * Every set of rest.ini [ApiOperationSettings] ProviderList[] (and the export job of the set bulk) that reads content
     * fields applies the rule: its source calls expApiOperationCall::fieldShown() or $call->showsField().
     */
    public function testEverySetThatReadsFieldsAppliesTheRule()
    {
        $classes = array_merge( expApiOperationCatalogue::listSetting( 'ProviderList' ), array( 'expContentJobContentExport' ) );
        $checked = array();
        foreach ( array_unique( $classes ) as $class )
        {
            if ( !class_exists( $class ) )
                continue;
            $file = ( new ReflectionClass( $class ) )->getFileName();
            $source = (string)file_get_contents( $file );
            if ( !preg_match( '/fetchDataMap|data_map|dataMap\(\)|->toString\(\)|contentObjectAttributes\(/', $source ) )
                continue;
            $checked[] = $class;
            if ( isset( self::NO_FIELD_VALUES[$class] ) )
                continue;
            $this->assertMatchesRegularExpression( '/fieldShown\(|showsField\(/', $source, "$class reads content fields: it must apply expApiOperationCall::fieldShown() or \$call->showsField()" );
        }
        foreach ( array( 'expApiSearchOperations', 'expApiCommunityOperations', 'expApiCommerceOperations', 'expApiEditorialOperations', 'expApiAccountOperations', 'expContentJobContentExport' ) as $class )
            $this->assertContains( $class, $checked, "$class is walked" );
    }

    public function testTheRestContentApiReadsAnAddressAsNullForAnAnonymousRequest()
    {
        $attribute = array( 'identifier' => 'email', 'datatype' => 'ezemail', 'anonymous' => false );
        $this->assertFalse( expGraphQLClassCatalogue::isAnonymousReadable( $attribute ) );
        $source = file_get_contents( __DIR__ . '/../../../../../kernel/classes/contentapi/expcontentapiserializer.php' );
        $this->assertStringContainsString( '!$this->context->signedIn && !expGraphQLClassCatalogue::isAnonymousReadable( $attribute )', $source );
        $catalogue = expGraphQLClassCatalogue::filtered( array( array( 'id' => 1, 'identifier' => 'comment', 'name' => 'Comment', 'description' => '', 'container' => false,
            'attributes' => array( array( 'id' => 2, 'identifier' => 'email', 'datatype' => 'ezemail', 'name' => 'E-mail', 'description' => '', 'required' => true,
                                          'translatable' => true, 'searchable' => true, 'options' => array() ) ) ) ), array() );
        $document = ( new expContentApiOpenApi( $catalogue, new expGraphQLNaming() ) )->document();
        $schema = $document['components']['schemas']['CommentFields']['properties']['email'];
        $this->assertStringContainsString( 'null', json_encode( $schema ), 'nullable in the OpenAPI document, as in the SDL' );
    }
}



?>
