<?php
/**
 * Content.formFields (doc/eng-us/headless/graphql-reference.md, "Form fields"): the information collector fields of
 * a content, with the attribute id a form posts to content/action, the class attribute's name, whether it is
 * required, a text block's rows and the stored value. Read from fields and class attributes that are given (no
 * database).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expGraphQLSchemaTest.php';

/** A class attribute whose name and description are given. */
class expGraphQLFormTestClassAttribute extends eZContentClassAttribute
{
    /** @var string */
    public $givenName;

    public function __construct( $identifier, $datatype, $name, $collector, $required, $rows = 0 )
    {
        // eZPersistentObject's constructor: eZContentClassAttribute's reads the languages from the database
        eZPersistentObject::__construct( array( 'id' => crc32( $identifier ), 'identifier' => $identifier, 'data_type_string' => $datatype,
                                                'is_information_collector' => $collector ? 1 : 0, 'is_required' => $required ? 1 : 0,
                                                'data_int1' => $rows ) );
        $this->givenName = $name;
    }

    public function name( $languageLocale = false ) { return $this->givenName; }
    public function description( $languageLocale = false ) { return ''; }
}

/** A field whose class attribute is given. */
class expGraphQLFormTestAttribute extends eZContentObjectAttribute
{
    /** @var eZContentClassAttribute */
    public $classAttribute;

    public function __construct( $id, eZContentClassAttribute $classAttribute, $text = '', $int = 0 )
    {
        parent::__construct( array( 'id' => $id, 'data_type_string' => $classAttribute->attribute( 'data_type_string' ), 'data_text' => $text,
                                    'data_int' => $int, 'data_float' => 0, 'language_code' => 'eng-GB', 'contentobject_id' => 7, 'version' => 1 ) );
        $this->classAttribute = $classAttribute;
    }

    public function contentClassAttribute() { return $this->classAttribute; }
}

/** A content with real expGraphQLContent::formFields() over a given data map. */
class expGraphQLFormTestContent extends expGraphQLTestContent
{
}

class expGraphQLFormFieldsTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                self::fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            self::markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
    }

    /** @return eZContentObjectAttribute[] a contact form: title (not a collector), four collectors and a checkbox */
    protected static function contactForm()
    {
        return array(
            'title' => new expGraphQLFormTestAttribute( 11, new expGraphQLFormTestClassAttribute( 'title', 'ezstring', 'Title', false, true ), 'Contact' ),
            'sender_first_name' => new expGraphQLFormTestAttribute( 12, new expGraphQLFormTestClassAttribute( 'sender_first_name', 'ezstring', 'First name', true, true ) ),
            'sender_email' => new expGraphQLFormTestAttribute( 13, new expGraphQLFormTestClassAttribute( 'sender_email', 'ezemail', 'E-mail', true, true ) ),
            'sender_message' => new expGraphQLFormTestAttribute( 14, new expGraphQLFormTestClassAttribute( 'sender_message', 'eztext', 'Message', true, false, 5 ) ),
            'gdpr_consent' => new expGraphQLFormTestAttribute( 15, new expGraphQLFormTestClassAttribute( 'gdpr_consent', 'ezboolean', 'GDPR consent', true, true ), '', 1 ),
        );
    }

    /**
     * @param string $query the selection on the content
     * @return array the answer
     */
    protected static function read( $query )
    {
        $attributes = array();
        foreach ( array( 'title' => 'ezstring', 'sender_first_name' => 'ezstring', 'sender_email' => 'ezemail', 'sender_message' => 'eztext',
                         'gdpr_consent' => 'ezboolean' ) as $identifier => $datatype )
            $attributes[] = array( 'id' => crc32( $identifier ), 'identifier' => $identifier, 'datatype' => $datatype, 'name' => $identifier,
                                   'description' => '', 'required' => false, 'options' => array() );
        $catalogue = expGraphQLClassCatalogue::filtered( array( array( 'id' => 9, 'identifier' => 'contact_form', 'name' => 'Contact form', 'description' => '',
                                                                       'attributes' => $attributes ) ), array() );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ), array() );
        $repository = new expGraphQLTestRepository( $catalogue, array() );
        $repository->byNode[2] = new expGraphQLFormTestContent( array( 'id' => 7, 'class' => 'contact_form', 'name' => 'Contact',
            'location' => new expGraphQLTestLocation( array( 'id' => 2, 'parentId' => 1, 'contentId' => 7, 'depth' => 1, 'pathString' => '/1/2/', 'urlAlias' => 'contact' ) ),
            'fields' => self::contactForm() ) );
        $context = new expGraphQLContext( new eZUser( array( 'contentobject_id' => 10, 'login' => 'anonymous' ) ), expGraphQLContext::AUTH_TOKEN, $repository );
        return ( new expGraphQLServer( $builder ) )->execute( '{ node(id: 2) { ' . $query . ' } }', null, null, $context );
    }

    public function testFormFieldsListTheInformationCollectorsInClassOrder()
    {
        $answer = self::read( 'formFields { identifier attributeId name datatype required collector rows value checked }' );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array(
            array( 'identifier' => 'sender_first_name', 'attributeId' => 12, 'name' => 'First name', 'datatype' => 'ezstring', 'required' => true, 'collector' => true,
                   'rows' => null, 'value' => '', 'checked' => null ),
            array( 'identifier' => 'sender_email', 'attributeId' => 13, 'name' => 'E-mail', 'datatype' => 'ezemail', 'required' => true, 'collector' => true,
                   'rows' => null, 'value' => '', 'checked' => null ),
            array( 'identifier' => 'sender_message', 'attributeId' => 14, 'name' => 'Message', 'datatype' => 'eztext', 'required' => false, 'collector' => true,
                   'rows' => 5, 'value' => '', 'checked' => null ),
            array( 'identifier' => 'gdpr_consent', 'attributeId' => 15, 'name' => 'GDPR consent', 'datatype' => 'ezboolean', 'required' => true, 'collector' => true,
                   'rows' => null, 'value' => null, 'checked' => true ),
        ), $answer['data']['node']['formFields'] );
    }

    public function testFormFieldsIsOnTheInterfaceAndEmptyWithoutCollectors()
    {
        $content = new expGraphQLFormTestContent( array( 'id' => 8, 'class' => 'article', 'name' => 'Article', 'location' => null,
            'fields' => array( 'title' => new expGraphQLFormTestAttribute( 21, new expGraphQLFormTestClassAttribute( 'title', 'ezstring', 'Title', false, true ), 'A' ) ) ) );
        $this->assertSame( array(), $content->formFields() );

        $answer = self::read( '... on Content { formFields { attributeId } }' );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 12, 13, 14, 15 ), array_column( $answer['data']['node']['formFields'], 'attributeId' ) );
    }

    public function testAllListsEveryFieldWithItsCollectorFlag()
    {
        $answer = self::read( 'formFields(all: true) { identifier attributeId collector value }' );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertSame( array( 'identifier' => 'title', 'attributeId' => 11, 'collector' => false, 'value' => 'Contact' ),
                           $answer['data']['node']['formFields'][0] );
        $this->assertSame( array( 11, 12, 13, 14, 15 ), array_column( $answer['data']['node']['formFields'], 'attributeId' ) );
    }

    public function testAnAttributeNamedFormFieldsDoesNotHideTheField()
    {
        $this->assertContains( 'formFields', expGraphQLNaming::CONTENT_FIELDS );
        $this->assertContains( 'FormField', expGraphQLNaming::RESERVED_TYPES );
    }
}

?>
