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
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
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
