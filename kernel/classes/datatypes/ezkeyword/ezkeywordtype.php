<?php
/**
 * File containing the eZKeywordType class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZKeywordType ezkeywordtype.php
  \ingroup eZDatatype
  \brief A content datatype which handles keyword indexes

*/



class eZKeywordType extends eZDataType
{
    const DATA_TYPE_STRING = 'ezkeyword';

    public function __construct()
    {
        parent::__construct( self::DATA_TYPE_STRING, ezpI18n::tr( 'kernel/classes/datatypes', 'Keywords', 'Datatype name' ),
                           array( 'serialize_supported' => true ) );
    }

    /*!
     Sets the default value.
    */
    function initializeObjectAttribute( $contentObjectAttribute, $currentVersion, $originalContentObjectAttribute )
    {
        if ( $currentVersion != false )
        {
            $originalContentObjectAttributeID = $originalContentObjectAttribute->attribute( 'id' );
            $contentObjectAttributeID = $contentObjectAttribute->attribute( 'id' );

            // if translating or copying an object
            if ( $originalContentObjectAttributeID != $contentObjectAttributeID )
            {
                // copy keywords links as well
                $keyword = $originalContentObjectAttribute->content();
                if ( is_object( $keyword ) )
                {
                    $keyword->store( $contentObjectAttribute );
                }
            }
            else if ( $originalContentObjectAttribute->attribute( 'version' ) != $contentObjectAttribute->attribute( 'version' ) )
                eZKeyword::copyToVersion( $contentObjectAttribute, $originalContentObjectAttribute );
        }
    }

    /*!
     Validates the input and returns true if the input was
     valid for this datatype.
    */
    function validateObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        $classAttribute = $contentObjectAttribute->contentClassAttribute();

        if ( $http->hasPostVariable( $base . '_ezkeyword_data_text_' . $contentObjectAttribute->attribute( 'id' ) ) )
        {
            $data = $http->postVariable( $base . '_ezkeyword_data_text_' . $contentObjectAttribute->attribute( 'id' ) );

            // The keywords as they will be stored: a value of only commas and
            // spaces has none, and is empty for the required check
            $keyword = new eZKeyword();
            $keyword->initializeKeyword( $data );
            foreach ( is_array( $data ) ? $data : explode( ',', is_scalar( $data ) ? (string)$data : '' ) as $word )
            {
                if ( is_scalar( $word ) && mb_strlen( trim( (string)$word ), 'UTF-8' ) > eZKeyword::MAX_LENGTH )
                {
                    $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                                                                         'A keyword can be at most %1 characters long.' ), eZKeyword::MAX_LENGTH );
                    return eZInputValidator::STATE_INVALID;
                }
            }
            if ( count( $keyword->keywordArray() ) == 0 )
                $data = "";

            if ( $data == "" )
            {
                if ( !$classAttribute->attribute( 'is_information_collector' ) and $contentObjectAttribute->validateIsRequired() )
                {
                    $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                                                                         'Input required.' ) );
                    return eZInputValidator::STATE_INVALID;
                }
            }
        }
        else if ( !$classAttribute->attribute( 'is_information_collector' ) and $contentObjectAttribute->validateIsRequired() )
        {
            $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes', 'Input required.' ) );
            return eZInputValidator::STATE_INVALID;
        }
        return eZInputValidator::STATE_ACCEPTED;
    }

    /*!
     Fetches the http post var keyword input and stores it in the data instance.
    */
    function fetchObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        if ( $http->hasPostVariable( $base . '_ezkeyword_data_text_' . $contentObjectAttribute->attribute( 'id' ) ) )
        {
            $data = $http->postVariable( $base . '_ezkeyword_data_text_' . $contentObjectAttribute->attribute( 'id' ) );
            $keyword = new eZKeyword();
            $keyword->initializeKeyword( $data );
            $contentObjectAttribute->setContent( $keyword );
            return true;
        }
        return false;
    }

    /*!
     Does nothing since it uses the data_text field in the content object attribute.
     See fetchObjectAttributeHTTPInput for the actual storing.
    */
    function storeObjectAttribute( $attribute )
    {
        // create keyword index
        $keyword = $attribute->content();
        if ( is_object( $keyword ) )
        {
            $keyword->store( $attribute );
        }
    }

    function storeClassAttribute( $attribute, $version )
    {
    }

    function storeDefinedClassAttribute( $attribute )
    {
    }

    function validateClassAttributeHTTPInput( $http, $base, $attribute )
    {
        return eZInputValidator::STATE_ACCEPTED;
    }

    function fixupClassAttributeHTTPInput( $http, $base, $attribute )
    {
    }

    function fetchClassAttributeHTTPInput( $http, $base, $attribute )
    {
        return true;
    }

    /*!
     Returns the content.
    */
    function objectAttributeContent( $attribute )
    {
        $keyword = new eZKeyword();
        $keyword->fetch( $attribute );

        return $keyword;
    }

    /*!
     Returns the meta data used for storing search indeces.
    */
    function metaData( $attribute )
    {
        $keyword = new eZKeyword();
        $keyword->fetch( $attribute );
        $return = $keyword->keywordString();

        return $return;
    }

    /*!
     Delete stored object attribute
    */
    function deleteStoredObjectAttribute( $contentObjectAttribute, $version = null )
    {
        if ( $version != null ) // Discarding a draft leaves the keywords all versions share
        {
            eZKeyword::removeVersion( (int)$contentObjectAttribute->attribute( 'id' ), (int)$version );
            return;
        }

        $contentObjectAttributeID = (int)$contentObjectAttribute->attribute( "id" );

        $db = eZDB::instance();

        /* First we retrieve all the keyword IDs related to this object attribute */
        if ( $db->databaseName() === 'mongo' )
        {
            $res = $db->aggregate( 'ezkeyword_attribute_link', [
                [ '$match'   => [ 'objectattribute_id' => (int)$contentObjectAttributeID ] ],
                [ '$project' => [ '_id' => 0, 'keyword_id' => 1 ] ],
            ] );
        }
        else
        {
            $res = $db->arrayQuery( "SELECT keyword_id
                                 FROM ezkeyword_attribute_link
                                 WHERE objectattribute_id='$contentObjectAttributeID'" );
        }
        if ( !is_array( $res ) || !count ( $res ) )
        {
            /* If there are no keywords at all, we abort the function as there
             * is nothing more to do */
            return;
        }
        $keywordIDs = array();
        foreach ( $res as $record )
            $keywordIDs[] = (int)$record['keyword_id'];
        $keywordIDString = implode( ', ', $keywordIDs );

        /* Then we see which ones only have a count of 1 (i.e. only used by this attribute) */
        if ( $db->databaseName() === 'mongo' )
        {
            // Group links by keyword_id, keep only those with exactly 1 reference
            $res = $db->aggregate( 'ezkeyword_attribute_link', [
                [ '$match'  => [ 'keyword_id' => [ '$in' => $keywordIDs ] ] ],
                [ '$group'  => [ '_id' => '$keyword_id', 'cnt' => [ '$sum' => 1 ] ] ],
                [ '$match'  => [ 'cnt' => 1 ] ],
                [ '$project' => [ '_id' => 0, 'keyword_id' => '$_id' ] ],
            ] );
        }
        else
        {
            $res = $db->arrayQuery( "SELECT keyword_id
                                 FROM ezkeyword, ezkeyword_attribute_link
                                 WHERE ezkeyword.id = ezkeyword_attribute_link.keyword_id
                                     AND ezkeyword.id IN ($keywordIDString)
                                 GROUP BY keyword_id
                                 HAVING COUNT(*) = 1" );
        }
        $unusedKeywordIDs = array();
        foreach ( $res as $record )
            $unusedKeywordIDs[] = (int)$record['keyword_id'];

        /* Then we delete those unused keywords */
        if ( !empty( $unusedKeywordIDs ) )
        {
            if ( $db->databaseName() === 'mongo' )
                $db->deleteWhere( 'ezkeyword', [ 'id' => [ '$in' => $unusedKeywordIDs ] ] );
            else
            {
                $unusedKeywordIDString = implode( ', ', $unusedKeywordIDs );
                $db->query( "DELETE FROM ezkeyword WHERE id IN ($unusedKeywordIDString)" );
            }
        }

        /* And as last we remove the link between the keyword and the object attribute */
        if ( $db->databaseName() === 'mongo' )
            $db->deleteWhere( 'ezkeyword_attribute_link', [ 'objectattribute_id' => (int)$contentObjectAttributeID ] );
        else
            $db->query( "DELETE FROM ezkeyword_attribute_link
                     WHERE objectattribute_id='$contentObjectAttributeID'" );
    }

    /*!
     Returns the content of the keyword for use as a title
    */
    function title( $attribute, $name = null )
    {
        $keyword = new eZKeyword();
        $keyword->fetch( $attribute );
        $return = $keyword->keywordString();

        return $return;
    }

    function hasObjectAttributeContent( $contentObjectAttribute )
    {
        $keyword = new eZKeyword();
        $keyword->fetch( $contentObjectAttribute );
        $array = $keyword->keywordArray();

        return count( $array ) > 0;
    }

    function isIndexable()
    {
        return true;
    }

    /**
     *
     * Returns string representation of an contentobjectattribute data for simplified export
     *
     * @param eZContentObjectAttribute $contentObjectAttribute
     * @return string
     */
    function toString( $contentObjectAttribute )
    {
        $keyword = new eZKeyword();
        $keyword->fetch( $contentObjectAttribute  );
        return  $keyword->keywordString();
    }

    function fromString( $contentObjectAttribute, $string )
    {
        $keyword = new eZKeyword();
        $keyword->initializeKeyword( $string );
        $contentObjectAttribute->setContent( $keyword );
        return true;
    }

    function serializeContentObjectAttribute( $package, $objectAttribute )
    {
        $node = $this->createContentObjectAttributeDOMNode( $objectAttribute );

        $keyword = new eZKeyword();
        $keyword->fetch( $objectAttribute );
        $keyWordString = $keyword->keywordString();
        $dom = $node->ownerDocument;
        $keywordStringNode = $dom->createElement( 'keyword-string' );
        $keywordStringNode->appendChild( $dom->createTextNode( $keyWordString ) );
        $node->appendChild( $keywordStringNode );

        return $node;
    }

    function unserializeContentObjectAttribute( $package, $objectAttribute, $attributeNode )
    {
        // A package without the element gives no keywords
        $keywordStringNode = $attributeNode->getElementsByTagName( 'keyword-string' )->item( 0 );
        $keyWordString = $keywordStringNode ? $keywordStringNode->textContent : '';
        $keyword = new eZKeyword();
        $keyword->initializeKeyword( $keyWordString );
        $objectAttribute->setContent( $keyword );
    }

    function supportsBatchInitializeObjectAttribute()
    {
        return true;
    }
}

eZDataType::register( eZKeywordType::DATA_TYPE_STRING, 'eZKeywordType' );

?>
