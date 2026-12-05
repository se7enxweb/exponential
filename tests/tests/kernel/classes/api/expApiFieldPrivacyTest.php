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
}


?>
