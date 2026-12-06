<?php
/**
 * The set forms (expApiFormOperations, doc/eng-us/headless/forms.md) without a database: the set is valid and off by
 * default, definition and submit are public and submissions need infocollector/read, the JSON Schema of a submission
 * follows the datatypes (unsupported fields left out, required kept), and a submission is answered without the user
 * identifier.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiFormOperationsTest extends PHPUnit\Framework\TestCase
{
    /** @var callable|null the exception handler before the test (the kernel's cleanup handler may add one) */
    protected $exceptionHandler = null;

    /** Skips without a database to read (the DB-less run of CI): the submission reads the class of the form from it. */
    private static function requireDatabase()
    {
        try
        {
            if ( eZDB::instance()->isConnected() )
                return;
            $reason = 'needs a database';
        }
        catch ( Throwable $e )
        {
            $reason = 'needs a database: ' . $e->getMessage();
        }
        self::markTestSkipped( $reason );
    }

    protected function setUp(): void
    {
        $this->exceptionHandler = set_exception_handler( null );
        set_exception_handler( $this->exceptionHandler );
    }

    protected function tearDown(): void
    {
        for ( $i = 0; $i < 10; $i++ )
        {
            $current = set_exception_handler( null );
            restore_exception_handler();
            if ( $current === $this->exceptionHandler )
                break;
            restore_exception_handler();
        }
        expApiOperationCatalogue::reset();
        expApiOperationCall::fieldRules( null );
        expApiFormOperations::$formLoader = null;
        expApiFormOperations::$fieldLister = null;
        expApiFormOperations::$collector = null;
        expApiFormOperations::$mailer = null;
    }

    /**
     * A contact form whose recipient address is a collector the site hides (graphql.ini HiddenFieldList[]): a submission
     * naming it is refused before anything is stored or mailed, so the API is never a mail relay; the form submitted
     * with its offered fields keeps the configured recipient.
     */
    public function testAHiddenFieldIsNeverTakenFromASubmission()
    {
        self::requireDatabase();
        expApiOperationCall::fieldRules( array( 'HiddenFieldList' => array( 'contact_form/recipient' ) ) );
        $object = new eZContentObject( array( 'id' => 61, 'contentclass_id' => 0 ) );
        $object->ClassIdentifier = 'contact_form';
        $node = new eZContentObjectTreeNode( array( 'node_id' => 193, 'contentobject_id' => 61 ) );
        $configured = 'office@example.com';
        $field = function ( $identifier, $type, $required ) {
            return array( 'identifier' => $identifier, 'name' => $identifier, 'type' => $type, 'required' => $required, 'supported' => true, 'choices' => array() );
        };
        expApiFormOperations::$formLoader = function () use ( $node, $object ) { return array( $node, $object ); };
        expApiFormOperations::$fieldLister = function () use ( $field ) {
            return array( $field( 'message', 'eztext', true ), $field( 'sender_email', 'ezemail', true ), $field( 'recipient', 'ezemail', false ) );
        };
        $stored = array();
        $mailed = array();
        expApiFormOperations::$collector = function ( $o, array $values ) use ( &$stored ) {
            $stored[] = $values;
            return new eZInformationCollection( array( 'id' => 900 + count( $stored ), 'contentobject_id' => 61 ) );
        };
        expApiFormOperations::$mailer = function ( $o, $n, $collection ) use ( &$mailed, &$stored, $configured ) {
            // the mail goes where the site configured it, never to an address of the submission
            $mailed[] = isset( end( $stored )['recipient'] ) ? end( $stored )['recipient'] : $configured;
            return true;
        };
        $call = new expApiOperationCall( array(), new eZUser( array( 'contentobject_id' => 10 ) ), null, true );
        try
        {
            expApiFormOperations::submit( array( 'nodeId' => 193, 'values' => array( 'message' => 'Hi', 'sender_email' => 'me@example.com',
                                                                                    'recipient' => 'attacker@example.invalid' ) ), $call );
            $this->fail( 'a hidden field was taken from a submission' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( array( 422, 'unknown_field' ), array( $problem->status, $problem->problemCode ) );
            $this->assertSame( array( array( 'field' => 'recipient', 'message' => 'not a field of this form' ) ), $problem->extra['errors'] );
        }
        $this->assertSame( array(), $stored, 'nothing stored' );
        $this->assertSame( array(), $mailed, 'nothing mailed' );
        $this->assertSame( array( 'not_a_field' ), expApiFormOperations::unknownFields( array( 'message' => 'x', 'not_a_field' => 'y' ),
                                                                                          array( $field( 'message', 'eztext', true ) ) ) );
        $answer = expApiFormOperations::submit( array( 'nodeId' => 193, 'values' => array( 'message' => 'Hi', 'sender_email' => 'me@example.com' ) ), $call );
        $this->assertTrue( $answer['mailSent'] );
        $this->assertSame( array( array( 'message' => 'Hi', 'sender_email' => 'me@example.com' ) ), $stored, 'the offered fields only' );
        $this->assertSame( array( $configured ), $mailed, 'the configured recipient' );
    }

    public function testTheContractNamesTheProblemsOfASubmission()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiFormOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $operation = $catalogue->operation( 'forms.submit' );
        $this->assertSame( array( 'already_submitted', 'not_api_submittable' ), $operation['problems'][409] );
        $this->assertSame( array( 'invalid', 'unknown_field' ), $operation['problems'][422] );
        $document = $catalogue->addToDocument( array( 'paths' => array(), 'tags' => array(), 'components' => array( 'schemas' => array(
            'Problem' => array( 'type' => 'object', 'properties' => array( 'code' => array( 'type' => 'string', 'enum' => array( 'bad_request', 'not_found' ) ) ) ) ) ) ) );
        $responses = $document['paths'][$operation['path']]['post']['responses'];
        foreach ( array( '409', '422' ) as $status )
            $this->assertArrayHasKey( $status, $responses );
        $this->assertSame( array( 'invalid', 'unknown_field' ), $responses['422']['content']['application/problem+json']['schema']['allOf'][1]['properties']['code']['enum'] );
        $enum = $document['components']['schemas']['Problem']['properties']['code']['enum'];
        foreach ( array( 'invalid', 'not_api_submittable', 'already_submitted', 'unknown_field', 'bad_request' ) as $code )
            $this->assertContains( $code, $enum );
        $this->assertArrayHasKey( 'errors', $document['components']['schemas']['Problem']['properties'] );
    }

    public function testTheSetIsValidAndOff()
    {
        $this->assertNotContains( 'forms', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiFormOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiFormOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $policies = array();
        foreach ( $catalogue->operations() as $operation )
            $policies[$operation['id']] = array( $operation['policy'], $operation['kind'], $operation['internal'] );
        $this->assertSame( array( 'public', 'query', false ), $policies['forms.definition'] );
        $this->assertSame( array( 'public', 'mutation', false ), $policies['forms.submit'] );
        $this->assertSame( array( array( 'infocollector', 'read' ), 'query', true ), $policies['forms.submissions'] );
    }

    public function testTheSchemaFollowsTheDatatypes()
    {
        $schema = expApiFormOperations::submissionSchema( array(
            array( 'identifier' => 'name', 'name' => 'Name', 'type' => 'ezstring', 'required' => true, 'supported' => true, 'choices' => array() ),
            array( 'identifier' => 'email', 'name' => 'E-mail', 'type' => 'ezemail', 'required' => true, 'supported' => true, 'choices' => array() ),
            array( 'identifier' => 'age', 'name' => 'Age', 'type' => 'ezinteger', 'required' => false, 'supported' => true, 'choices' => array() ),
            array( 'identifier' => 'newsletter', 'name' => 'Newsletter', 'type' => 'ezboolean', 'required' => false, 'supported' => true, 'choices' => array() ),
            array( 'identifier' => 'topic', 'name' => 'Topic', 'type' => 'ezoption', 'required' => true, 'supported' => true,
                   'choices' => array( array( 'id' => 1, 'value' => 'Sales' ), array( 'id' => 2, 'value' => 'Support' ) ) ),
            array( 'identifier' => 'file', 'name' => 'File', 'type' => 'ezbinaryfile', 'required' => true, 'supported' => false, 'choices' => array() ),
        ) );
        $this->assertSame( 'object', $schema['type'] );
        $this->assertFalse( $schema['additionalProperties'] );
        $this->assertSame( array( 'name', 'email', 'age', 'newsletter', 'topic' ), array_keys( $schema['properties'] ), 'a field the API cannot submit is left out' );
        $this->assertSame( array( 'name', 'email', 'topic' ), $schema['required'] );
        $this->assertSame( 'email', $schema['properties']['email']['format'] );
        $this->assertSame( 'integer', $schema['properties']['age']['type'] );
        $this->assertSame( 'boolean', $schema['properties']['newsletter']['type'] );
        $this->assertSame( array( 1, 2 ), $schema['properties']['topic']['enum'] );
        $this->assertSame( 'Topic', $schema['properties']['topic']['title'] );
        $empty = expApiFormOperations::submissionSchema( array() );
        $this->assertSame( '{}', json_encode( $empty['properties'] ), 'an object in JSON, not a list' );
        $this->assertArrayNotHasKey( 'required', $empty );
    }

    public function testASubmissionHasNoUserIdentifier()
    {
        $answer = expApiFormOperations::submissionAnswer( array( 'id' => 5, 'object_id' => 60, 'creator_id' => 10, 'user_identifier' => 'SESSIONHASH',
            'created' => '2026-12-05T01:00:00+00:00', 'modified' => '2026-12-05T01:00:00+00:00',
            'values' => array( array( 'attribute' => 'email', 'name' => 'E-mail', 'type' => 'ezemail', 'text' => 'a@example.invalid', 'int' => 0, 'float' => 0.0 ) ) ) );
        $this->assertStringNotContainsString( 'SESSIONHASH', json_encode( $answer ) );
        $this->assertSame( array( 'id', 'created', 'modified', 'creatorId', 'values' ), array_keys( $answer ) );
        $this->assertSame( 'email', $answer['values'][0]['field'] );
    }
}
