<?php
/**
 * The set forms (doc/eng-us/headless/forms.md): the forms of information collection (feedback forms, polls, sign-ups:
 * content objects whose class has collector attributes) for front ends that render and submit them themselves.
 *
 *   GET  /api/content/v1/forms/forms/{nodeId}               formsDefinition   the fields and the JSON Schema of a submission
 *   POST /api/content/v1/forms/forms/{nodeId}/submissions   formsSubmit       submit values, as content/collectinformation does
 *   GET  /api/content/v1/forms/forms/{nodeId}/submissions   formsSubmissions  the submissions of a form (infocollector/read)
 *
 * The definition and the submit are public: a form is answered to whoever may read its node, and submitted under the
 * rules of the form view (collect.ini: anonymous collection, unique, overwrite or multiple handling; the datatypes'
 * validation), followed by the collector's mail when collect.ini [EmailSettings] SendEmailList[] asks for it. The JSON
 * Schema of a submission is derived from the fields, so a client generates its validation (Zod, Valibot) from it.
 * Submissions are for infocollector/read only.
 *
 * Needs the extension expservices (expInfoCollectionForm), shipped with the kernel.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiFormOperations implements expApiOperationProvider
{
    /** @var callable|null tests: function( eZContentObject, eZContentObjectTreeNode, eZInformationCollection ): bool instead of the collector mail */
    public static $mailer = null;

    /** @var callable|null tests: function( int $nodeId ): array( node, object ), instead of form()'s fetch */
    public static $formLoader = null;

    /** @var callable|null tests: function( eZContentObject $object ): array[], instead of expInfoCollectionForm::formFields() */
    public static $fieldLister = null;

    /** @var callable|null tests: function( eZContentObject $object, array $values ), instead of expInfoCollectionForm::collect() */
    public static $collector = null;

    public function set()
    {
        return 'forms';
    }

    public function description()
    {
        return 'Forms of information collection: their fields and JSON Schema, submitting them, and their submissions for editors.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expInfoCollectionForm' ) && class_exists( 'eZInformationCollection' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $int = array( 'type' => 'integer' );
        $bool = array( 'type' => 'boolean' );
        return array(
            'FormsChoice' => array( 'type' => 'object', 'required' => array( 'id', 'value' ), 'properties' => array( 'id' => $int, 'value' => $string ) ),
            'FormsField' => array( 'type' => 'object', 'required' => array( 'identifier', 'name', 'type', 'required', 'supported', 'choices' ),
                                   'properties' => array( 'identifier' => $string, 'name' => $string,
                                                          'type' => array( 'type' => 'string', 'description' => 'The datatype (ezstring, eztext, ezemail, ezinteger, ezfloat, ezboolean, ezoption ...).' ),
                                                          'required' => $bool,
                                                          'supported' => array( 'type' => 'boolean', 'description' => 'The API can submit a value for it.' ),
                                                          'choices' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/FormsChoice' ) ) ) ),
            'FormsDefinition' => array( 'type' => 'object',
                                        'required' => array( 'nodeId', 'objectId', 'name', 'classIdentifier', 'collectorType', 'anonymous', 'handling', 'apiSubmittable', 'fields', 'schema' ),
                                        'properties' => array( 'nodeId' => $int, 'objectId' => $int, 'name' => $string, 'classIdentifier' => $string,
                                                               'collectorType' => array( 'type' => 'string', 'description' => 'collect.ini: feedback, poll, form ...' ),
                                                               'anonymous' => array( 'type' => 'boolean', 'description' => 'Anonymous users may submit it.' ),
                                                               'handling' => array( 'type' => 'string', 'enum' => array( 'multiple', 'unique', 'overwrite' ),
                                                                                    'description' => 'unique: one submission per user; overwrite: a new one replaces it.' ),
                                                               'apiSubmittable' => array( 'type' => 'boolean', 'description' => 'false: a required field of the form is hidden by graphql.ini (HiddenFieldList[], HiddenDatatypeList[]), so the API cannot submit it; formsSubmit answers 409 not_api_submittable.' ),
                                                               'fields' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/FormsField' ) ),
                                                               'schema' => array( 'type' => 'object', 'description' => 'The JSON Schema (draft 2020-12) of the values of a submission.' ) ) ),
            'FormsSubmitted' => array( 'type' => 'object', 'required' => array( 'collectionId', 'handling', 'mailSent' ),
                                       'properties' => array( 'collectionId' => $int, 'handling' => $string,
                                                              'mailSent' => array( 'type' => 'boolean', 'description' => 'The collector\'s mail was handed to the mail transport (collect.ini SendEmailList); the submission is stored either way.' ) ) ),
            'FormsValue' => array( 'type' => 'object', 'required' => array( 'field', 'name', 'type', 'text', 'int', 'float' ),
                                   'properties' => array( 'field' => $string, 'name' => $string, 'type' => $string, 'text' => $string, 'int' => $int, 'float' => array( 'type' => 'number' ) ) ),
            'FormsSubmission' => array( 'type' => 'object', 'required' => array( 'id', 'created', 'modified', 'creatorId', 'values' ),
                                        'properties' => array( 'id' => $int, 'created' => array( 'type' => array( 'string', 'null' ) ), 'modified' => array( 'type' => array( 'string', 'null' ) ),
                                                               'creatorId' => array( 'type' => 'integer', 'description' => 'The user who submitted it (the anonymous user for an anonymous submission).' ),
                                                               'values' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/FormsValue' ) ) ) ),
            'FormsSubmissions' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                         'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                                'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/FormsSubmission' ) ) ) ),
        );
    }

    public function operations()
    {
        $nodeId = array( 'type' => 'integer', 'minimum' => 1, 'description' => 'The node of the form.' );
        return array(
            array( 'id' => 'forms.definition', 'http' => array( 'GET', '/forms/{nodeId}' ),
                   'summary' => 'The fields of a form, its rules (anonymous, unique) and the JSON Schema of a submission.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array( 'nodeId' => $nodeId ) ),
                   'output' => array( '$ref' => '#/components/schemas/FormsDefinition' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'definition' ) ),
            array( 'id' => 'forms.submit', 'kind' => 'mutation', 'http' => array( 'POST', '/forms/{nodeId}/submissions' ),
                   'summary' => 'Submit a form as the form view does: its rules, the datatypes\' validation, the collector\'s mail.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId', 'values' ), 'properties' => array(
                       'nodeId' => $nodeId,
                       'values' => array( 'type' => 'object', 'description' => 'Field identifier => value (text, number, boolean, choice id), as the schema of forms.definition says.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/FormsSubmitted' ), 'policy' => 'public', 'events' => array(),
                   'problems' => array( 401 => array( 'unauthorized' ), 403 => array( 'forbidden' ), 404 => array( 'not_found' ),
                                        409 => array( 'not_api_submittable', 'already_submitted' ), 422 => array( 'invalid', 'unknown_field' ) ),
                   'handler' => array( __CLASS__, 'submit' ) ),
            array( 'id' => 'forms.submissions', 'http' => array( 'GET', '/forms/{nodeId}/submissions' ), 'summary' => 'The submissions of a form, newest first.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => $nodeId,
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/FormsSubmissions' ), 'policy' => array( 'infocollector', 'read' ), 'internal' => true,
                   'handler' => array( __CLASS__, 'submissions' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * The JSON Schema of a submission (pure): one property per field the API can submit, its type from the datatype.
     *
     * @param array[] $fields expInfoCollectionForm::formFields()
     * @return array
     */
    public static function submissionSchema( array $fields )
    {
        $properties = array();
        $required = array();
        foreach ( $fields as $field )
        {
            if ( empty( $field['supported'] ) )
                continue;
            $id = (string)$field['identifier'];
            switch ( (string)$field['type'] )
            {
                case 'ezemail':
                    $schema = array( 'type' => 'string', 'format' => 'email' );
                    break;
                case 'ezinteger':
                    $schema = array( 'type' => 'integer' );
                    break;
                case 'ezfloat':
                    $schema = array( 'type' => 'number' );
                    break;
                case 'ezboolean':
                    $schema = array( 'type' => 'boolean' );
                    break;
                case 'ezoption':
                    $schema = array( 'type' => 'integer', 'enum' => array_values( array_map( function ( $c ) { return (int)$c['id']; }, (array)$field['choices'] ) ) );
                    break;
                default:
                    $schema = array( 'type' => 'string' );
            }
            $schema['title'] = (string)$field['name'];
            $properties[$id] = $schema;
            if ( !empty( $field['required'] ) )
                $required[] = $id;
        }
        $out = array( '$schema' => 'https://json-schema.org/draft/2020-12/schema', 'type' => 'object', 'additionalProperties' => false,
                      'properties' => $properties ? $properties : new stdClass() );
        if ( $required )
            $out['required'] = $required;
        return $out;
    }

    /**
     * A collection as answered (pure apart from nothing): expCommerceExport::collection( $c, true ) in the contract's
     * names, without the user identifier (a hash of the session or address).
     */
    public static function submissionAnswer( array $c )
    {
        $values = array();
        foreach ( isset( $c['values'] ) ? (array)$c['values'] : array() as $v )
            $values[] = array( 'field' => (string)$v['attribute'], 'name' => (string)$v['name'], 'type' => (string)$v['type'], 'text' => (string)$v['text'],
                               'int' => (int)$v['int'], 'float' => (float)$v['float'] );
        return array( 'id' => (int)$c['id'], 'created' => $c['created'], 'modified' => $c['modified'], 'creatorId' => (int)$c['creator_id'], 'values' => $values );
    }

    // ------------------------------------------------------------------ handlers

    /**
     * @return array( eZContentObjectTreeNode, eZContentObject ) a readable node whose object collects information
     * @throws expApiProblem 404
     */
    protected static function form( $nodeId )
    {
        if ( self::$formLoader !== null )
            return call_user_func( self::$formLoader, (int)$nodeId );
        $node = eZContentObjectTreeNode::fetch( (int)$nodeId );
        $object = $node instanceof eZContentObjectTreeNode ? $node->attribute( 'object' ) : null;
        if ( !$object instanceof eZContentObject || !$node->canRead() || (int)$object->attribute( 'status' ) !== eZContentObject::STATUS_PUBLISHED
             || !expInfoCollectionForm::collectors( $object ) )
            throw new expApiProblem( 404, "There is no form at node $nodeId." );
        return array( $node, $object );
    }

    public static function definition( array $input, expApiOperationCall $call )
    {
        list( $node, $object ) = self::form( $input['nodeId'] );
        $call->addTags( array( 'c' . (int)$object->attribute( 'id' ), 'l' . (int)$node->attribute( 'node_id' ) ) );
        // graphql.ini HiddenFieldList[] and HiddenDatatypeList[] (the recipient and sender addresses of the standard forms)
        // are never offered (expApiOperationCall::fieldShown()); a definition carries no stored value, so the anonymous
        // rule of e-mail addresses does not take a visitor's own address field away
        list( $fields, $submittable ) = self::shownFields( $object );
        $answerFields = array();
        foreach ( $fields as $f )
            $answerFields[] = array( 'identifier' => (string)$f['identifier'], 'name' => (string)$f['name'], 'type' => (string)$f['type'], 'required' => (bool)$f['required'],
                                     'supported' => (bool)$f['supported'],
                                     'choices' => array_values( array_map( function ( $c ) { return array( 'id' => (int)$c['id'], 'value' => (string)$c['value'] ); }, (array)$f['choices'] ) ) );
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'objectId' => (int)$object->attribute( 'id' ), 'name' => (string)$object->attribute( 'name' ),
                      'classIdentifier' => (string)$object->attribute( 'class_identifier' ), 'collectorType' => (string)eZInformationCollection::typeForObject( $object ),
                      'anonymous' => (bool)eZInformationCollection::allowAnonymous( $object ), 'handling' => (string)eZInformationCollection::userDataHandling( $object ),
                      'apiSubmittable' => $submittable,
                      'fields' => $answerFields, 'schema' => self::submissionSchema( $fields ) );
    }

    /**
     * The fields of a form the API offers, and whether the API can submit it (pure apart from the form's fields and
     * fieldRules()): graphql.ini HiddenFieldList[] and HiddenDatatypeList[] are never offered; a required field among
     * them makes the form not submittable through the API.
     *
     * @return array( array[] fields, bool submittable )
     */
    public static function shownFields( eZContentObject $object )
    {
        $class = (string)$object->attribute( 'class_identifier' );
        $fields = array();
        $submittable = true;
        foreach ( self::$fieldLister !== null ? call_user_func( self::$fieldLister, $object ) : expInfoCollectionForm::formFields( $object ) as $f )
        {
            if ( expApiOperationCall::fieldShown( $class, (string)$f['identifier'], (string)$f['type'], true ) )
                $fields[] = $f;
            else if ( !empty( $f['required'] ) )
                $submittable = false;
        }
        return array( $fields, $submittable );
    }

    /**
     * @param array $values field identifier => value of a submission
     * @param eZContentObject|array[] $form the form, or its shown fields (shownFields(), tests)
     * @return string[] the identifiers of the submission that are not fields the definition offers
     */
    public static function unknownFields( array $values, $form )
    {
        $fields = $form instanceof eZContentObject ? self::shownFields( $form )[0] : (array)$form;
        $offered = array();
        foreach ( $fields as $f )
            $offered[(string)$f['identifier']] = true;
        return array_values( array_map( 'strval', array_diff_key( $values, $offered ) ? array_keys( array_diff_key( $values, $offered ) ) : array() ) );
    }

    public static function submit( array $input, expApiOperationCall $call )
    {
        list( $node, $object ) = self::form( $input['nodeId'] );
        list( , $submittable ) = self::shownFields( $object );
        if ( !$submittable )
            throw new expApiProblem( 409, 'A required field of this form is hidden from the API (graphql.ini HiddenFieldList[]): submit it on the site.', 'not_api_submittable' );
        $values = is_array( $input['values'] ) ? $input['values'] : array();
        // only the fields the definition offers: a hidden collector (graphql.ini HiddenFieldList[], HiddenDatatypeList[],
        // a recipient or sender address of the site) or any other attribute is never taken from a submission, so the
        // API cannot set what the site configures (the form as a mail relay)
        $unknown = self::unknownFields( $values, $object );
        if ( $unknown )
            throw new expApiProblem( 422, 'Not fields of this form the API may submit: ' . implode( ', ', $unknown ) . '.', 'unknown_field',
                                     array( 'errors' => array_map( function ( $f ) { return array( 'field' => (string)$f, 'message' => 'not a field of this form' ); }, $unknown ) ) );
        try
        {
            $collection = self::$collector !== null ? call_user_func( self::$collector, $object, $values ) : expInfoCollectionForm::collect( $object, $values );
        }
        catch ( expServiceException $e )
        {
            $status = (int)$e->getCode();
            $errors = array();
            foreach ( expInfoCollectionForm::$lastErrors as $field => $message )
                $errors[] = array( 'field' => (string)$field, 'message' => (string)$message );
            if ( $errors )
                throw new expApiProblem( 422, 'The form has errors.', 'invalid', array( 'errors' => $errors ) );
            $codes = array( 401 => 'unauthorized', 403 => 'forbidden', 404 => 'not_found', 409 => 'already_submitted', 422 => 'invalid' );
            throw new expApiProblem( isset( $codes[$status] ) ? $status : 400, $e->getMessage(), isset( $codes[$status] ) ? $codes[$status] : 'bad_request' );
        }
        $mailSent = false;
        if ( self::$mailer !== null )
            $mailSent = (bool)call_user_func( self::$mailer, $object, $node, $collection );
        else if ( class_exists( '\\Exponential\\View\\Kernel\\Content\\Collectinformation' )
                  && method_exists( '\\Exponential\\View\\Kernel\\Content\\Collectinformation', 'sendCollectedMail' ) )
        {
            $mailed = \Exponential\View\Kernel\Content\Collectinformation::sendCollectedMail( $object, $node, $collection );
            $mailSent = is_array( $mailed ) && !empty( $mailed['sent'] );
        }
        return array( 'collectionId' => (int)$collection->attribute( 'id' ), 'handling' => (string)eZInformationCollection::userDataHandling( $object ), 'mailSent' => $mailSent );
    }

    public static function submissions( array $input, expApiOperationCall $call )
    {
        list( , $object ) = self::form( $input['nodeId'] );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 25;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $id = (int)$object->attribute( 'id' );
        $items = array();
        foreach ( (array)eZInformationCollection::fetchCollectionsList( $id, false, false, array( 'limit' => $limit, 'offset' => $offset ), array( 'created', false ) ) as $c )
            $items[] = self::submissionAnswer( expCommerceExport::collection( $c, true ) );
        return array( 'total' => (int)eZInformationCollection::fetchCollectionsCount( $id ), 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }
}

?>
