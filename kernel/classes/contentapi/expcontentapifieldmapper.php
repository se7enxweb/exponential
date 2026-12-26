<?php
/**
 * The value of each datatype in the content REST API and its JSON Schema, side by side in one table, so the OpenAPI
 * document and the answers cannot drift apart. The value types (Image, RichText, Price ...) carry the names and the
 * fields of the GraphQL value types (expGraphQLTypes); expContentApiFieldMapperTest pins that parity.
 *
 * A datatype without a mapping of its own is a string (its toString()), as in the GraphQL schema.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApiFieldMapper
{
    /** The prefix of a component reference. */
    const REF = '#/components/schemas/';

    /** @var expContentApiContext|null */
    protected $context;

    /**
     * @param expContentApiContext|null $context null when only schemas are asked for (the OpenAPI document)
     */
    public function __construct( $context = null )
    {
        $this->context = $context;
    }

    /**
     * @param string $name a component
     * @return array a reference to it
     */
    public static function ref( $name )
    {
        return array( '$ref' => self::REF . $name );
    }

    /**
     * @param array $schema
     * @return array the schema, or null (JSON Schema 2020-12 as OpenAPI 3.1 reads it)
     */
    public static function nullable( array $schema )
    {
        if ( isset( $schema['type'] ) && is_string( $schema['type'] ) )
        {
            $schema['type'] = array( $schema['type'], 'null' );
            return $schema;
        }
        return array( 'oneOf' => array( $schema, array( 'type' => 'null' ) ) );
    }

    /**
     * @param array $items
     * @return array a list that is never null (empty when the field is empty)
     */
    protected static function listOf( array $items )
    {
        return array( 'type' => 'array', 'items' => $items );
    }

    /**
     * The value types: component name => schema. Independent of the classes (the core of every document).
     *
     * @return array
     */
    public static function valueSchemas()
    {
        $string = array( 'type' => 'string' );
        $nString = array( 'type' => array( 'string', 'null' ) );
        $nInt = array( 'type' => array( 'integer', 'null' ) );
        $nNumber = array( 'type' => array( 'number', 'null' ) );
        $object = function ( $description, array $properties, ?array $required = null ) {
            return array( 'type' => 'object', 'description' => $description,
                          'required' => $required === null ? array_keys( $properties ) : $required,
                          'properties' => $properties );
        };
        return array(
            'Tag' => $object( 'A tag of eztags: a keyword in a tree of keywords (the keyword in the translation of the field).', array(
                'id' => array( 'type' => 'integer' ), 'keyword' => $string, 'remoteId' => $nString,
                'parentId' => array( 'type' => 'integer', 'description' => '0 for a top tag.' ),
                'mainTagId' => array( 'type' => 'integer', 'description' => 'The tag this one is a synonym of (0: none).' ),
                'depth' => $nInt, 'pathString' => $nString,
                'languages' => array( 'type' => 'array', 'items' => $string ) ) ),
            'ImageVariation' => $object( 'An image in one alias of image.ini.', array(
                'alias' => $string, 'url' => $nString, 'width' => $nInt, 'height' => $nInt, 'mimeType' => $nString ) ),
            'Image' => $object( 'An image field: the original and the aliases asked for (imageAliases).', array(
                'alt' => $nString, 'url' => $nString, 'width' => $nInt, 'height' => $nInt, 'mimeType' => $nString,
                'focalPoint' => self::nullable( self::ref( 'ImageFocalPoint' ) ) + array( 'description' => 'The focal point the editor set, in whole percent of the original; null without one.' ),
                'variations' => self::listOf( self::ref( 'ImageVariation' ) ) ) ),
            'ImageFocalPoint' => $object( 'A focal point in whole percent from the left and from the top.', array( 'x' => array( 'type' => 'integer' ), 'y' => array( 'type' => 'integer' ) ) ),
            'RichText' => $object( 'A rich text field (ezxmltext).', array(
                'html' => $nString + array( 'description' => 'Rendered HTML, as the site shows it.' ),
                'text' => $nString + array( 'description' => 'Plain text.' ),
                'xml' => $nString + array( 'description' => 'The stored XML.' ),
                'links' => self::listOf( self::ref( 'RichTextLink' ) ) + array(
                    'description' => 'Every link of the stored XML, in the order of the document, with the address the site links to (resolved with the reader\'s rights; at most 500 links are resolved, the others have href null). The same as RichText.links in GraphQL.' ),
                'customTags' => self::listOf( self::ref( 'RichTextCustomTag' ) ) + array(
                    'description' => 'The custom tags of the stored XML as data, in the order of the document. The same as RichText.customTags in GraphQL.' ) ) ),
            'RichTextCustomTag' => $object( 'A custom tag of a rich text field (a <custom> of the stored XML): typed attributes for a library tag.', array(
                'name' => $string + array( 'description' => 'The name as stored (an alias for an old tag id).' ),
                'tag' => $nString + array( 'description' => 'The tag the name stands for; null for a tag the site does not define.' ),
                'library' => array( 'type' => 'boolean' ),
                'inline' => array( 'type' => 'boolean' ),
                'attributes' => self::listOf( self::ref( 'RichTextCustomTagAttribute' ) ),
                'errors' => self::listOf( $string ),
                'text' => $nString,
                'children' => self::listOf( self::ref( 'RichTextCustomTag' ) ) ) ),
            'RichTextCustomTagAttribute' => $object( 'An attribute of a custom tag.', array(
                'name' => $string, 'type' => $string,
                'value' => $nString + array( 'description' => 'The value (true/false, an ISO date, a number as text); the default for an invalid stored value.' ) ) ),
            'RichTextLink' => $object( 'A link of a rich text field (a <link> of the stored XML) and the address the site itself links to.', array(
                'urlId' => $nInt + array( 'description' => 'The url_id of the link: an entry of the table of external addresses.' ),
                'url' => $nString + array( 'description' => 'The external address as stored, as data: http, https, mailto, tel or relative; null for any other scheme and for //host. Link with href.' ),
                'nodeId' => $nInt + array( 'description' => 'The node the link names (node_id), or the node of the content the reader may read.' ),
                'objectId' => $nInt + array( 'description' => 'The content object the link names (object_id), or the one of the node the reader may read.' ),
                'nodeRemoteId' => $nString + array( 'description' => 'The remote id of the node (as stored, or of the node the reader may read).' ),
                'objectRemoteId' => $nString + array( 'description' => 'The remote id of the content object (as stored, or of the content the reader may read).' ),
                'href' => $nString + array( 'description' => 'The address the site links to; null when the reader may not read the content, it does not exist, or the address is unsafe.' ),
                'anchor' => $nString + array( 'description' => 'The anchor of the link (anchor_name), already added to href after a #.' ) ) ),
            'BinaryFile' => $object( 'A file field.', array( 'fileName' => $nString, 'mimeType' => $nString, 'size' => $nInt, 'url' => $nString,
                'storedName' => $nString + array( 'description' => 'The name of the file in the storage.' ),
                'path' => $nString + array( 'description' => 'The file in the storage, as a design links it (/var/site/storage/original/image/<name>).' ) ) ),
            'Price' => $object( 'A price field.', array( 'price' => $nNumber, 'incVat' => $nNumber, 'exVat' => $nNumber, 'vatPercent' => $nNumber,
                'hasDiscount' => array( 'type' => array( 'boolean', 'null' ), 'description' => 'Whether a discount of the reader applies (eZDiscount rules).' ),
                'discountPercent' => $nNumber + array( 'description' => 'The reader\'s discount in percent; 0 without one.' ),
                'discountIncVat' => $nNumber + array( 'description' => 'The price with VAT after the reader\'s discount.' ),
                'discountExVat' => $nNumber + array( 'description' => 'The price without VAT after the reader\'s discount.' ) ) ),
            'Link' => $object( 'A URL field.', array( 'url' => $nString, 'text' => $nString ) ),
            'SelectionOption' => $object( 'A chosen option of a selection field.', array( 'id' => array( 'type' => 'integer' ), 'name' => $nString ) ),
            'Country' => $object( 'A country.', array( 'code' => $string, 'name' => $nString ) ),
            'Author' => $object( 'An author of an authors field.', array( 'name' => $nString ) ),
            'Matrix' => $object( 'A matrix field: its column names and its rows.', array(
                'columns' => self::listOf( $string ), 'rows' => self::listOf( self::listOf( $nString ) ) ) ),
            'GeoLocation' => $object( 'A map location field (ezgmaplocation).', array( 'latitude' => $nNumber, 'longitude' => $nNumber, 'address' => $nString ) ),
            'Rating' => $object( 'A star rating field (ezsrrating): the average of the votes and how many there are.', array(
                'average' => $nNumber, 'count' => array( 'type' => 'integer' ) ) ),
            'Metadata' => $object( 'A meta data field (xrowmetadata): what search engines and sitemaps read.', array(
                'title' => $nString, 'description' => $nString, 'keywords' => self::listOf( $string ), 'priority' => $nString,
                'change' => $nString, 'sitemapUse' => array( 'type' => array( 'boolean', 'null' ) ), 'canonicalUrl' => $nString ) ),
            'EnhancedLink' => $object( 'An enhanced link field (ngenhancedlink): a link to content of the site or to an address outside it.', array(
                'type' => array( 'type' => array( 'string', 'null' ), 'enum' => array( 'internal', 'external', null ), 'description' => 'internal or external.' ),
                'url' => $nString + array( 'description' => 'The address: of the content in this siteaccess, or the external one.' ),
                'label' => $nString, 'target' => $nString, 'suffix' => $nString, 'rel' => $nString,
                'reference' => $nString + array( 'description' => 'The reference as stored: the content id of an internal link (content imported from another installation may keep that installation\'s id), the address of an external one.' ),
                'content' => self::nullable( self::ref( 'ContentReference' ) ) ) ),
            'Option' => $object( 'A choice of an option field (ezoption).', array( 'id' => $nInt, 'value' => $nString, 'additionalPrice' => $nNumber ) ),
            'OptionList' => $object( 'An option field (ezoption): its name and its choices.', array(
                'name' => $nString, 'options' => self::listOf( self::ref( 'Option' ) ) ) ),
            'OptionGroup' => $object( 'A group of a multi-option field (ezmultioption).', array(
                'name' => $nString, 'options' => self::listOf( self::ref( 'Option' ) ) ) ),
            'Range' => $object( 'A range option field (ezrangeoption).', array( 'name' => $nString, 'start' => $nNumber, 'stop' => $nNumber, 'step' => $nNumber ) ),
            'CurrencyPrice' => $object( 'A price of a multi-price field (ezmultiprice) in one currency.', array(
                'currency' => $string, 'value' => $nNumber, 'type' => $nInt ) ),
            'EnumValue' => $object( 'A chosen value of an enumeration field (ezenum).', array( 'element' => $nString, 'value' => $nString ) ),
            'ContentReference' => $object( 'Content a relation field points to, when the user may read it: follow href for all of it.', array(
                'id' => array( 'type' => 'integer' ), 'remoteId' => $string, 'classIdentifier' => $string, 'name' => $string,
                'mainLocationId' => $nInt, 'url' => $nString, 'href' => $string ) ),
        );
    }

    /**
     * The schema of a field of an attribute.
     *
     * @param array $attribute an attribute of expGraphQLClassCatalogue
     * @return array
     */
    public function schema( array $attribute )
    {
        $schema = $this->mapping( $attribute, false );
        $description = trim( $attribute['name'] . ( isset( $attribute['description'] ) && $attribute['description'] !== '' ? ': ' . $attribute['description'] : '' )
                             . ' (' . $attribute['datatype'] . ')' );
        if ( isset( $schema['$ref'] ) || isset( $schema['oneOf'] ) )
            return array( 'description' => $description ) + $schema;
        $schema['description'] = $description;
        if ( $attribute['datatype'] === 'ezselection' && !empty( $attribute['options'] ) )
            $schema['x-exponential-options'] = array_map( 'strval', array_values( (array)$attribute['options'] ) );
        return $schema;
    }

    /**
     * Properties a field adds beside its own, for a structured form of a value whose own property keeps the old
     * string form for compatibility: an eztags field "tags" (the serialized string of eztags, deprecated since 6.0.15)
     * gets "tags_tags", the list of its tags. Name => schema; none for other datatypes or where the name is taken.
     *
     * @param array $attribute an attribute of expGraphQLClassCatalogue
     * @param string[] $taken the identifiers of the class's attributes
     * @return array
     */
    public static function companions( array $attribute, array $taken = array() )
    {
        if ( $attribute['datatype'] !== 'eztags' )
            return array();
        $name = (string)$attribute['identifier'] . '_tags';
        if ( in_array( $name, $taken, true ) )
            return array();
        return array( $name => array( 'description' => 'The tags of ' . (string)$attribute['identifier'] . ' (eztags), each with id, keyword and place in the tree.',
                                      'type' => 'array', 'items' => self::ref( 'Tag' ) ) );
    }

    /**
     * The values of companions(): the tags of an eztags field, an empty list without tags or without eztags.
     *
     * @param array $attribute
     * @param eZContentObjectAttribute|null $field
     * @param string[] $taken
     * @return array name => value
     */
    public function companionValues( array $attribute, $field, array $taken = array() )
    {
        $values = array();
        foreach ( self::companions( $attribute, $taken ) as $name => $schema )
        {
            $tags = array();
            if ( $field instanceof eZContentObjectAttribute && class_exists( 'expGraphQLTagsSource' ) )
            {
                $source = new expGraphQLTagsSource();
                if ( $source->isAvailable() )
                    foreach ( $source->tagsOfField( $field ) as $tag )
                        $tags[] = self::tagShape( $tag );
            }
            $values[$name] = $tags;
        }
        return $values;
    }

    /**
     * @param array $tag a tag of expGraphQLTagsSource::value()
     * @return array the Tag of the contract
     */
    public static function tagShape( array $tag )
    {
        return array( 'id' => (int)$tag['id'], 'keyword' => (string)$tag['keyword'],
                      'remoteId' => isset( $tag['remoteId'] ) && $tag['remoteId'] !== '' ? (string)$tag['remoteId'] : null,
                      'parentId' => (int)$tag['parentId'], 'mainTagId' => (int)$tag['mainTagId'],
                      'depth' => isset( $tag['depth'] ) ? (int)$tag['depth'] : null,
                      'pathString' => isset( $tag['pathString'] ) && $tag['pathString'] !== '' ? (string)$tag['pathString'] : null,
                      'languages' => array_values( array_map( 'strval', isset( $tag['languages'] ) ? (array)$tag['languages'] : array() ) ) );
    }

    /**
     * The value of a field.
     *
     * @param array $attribute an attribute of expGraphQLClassCatalogue
     * @param eZContentObjectAttribute|null $field
     * @return mixed
     */
    public function value( array $attribute, $field )
    {
        $mapping = $this->mapping( $attribute, true );
        if ( !$field instanceof eZContentObjectAttribute )
            return $mapping[1];
        return $mapping[0]( $field );
    }

    /**
     * @param array $attribute
     * @param bool $withValue
     * @return array the schema (without $withValue), or array( value function, value of a missing field )
     */
    protected function mapping( array $attribute, $withValue )
    {
        $ctx = $this->context;
        $text = function ( eZContentObjectAttribute $f ) { return $f->hasContent() ? (string)$f->toString() : null; };
        $nString = array( 'type' => array( 'string', 'null' ) );
        switch ( $attribute['datatype'] )
        {
            case 'ezstring':
            case 'eztext':
            case 'ezemail':
            case 'ezisbn':
            case 'ezidentifier':
                return $withValue ? array( $text, null ) : $nString;
            case 'ezinteger':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) { return $f->hasContent() ? (int)$f->attribute( 'data_int' ) : null; }, null )
                                  : array( 'type' => array( 'integer', 'null' ) );
            case 'ezfloat':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) { return $f->hasContent() ? (float)$f->attribute( 'data_float' ) : null; }, null )
                                  : array( 'type' => array( 'number', 'null' ) );
            case 'ezboolean':
            case 'ezsubtreesubscription':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) { return (bool)$f->attribute( 'data_int' ); }, null )
                                  : array( 'type' => array( 'boolean', 'null' ) );
            case 'ezdate':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) { return expGraphQLTypes::isoDate( $f->attribute( 'data_int' ), true ); }, null )
                                  : array( 'type' => array( 'string', 'null' ), 'format' => 'date' );
            case 'ezdatetime':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) { return expGraphQLTypes::isoDate( $f->attribute( 'data_int' ) ); }, null )
                                  : array( 'type' => array( 'string', 'null' ), 'format' => 'date-time' );
            case 'eztime':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    if ( !$f->hasContent() )
                        return null;
                    $seconds = (int)$f->attribute( 'data_int' );
                    return sprintf( '%02d:%02d:%02d', intdiv( $seconds, 3600 ) % 24, intdiv( $seconds, 60 ) % 60, $seconds % 60 );
                }, null ) : array( 'type' => array( 'string', 'null' ), 'pattern' => '^\d{2}:\d{2}:\d{2}$' );
            case 'ezxmltext':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    if ( !$f->hasContent() )
                        return null;
                    $rich = new expGraphQLRichText( (string)$f->attribute( 'data_text' ), $f );
                    return array( 'html' => $rich->html(), 'text' => $rich->text(), 'xml' => $rich->xml(), 'links' => $rich->links(),
                                  'customTags' => $rich->customTags() );
                }, null ) : self::nullable( self::ref( 'RichText' ) );
            case 'ezimage':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) use ( $ctx ) { return $f->hasContent() ? $ctx->image( $f ) : null; }, null )
                                  : self::nullable( self::ref( 'Image' ) );
            case 'ezbinaryfile':
            case 'ezmedia':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) use ( $ctx ) {
                    $file = $f->hasContent() ? $f->content() : null;
                    if ( !is_object( $file ) )
                        return null;
                    $name = (string)$file->attribute( 'original_filename' );
                    $stored = (string)$file->attribute( 'filename' );
                    $path = (string)$file->attribute( 'filepath' );
                    return array( 'fileName' => $name, 'mimeType' => (string)$file->attribute( 'mime_type' ),
                                  'size' => (int)$file->attribute( 'filesize' ),
                                  'storedName' => $stored !== '' ? $stored : null, 'path' => $path !== '' ? '/' . ltrim( $path, '/' ) : null,
                                  'url' => $ctx->siteUrl( 'content/download/' . (int)$f->attribute( 'contentobject_id' ) . '/' . (int)$f->attribute( 'id' ) . '/file/' . rawurlencode( $name ) ) );
                }, null ) : self::nullable( self::ref( 'BinaryFile' ) );
            case 'ezprice':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $price = $f->content();
                    if ( !is_object( $price ) )
                        return null;
                    return array( 'price' => (float)$price->attribute( 'price' ), 'incVat' => (float)$price->attribute( 'inc_vat_price' ),
                                  'exVat' => (float)$price->attribute( 'ex_vat_price' ), 'vatPercent' => (float)$price->attribute( 'vat_percent' ),
                                  // the discount of the reader (eZDiscount rules of the current user), as a design's price shows it
                                  'hasDiscount' => (bool)$price->attribute( 'has_discount' ), 'discountPercent' => (float)$price->attribute( 'discount_percent' ),
                                  'discountIncVat' => (float)$price->attribute( 'discount_price_inc_vat' ), 'discountExVat' => (float)$price->attribute( 'discount_price_ex_vat' ) );
                }, null ) : self::nullable( self::ref( 'Price' ) );
            case 'ezurl':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    return $f->hasContent() ? array( 'url' => (string)$f->content(), 'text' => (string)$f->attribute( 'data_text' ) ) : null;
                }, null ) : self::nullable( self::ref( 'Link' ) );
            case 'ezselection':
                $options = isset( $attribute['options'] ) ? (array)$attribute['options'] : array();
                return $withValue ? array( function ( eZContentObjectAttribute $f ) use ( $options ) {
                    $chosen = array();
                    foreach ( (array)$f->content() as $id )
                    {
                        if ( $id === '' || $id === null )
                            continue;
                        $chosen[] = array( 'id' => (int)$id, 'name' => isset( $options[(int)$id] ) ? (string)$options[(int)$id] : null );
                    }
                    return $chosen;
                }, array() ) : self::listOf( self::ref( 'SelectionOption' ) );
            case 'ezcountry':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $content = $f->content();
                    if ( is_array( $content ) && isset( $content['value'] ) && is_array( $content['value'] ) )
                        $content = $content['value'];
                    $countries = array();
                    foreach ( is_array( $content ) ? $content : array() as $code => $country )
                    {
                        if ( is_array( $country ) && !empty( $country['Alpha2'] ) )
                            $countries[] = array( 'code' => (string)$country['Alpha2'], 'name' => isset( $country['Name'] ) ? (string)$country['Name'] : null );
                        else if ( is_string( $code ) && $code !== '' && $country !== '' )
                            $countries[] = array( 'code' => $code, 'name' => null );
                    }
                    return $countries;
                }, array() ) : self::listOf( self::ref( 'Country' ) );
            case 'ezkeyword':
            case 'sckenhancedselection':
            case 'ngclasslist':
                $datatype = $attribute['datatype'];
                return $withValue ? array( function ( eZContentObjectAttribute $f ) use ( $datatype ) {
                    $content = $f->content();
                    if ( $datatype === 'ezkeyword' )
                        return is_object( $content ) ? array_values( array_map( 'strval', (array)$content->keywordArray() ) ) : array();
                    if ( $datatype === 'ngclasslist' )
                        return is_array( $content ) && isset( $content['class_identifiers'] ) ? array_values( array_map( 'strval', (array)$content['class_identifiers'] ) ) : array();
                    return array_values( array_filter( array_map( 'strval', (array)$content ), 'strlen' ) );
                }, array() ) : self::listOf( array( 'type' => 'string' ) );
            case 'ezauthor':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $author = $f->content();
                    $authors = array();
                    foreach ( is_object( $author ) ? (array)$author->attribute( 'author_list' ) : array() as $entry )
                        $authors[] = array( 'name' => isset( $entry['name'] ) ? (string)$entry['name'] : null );
                    return $authors;
                }, array() ) : self::listOf( self::ref( 'Author' ) );
            case 'ezmatrix':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $matrix = $f->content();
                    if ( !is_object( $matrix ) )
                        return null;
                    $columns = $matrix->attribute( 'columns' );
                    $rows = $matrix->attribute( 'rows' );
                    $names = array();
                    foreach ( isset( $columns['sequential'] ) ? $columns['sequential'] : array() as $column )
                        $names[] = (string)$column['name'];
                    $values = array();
                    foreach ( isset( $rows['sequential'] ) ? $rows['sequential'] : array() as $row )
                        $values[] = array_values( array_map( 'strval', (array)$row['columns'] ) );
                    return array( 'columns' => $names, 'rows' => $values );
                }, null ) : self::nullable( self::ref( 'Matrix' ) );
            case 'ezobjectrelation':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) use ( $ctx ) {
                    $id = (int)$f->attribute( 'data_int' );
                    $list = $id > 0 ? $ctx->references( array( $id ), $f->attribute( 'language_code' ) ) : array();
                    return $list ? $list[0] : null;
                }, null ) : self::nullable( self::ref( 'ContentReference' ) );
            case 'ezobjectrelationlist':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) use ( $ctx ) {
                    $content = $f->content();
                    $ids = array();
                    foreach ( isset( $content['relation_list'] ) ? (array)$content['relation_list'] : array() as $relation )
                        $ids[] = (int)$relation['contentobject_id'];
                    return $ctx->references( $ids, $f->attribute( 'language_code' ) );
                }, array() ) : self::listOf( self::ref( 'ContentReference' ) );
            case 'ezgmaplocation':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $location = $f->hasContent() ? $f->content() : null;
                    if ( !is_object( $location ) )
                        return null;
                    return array( 'latitude' => is_numeric( $location->attribute( 'latitude' ) ) ? (float)$location->attribute( 'latitude' ) : null,
                                  'longitude' => is_numeric( $location->attribute( 'longitude' ) ) ? (float)$location->attribute( 'longitude' ) : null,
                                  'address' => (string)$location->attribute( 'address' ) );
                }, null ) : self::nullable( self::ref( 'GeoLocation' ) );
            case 'ezsrrating':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $rating = $f->content();
                    if ( !is_object( $rating ) )
                        return array( 'average' => null, 'count' => 0 );
                    $count = (int)$rating->attribute( 'rating_count' );
                    return array( 'average' => $count > 0 ? round( (float)$rating->attribute( 'rating_average' ), 2 ) : null, 'count' => $count );
                }, null ) : self::nullable( self::ref( 'Rating' ) );
            case 'xrowmetadata':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $meta = $f->content();
                    if ( !is_object( $meta ) )
                        return null;
                    $read = function ( $name ) use ( $meta ) { return isset( $meta->$name ) && $meta->$name !== '' ? $meta->$name : null; };
                    return array( 'title' => $read( 'title' ) === null ? null : (string)$read( 'title' ),
                                  'description' => $read( 'description' ) === null ? null : (string)$read( 'description' ),
                                  'keywords' => array_values( array_filter( array_map( 'strval', (array)$read( 'keywords' ) ), 'strlen' ) ),
                                  'priority' => $read( 'priority' ) === null ? null : (string)$read( 'priority' ),
                                  'change' => $read( 'change' ) === null ? null : (string)$read( 'change' ),
                                  'sitemapUse' => $read( 'sitemap_use' ) === null ? null : (bool)$read( 'sitemap_use' ),
                                  'canonicalUrl' => $read( 'canonical_url' ) === null ? null : (string)$read( 'canonical_url' ) );
                }, null ) : self::nullable( self::ref( 'Metadata' ) );
            case 'ngenhancedlink':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) use ( $ctx ) {
                    $link = $f->hasContent() ? $f->content() : null;
                    if ( !is_object( $link ) || $link->reference === null || $link->reference === '' )
                        return null;
                    $external = $link->type === 'external';
                    $suffix = $link->suffix !== null ? (string)$link->suffix : '';
                    $reference = null;
                    if ( !$external && (int)$link->reference > 0 )
                    {
                        $found = $ctx->references( array( (int)$link->reference ), false );
                        $reference = $found ? $found[0] : null;
                    }
                    return array( 'type' => $external ? 'external' : 'internal',
                                  'url' => $external ? (string)$link->reference : ( $reference !== null && $reference['url'] !== null ? $reference['url'] . $suffix : null ),
                                  'label' => $link->label !== null && $link->label !== '' ? (string)$link->label : null,
                                  'target' => $link->target !== null ? (string)$link->target : null,
                                  'suffix' => $suffix, 'rel' => $link->relAttribute !== null ? (string)$link->relAttribute : null,
                                  'reference' => (string)$link->reference, 'content' => $reference );
                }, null ) : self::nullable( self::ref( 'EnhancedLink' ) );
            case 'ezoption':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $option = $f->content();
                    if ( !is_object( $option ) )
                        return null;
                    return array( 'name' => (string)$option->attribute( 'name' ), 'options' => expGraphQLFieldMapper::options( (array)$option->attribute( 'option_list' ) ) );
                }, null ) : self::nullable( self::ref( 'OptionList' ) );
            case 'ezmultioption':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $multi = $f->content();
                    $groups = array();
                    foreach ( is_object( $multi ) ? (array)$multi->attribute( 'multioption_list' ) : array() as $group )
                        $groups[] = array( 'name' => isset( $group['name'] ) ? (string)$group['name'] : null,
                                           'options' => expGraphQLFieldMapper::options( isset( $group['optionlist'] ) ? (array)$group['optionlist'] : array() ) );
                    return $groups;
                }, array() ) : self::listOf( self::ref( 'OptionGroup' ) );
            case 'ezrangeoption':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $range = $f->content();
                    if ( !is_object( $range ) )
                        return null;
                    return array( 'name' => (string)$range->attribute( 'name' ), 'start' => (float)$range->attribute( 'start_value' ),
                                  'stop' => (float)$range->attribute( 'stop_value' ), 'step' => (float)$range->attribute( 'step_value' ) );
                }, null ) : self::nullable( self::ref( 'Range' ) );
            case 'ezmultiprice':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $multi = $f->content();
                    $prices = array();
                    foreach ( is_object( $multi ) ? (array)$multi->attribute( 'price_list' ) : array() as $price )
                    {
                        if ( is_object( $price ) )
                            $prices[] = array( 'currency' => (string)$price->attribute( 'currency_code' ), 'value' => (float)$price->attribute( 'value' ),
                                               'type' => (int)$price->attribute( 'type' ) );
                    }
                    return $prices;
                }, array() ) : self::listOf( self::ref( 'CurrencyPrice' ) );
            case 'ezenum':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $enum = $f->content();
                    $values = array();
                    foreach ( is_object( $enum ) ? (array)$enum->attribute( 'enumobject_list' ) : array() as $value )
                    {
                        if ( is_object( $value ) )
                            $values[] = array( 'element' => (string)$value->attribute( 'enumelement' ), 'value' => (string)$value->attribute( 'enumvalue' ) );
                    }
                    return $values;
                }, array() ) : self::listOf( self::ref( 'EnumValue' ) );
            case 'ezproductcategory':
                return $withValue ? array( function ( eZContentObjectAttribute $f ) {
                    $category = $f->hasContent() ? $f->content() : null;
                    return is_object( $category ) ? (string)$category->attribute( 'name' ) : null;
                }, null ) : $nString;
        }
        return $withValue ? array( $text, null ) : $nString;
    }
}

?>
