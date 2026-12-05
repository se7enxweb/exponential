<?php
/**
 * A form of information collection, for the services expinfocollection (ezjscore) and the API set forms: its fields,
 * and the collection of submitted values the way content/collectinformation does it (read access, anonymous
 * collection, unique and overwrite handling, the datatypes' own validation). Not an ezjscore server class: nothing
 * here can be called through ezjscore/call.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package expservices
 */

class expInfoCollectionForm
{
    /** Datatype => the POST variable the datatype reads while collecting: the datatypes a submit can fill. */
    const POST_NAMES = array( 'ezstring' => '_ezstring_data_text_', 'eztext' => '_data_text_', 'ezemail' => '_data_text_', 'ezinteger' => '_data_integer_',
        'ezfloat' => '_data_float_', 'ezboolean' => '_data_boolean_', 'ezoption' => '_data_option_value_' );

    /** The attributes of the current version that collect information. */
    public static function collectors( eZContentObject $o )
    {
        $list = array();
        foreach ( $o->currentVersion()->contentObjectAttributes() as $a )
            if ( $a->contentClassAttributeIsInformationCollector() )
                $list[$a->contentClassAttribute()->attribute( 'identifier' )] = $a;
        return $list;
    }

    /**
     * The fields of a form object: identifier => identifier, name, type, required, supported (the API can submit it),
     * choices (ezoption: id, value).
     *
     * @return array[]
     */
    public static function formFields( eZContentObject $o )
    {
        $out = array();
        foreach ( self::collectors( $o ) as $id => $a )
        {
            $ca = $a->contentClassAttribute();
            $f = array( 'identifier' => $id, 'name' => $ca->attribute( 'name' ), 'type' => $ca->attribute( 'data_type_string' ), 'required' => (bool)$ca->attribute( 'is_required' ),
                'supported' => isset( self::POST_NAMES[$ca->attribute( 'data_type_string' )] ), 'choices' => array() );
            if ( $ca->attribute( 'data_type_string' ) === 'ezoption' )
                foreach ( (array)$a->content()->attribute( 'option_list' ) as $c )
                    $f['choices'][] = array( 'id' => (int)$c['id'], 'value' => $c['value'] );
            $out[$id] = $f;
        }
        return $out;
    }

    /**
     * Collects the values of a form as the signed-in (or anonymous) user, the way content/collectinformation does:
     * read access, anonymous collection, unique and overwrite handling, the datatypes' own validation. Also used by
     * the API set forms (forms.submit).
     *
     * @param eZContentObject $o
     * @param array $values attribute identifier => value (text, number, boolean, choice id)
     * @return eZInformationCollection the stored collection
     * @throws expServiceException 401, 403, 404, 409, 422 (getMessage(); after a failed validation $lastErrors: identifier => message)
     */
    public static function collect( eZContentObject $o, array $values )
    {
        self::$lastErrors = array();
        if ( !$o->canRead() )
            throw new expServiceException( 'No read access to the form', 403 );
        $collectors = self::collectors( $o );
        if ( !$collectors )
            throw new expServiceException( 'The object does not collect information', 404 );
        $user = eZUser::currentUser();
        $logged = $user->attribute( 'is_logged_in' );
        if ( !$logged && !eZInformationCollection::allowAnonymous( $o ) )
            throw new expServiceException( 'Anonymous users cannot submit this form: log in', 401 );
        foreach ( $values as $k => $v )
            if ( !isset( $collectors[$k] ) )
                throw new expServiceException( "'$k' is not a field of this form", 422 );

        $handling = eZInformationCollection::userDataHandling( $o );
        $collection = false;
        if ( $handling === 'unique' || $handling === 'overwrite' )
            $collection = eZInformationCollection::fetchByUserIdentifier( eZInformationCollection::currentUserIdentifier(), $o->attribute( 'id' ) );
        if ( $handling === 'unique' && $collection )
            throw new expServiceException( 'You have already submitted this form', 409 );

        // the datatypes read their input from the HTTP variables: set them, for the time of the submit
        $http = eZHTTPTool::instance();
        $base = 'ContentObjectAttribute';
        $set = array();
        $errors = array();
        foreach ( $collectors as $ident => $a )
        {
            $type = $a->attribute( 'data_type_string' );
            if ( !isset( self::POST_NAMES[$type] ) )
            {
                if ( isset( $values[$ident] ) )
                    throw new expServiceException( "The field '$ident' has a type ($type) that the service cannot submit", 422 );
                continue;
            }
            if ( array_key_exists( $ident, $values ) )
            {
                if ( !is_scalar( $values[$ident] ) )
                    throw new expServiceException( "The value of '$ident' must be a single value", 422 );
                $name = $base . self::POST_NAMES[$type] . $a->attribute( 'id' );
                $http->setPostVariable( $name, $type === 'ezboolean' ? ( $values[$ident] ? 1 : 0 ) : (string)$values[$ident] );
                $set[] = $name;
            }
            else if ( in_array( $type, array( 'ezstring', 'eztext', 'ezemail', 'ezinteger', 'ezfloat' ), true ) )
            {
                // a field left out is sent empty, as the form sends an empty input: the datatype judges it (required or not)
                $name = $base . self::POST_NAMES[$type] . $a->attribute( 'id' );
                $http->setPostVariable( $name, '' );
                $set[] = $name;
            }
        }
        try
        {
            $canCollect = true;
            foreach ( $collectors as $ident => $a )
            {
                $input = null;
                $status = $a->validateInformation( $http, $base, $input );
                if ( $status === eZInputValidator::STATE_INVALID )
                {
                    $canCollect = false;
                    $errors[$ident] = (string)( $a->attribute( 'validation_error' ) ?: 'invalid' );
                }
            }
            if ( !$canCollect )
            {
                self::$lastErrors = $errors;
                throw new expServiceException( 'The form has errors: ' . json_encode( $errors ), 422 );
            }

            $db = eZDB::instance();
            $db->begin();
            $new = false;
            if ( !$collection )
            {
                $collection = eZInformationCollection::create( $o->attribute( 'id' ), eZInformationCollection::currentUserIdentifier() );
                $collection->store();
                $new = true;
            }
            else
                $collection->setAttribute( 'modified', time() );
            foreach ( $collectors as $a )
            {
                $ca = $new ? eZInformationCollectionAttribute::create( $collection->attribute( 'id' ) )
                           : eZInformationCollectionAttribute::fetchByObjectAttributeID( $collection->attribute( 'id' ), $a->attribute( 'id' ) );
                if ( $ca && $a->collectInformation( $collection, $ca, $http, $base ) )
                    $ca->store();
            }
            $db->commit();
            $collection->sync();
        }
        finally
        {
            foreach ( $set as $name )
                unset( $_POST[$name] );
        }
        return $collection;
    }

    /** @var array the field errors of the last collect() that failed validation: identifier => message */
    public static $lastErrors = array();
}

?>
