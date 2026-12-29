<?php
/**
 * File containing the eZXMLTextType class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZXMLTextType ezxmltexttype
  \ingroup eZDatatype
  \brief The class eZXMLTextType haneles XML formatted datatypes

The formatted datatypes store the data in XML. A typical example of this is shown below:
\code
<?xml version="1.0" encoding="utf-8" ?>
<section xmlns:image="http://ez.no/namespaces/ezpublish3/image/"
         xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/">
<header>This is a level one header</header>
<paragraph>
This is a <emphasize>block</emphasize> of text.
</paragraph>
  <section>
  <header class="foo">This is a level two header has classification "foo"</header>
  <paragraph>
  This is the second paragraph with <bold class="foo">bold text which has classification "foo"</bold>
  </paragraph>
  <header>This is a level two header</header>
  <paragraph>
    <line>Paragraph can have table</line>
    <table class="foo" border='1' width='100%'>
      <tr>
        <th class="foo"><paragraph>table header of class "foo"</paragraph></th>
        <td xhtml:width="66" xhtml:colspan="2" xhtml:rowspan="2">
          <paragraph>table cell text</paragraph>
        </td>
      </tr>
    </table>
  </paragraph>
  <paragraph>
    <line>This is the first line with <anchor name="first">anchor</anchor></line>
    <line>This is the second line with <link target="_self" id="1">link</link></line>
    <line>This is the third line.</line>
  </paragraph>
  <paragraph>
    <ul class="foo">
       <li>List item 1</li>
       <li>List item 2</li>
    </ul>
  </paragraph>
  <paragraph>
    <ol>
       <li>Ordered list item 1</li>
       <li>ordered list item 2</li>
    </ol>
  </paragraph>
  <paragraph>
    <line>Paragraph can have both inline custom tag <custom name="myInlineTag">text</custom> and block custom tag</line>
    <custom name="myBlockTag">
      <paragraph>
        block text
      </paragraph>
    </custom>
  </paragraph>
  <paragraph>
    Paragraph can have image object with link <object id="55" size="large" align="center" image:ezurl_id="4" />
  </paragraph>
  <paragraph>
    You can use literal tag to write html code if you have done some changes in override system.
    <literal class="html">&lt;font color=&quot;red&quot;&gt;red text&lt;/font&gt;</literal>
  </paragraph>
  <header>This is a level two header</header>
  </section>
</section>

\endcode

*/

class eZXMLTextType extends eZDataType
{
    const DATA_TYPE_STRING = "ezxmltext";
    const COLS_FIELD = 'data_int1';
    const COLS_VARIABLE = '_ezxmltext_cols_';

    // Tag support preset
    const TAG_PRESET_FIELD = 'data_text2';
    const TAG_PRESET_VARIABLE = '_ezxmltext_tagpreset_';

    // The timestamp of the format for eZ Publish 3.0.
    const VERSION_30_TIMESTAMP = 1045487555;
    // Contains the timestamp of the current xml format, if the stored
    // timestamp is less than this it needs to be upgraded until it is correct.
    const VERSION_TIMESTAMP = 1045487555; // AS 21-09-2007: should be the same as VERSION_30_TIMESTAMP

    public function __construct()
    {
        parent::__construct( self::DATA_TYPE_STRING, ezpI18n::tr( 'kernel/classes/datatypes', "XML block", 'Datatype name' ),
                           array( 'serialize_supported' => true ) );
    }

    /*!
     Set class attribute value for template version
    */
    function initializeClassAttribute( $classAttribute )
    {
        if ( $classAttribute->attribute( self::COLS_FIELD ) == null )
            $classAttribute->setAttribute( self::COLS_FIELD, 10 );
        $classAttribute->store();
    }

    /*!
     Sets the default value.
    */
    function initializeObjectAttribute( $contentObjectAttribute, $currentVersion, $originalContentObjectAttribute )
    {
        if ( $currentVersion != false )
        {
            $xmlText = eZXMLTextType::rawXMLText( $originalContentObjectAttribute );
            $contentObjectAttribute->setAttribute( "data_text", $xmlText );
        }
        else
        {
            $parser = new eZXMLInputParser();
            $doc = $parser->createRootNode();
            $xmlText = eZXMLTextType::domString( $doc );
            $contentObjectAttribute->setAttribute( "data_text", $xmlText );
        }
    }

    /**
     * Method triggered on publish for xml text datatype
     *
     * This method makes sure that links from all translations of an xml text
     * are registered in the ezurl_object_link table, and thus retained, if
     * previous versions of an object are removed.
     *
     * It also checks for embedded objects in other languages xml, and makes
     * sure the matching object relations are stored for the publish version.
     *
     * @param eZContentObjectAttribute $contentObjectAttribute
     * @param eZContentObject $object
     * @param array $publishedNodes
     * @return boolean
     */
    function onPublish( $contentObjectAttribute, $object, $publishedNodes )
    {
        $currentVersion = $object->currentVersion();

        // We find all translations present in the current version. We calculate
        // this from the language mask already present in the fetched version,
        // so no further round-trip to the DB is required (one for the languages
        // without a bit, where there are any).
        $languageList = $currentVersion->languageSet()->codes();

        // We want to have the class attribute identifier of the attribute
        // containing the current ezxmltext, as we then can use the more efficient
        // eZContentObject->fetchAttributesByIdentifier() to get the data
        $identifier = $contentObjectAttribute->attribute( 'contentclass_attribute_identifier' );

        $attributeArray = $object->fetchAttributesByIdentifier( array( $identifier ),
                                                                $currentVersion->attribute( 'version' ),
                                                                $languageList );

        foreach ( $attributeArray as $attribute )
        {
            $xmlText = eZXMLTextType::rawXMLText( $attribute );

            $dom = new DOMDocument( '1.0', 'utf-8' );
            $useInternalErrors = libxml_use_internal_errors( true );
            $shouldContinue = ( empty( $xmlText ) || !$dom->loadXML( $xmlText ) );
            libxml_clear_errors();
            libxml_use_internal_errors( $useInternalErrors );
            if ( $shouldContinue )
                continue;

            // urls: the links this version names are kept in ezurl_object_link
            self::syncUrlObjectLinks( $attribute, self::urlIDsOfDOM( $dom ) );

            // linked objects
            $linkedObjectIdArray = $this->getRelatedObjectList( $dom->getElementsByTagName( 'link' ) );

            // embedded objects
            $embeddedObjectIdArray = array_merge(
                $this->getRelatedObjectList( $dom->getElementsByTagName( 'embed' ) ),
                $this->getRelatedObjectList( $dom->getElementsByTagName( 'embed-inline' ) )
            );

            if ( !empty( $embeddedObjectIdArray ) )
            {
                $object->appendInputRelationList( $embeddedObjectIdArray, eZContentObject::RELATION_EMBED );
            }

            if ( !empty( $linkedObjectIdArray ) )
            {
                $object->appendInputRelationList( $linkedObjectIdArray, eZContentObject::RELATION_LINK );
            }
            if ( !empty( $linkedObjectIdArray ) || !empty( $embeddedObjectIdArray ) )
            {
                $object->commitInputRelations( $currentVersion->attribute( 'version' ) );
            }

        }
    }

    /**
     * Extracts ids of embedded/linked objects in an eZXML DOMNodeList
     * @param DOMNodeList $domNodeList
     * @return array
     */
    private function getRelatedObjectList( DOMNodeList $domNodeList )
    {
        $embeddedObjectIdArray = array();
        foreach( $domNodeList as $embed )
        {
            if ( $embed->hasAttribute( 'object_id' ) )
            {
                $embeddedObjectIdArray[] = $embed->getAttribute( 'object_id' );
            }
            elseif ( $embed->hasAttribute( 'node_id' ) )
            {
                if ( $object = eZContentObject::fetchByNodeID( $embed->getAttribute( 'node_id' ) ) )
                {
                    $embeddedObjectIdArray[] = $object->attribute( 'id' );
                }
            }
        }
        return $embeddedObjectIdArray;
    }

    /*!
     Validates the input and returns true if the input was
     valid for this datatype.
    */
    function validateObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        /// Get object for input validation
        // To do: only validate, not save data
        $xmlText = $this->objectAttributeContent( $contentObjectAttribute );
        $input = $xmlText->attribute( 'input' );
        $isValid = $input->validateInput( $http, $base, $contentObjectAttribute );

        return $isValid;
    }

    function fetchClassAttributeHTTPInput( $http, $base, $classAttribute )
    {
        $column = $base . self::COLS_VARIABLE . $classAttribute->attribute( 'id' );
        $tagPreset = $base . self::TAG_PRESET_VARIABLE . $classAttribute->attribute( 'id' );
        if ( $http->hasPostVariable( $column ) )
        {
            // The row count is a number and the preset a name; a crafted
            // form posting arrays must not reach the class attribute columns
            $columnValue = $http->postVariable( $column );
            $classAttribute->setAttribute( self::COLS_FIELD, is_scalar( $columnValue ) ? (int)$columnValue : 10 );
            if ( $http->hasPostVariable( $tagPreset ) )
            {
                $tagPresetValue = $http->postVariable( $tagPreset );
                $classAttribute->setAttribute( self::TAG_PRESET_FIELD, is_scalar( $tagPresetValue ) ? (string)$tagPresetValue : '' );
            }
            return true;
        }
        return false;
    }

    /*!
     Fetches the http post var string input and stores it in the data instance.
    */
    function fetchObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        // To do: Data should be saved here.
        /*$xmlText = $this->objectAttributeContent( $contentObjectAttribute );
        $input = $xmlText->attribute( 'input' );
        $isValid = $input->validateInput( $http, $base, $contentObjectAttribute );*/
        return true;
    }

    /*!
     Initializes the object attribute with some data after object attribute is already stored.
     It means that for initial version you allready have an attribute_id and you can store data somewhere using this id.
     \note Default implementation does nothing.
    */
    function postInitializeObjectAttribute( $objectAttribute, $currentVersion, $originalContentObjectAttribute )
    {
        // A new version, translation or copy names the addresses of the text it copied.
        if ( $currentVersion != false )
        {
            self::syncUrlObjectLinks( $objectAttribute );
        }
    }

    /*!
     Store the content.
    */
    function storeObjectAttribute( $attribute )
    {
        $attribute->setAttribute( 'data_int', self::VERSION_TIMESTAMP );
    }

    /*!
     Makes the stored link rows of this version match the text that was just stored,
     whoever wrote the text.
    */
    function postStore( $objectAttribute )
    {
        self::syncUrlObjectLinks( $objectAttribute );
    }

    function viewTemplate( $contentobjectAttribute )
    {
        $template = $this->DataTypeString;
        $suffix = $this->viewTemplateSuffix( $contentobjectAttribute );
        if ( $suffix )
        {
            $template .= '_' . $suffix;
        }
        return $template;
    }

    function editTemplate( $contentobjectAttribute )
    {
        $template = $this->DataTypeString;
        $suffix = $this->editTemplateSuffix( $contentobjectAttribute );
        if ( $suffix )
            $template .= '_' . $suffix;
        return $template;
    }

    function informationTemplate( $contentobjectAttribute )
    {
        $template = $this->DataTypeString;
        $suffix = $this->informationTemplateSuffix( $contentobjectAttribute );
        if ( $suffix )
            $template .= '_' . $suffix;
        return $template;
    }

    function viewTemplateSuffix( &$contentobjectAttribute )
    {
        $content = $this->objectAttributeContent( $contentobjectAttribute );
        $outputHandler = $content->attribute( 'output' );
        return $outputHandler->viewTemplateSuffix( $contentobjectAttribute );
    }

    function editTemplateSuffix( &$contentobjectAttribute )
    {
        $content = $this->objectAttributeContent( $contentobjectAttribute );
        $inputHandler = $content->attribute( 'input' );
        return $inputHandler->editTemplateSuffix( $contentobjectAttribute );
    }

    function informationTemplateSuffix( &$contentobjectAttribute )
    {
        $content = $this->objectAttributeContent( $contentobjectAttribute );
        $inputHandler = $content->attribute( 'input' );
        return $inputHandler->informationTemplateSuffix( $contentobjectAttribute );
    }

    /**
     * Makes the rows of ezurl_object_link of one stored version match the external
     * addresses its text names, and removes addresses that nothing names any more.
     * Rows of other attributes and versions are not touched.
     *
     * @param eZContentObjectAttribute $objectAttribute
     * @param array|null $urlIDList url_id values of the text; read from the text when null.
     *        A text that does not parse leaves the rows as they are.
     * @return void
     */
    public static function syncUrlObjectLinks( $objectAttribute, $urlIDList = null )
    {
        $attributeID = (int)$objectAttribute->attribute( 'id' );
        $version = (int)$objectAttribute->attribute( 'version' );
        if ( $attributeID <= 0 )
        {
            return;
        }

        if ( $urlIDList === null )
        {
            $urlIDList = self::urlIDList( self::rawXMLText( $objectAttribute ) );
            if ( $urlIDList === null )
            {
                return;
            }
        }

        $wanted = array();
        foreach ( $urlIDList as $urlID )
        {
            if ( (int)$urlID > 0 )
            {
                $wanted[(int)$urlID] = (int)$urlID;
            }
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {
            $named = array();
            foreach ( (array)eZURLObjectLink::fetchLinkList( $attributeID, $version, false ) as $urlID )
            {
                $named[(int)$urlID] = (int)$urlID;
            }

            // An id without an address in ezurl gets no row.
            $missing = array_diff( $wanted, $named );
            foreach ( array_chunk( $missing, 500 ) as $chunk )
            {
                $rows = eZPersistentObject::fetchObjectList( eZURL::definition(),
                                                             array( 'id' ),
                                                             array( 'id' => array( $chunk ) ),
                                                             null, null, false );
                foreach ( (array)$rows as $row )
                {
                    eZURLObjectLink::create( (int)$row['id'], $attributeID, $version )->store();
                }
            }

            $stale = array_diff( $named, $wanted );
            foreach ( $stale as $urlID )
            {
                eZPersistentObject::removeObject( eZURLObjectLink::definition(),
                                                  array( 'contentobject_attribute_id' => $attributeID,
                                                         'contentobject_attribute_version' => $version,
                                                         'url_id' => $urlID ) );
            }
            if ( count( $stale ) > 0 )
            {
                eZURL::removeUnlinked( $stale );
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /**
     * The url_id values of the link elements of stored XML.
     *
     * @param string $xmlText
     * @return int[]|null unique positive ids, or null when the text does not parse
     */
    public static function urlIDList( $xmlText )
    {
        if ( $xmlText === null || strpos( $xmlText, 'url_id' ) === false )
        {
            return array();
        }

        $dom = new DOMDocument( '1.0', 'utf-8' );
        $useInternalErrors = libxml_use_internal_errors( true );
        $parsed = $dom->loadXML( $xmlText );
        libxml_clear_errors();
        libxml_use_internal_errors( $useInternalErrors );
        if ( !$parsed )
        {
            return null;
        }
        return self::urlIDsOfDOM( $dom );
    }

    /**
     * @param DOMDocument $dom
     * @return int[] unique positive url_id values of the link elements
     */
    private static function urlIDsOfDOM( $dom )
    {
        $ids = array();
        foreach ( $dom->getElementsByTagName( 'link' ) as $link )
        {
            // External 'http://'-style links only, not the internal object or node links.
            if ( $link->hasAttribute( 'url_id' ) && (int)$link->getAttribute( 'url_id' ) > 0 )
            {
                $ids[(int)$link->getAttribute( 'url_id' )] = (int)$link->getAttribute( 'url_id' );
            }
        }
        return array_values( $ids );
    }

    /*!
     \return the RAW XML text from the attribute \a $contentobjectAttribute.
             If the XML format is older than the current one it will
             be upgraded to the current before being returned.
    */
    static function rawXMLText( $contentObjectAttribute )
    {
        $text = $contentObjectAttribute->attribute( 'data_text' );
        $timestamp = $contentObjectAttribute->attribute( 'data_int' );
        // An attribute that was never stored has no text (NULL) and no
        // timestamp; there is nothing to convert, and the text codec does not
        // take null.
        if ( $timestamp < self::VERSION_30_TIMESTAMP && $text !== null )
        {
            $charset = 'UTF-8';
            $codec = eZTextCodec::instance( false, $charset );
            $text = $codec->convertString( $text );
            $timestamp = self::VERSION_30_TIMESTAMP;
        }
        return $text;
    }

    /*!
     \static
     \return the XML structure in \a $domDocument as text.
             It will take of care of the necessary charset conversions
             for content storage.
    */
    static function domString( $domDocument )
    {
        return $domDocument->saveXML();
    }

    /*!
     Returns the content.
    */
    function objectAttributeContent( $contentObjectAttribute )
    {
        $xmlText = new eZXMLText( eZXMLTextType::rawXMLText( $contentObjectAttribute ), $contentObjectAttribute );
        return $xmlText;
    }

    /*!
     Returns the meta data used for storing search indeces.
    */
    function metaData( $contentObjectAttribute )
    {
        $metaData = "";

        $dom = new DOMDocument( '1.0', 'utf-8' );
        $text = eZXMLTextType::rawXMLText( $contentObjectAttribute );
        if ( !is_string( $text ) || trim( $text ) == '' )
        {
            return $metaData;
        }
        $useInternalErrors = libxml_use_internal_errors( true );
        $success = $dom->loadXML( $text );
        libxml_clear_errors();
        libxml_use_internal_errors( $useInternalErrors );

        if ( $success )
        {
            $metaData = trim( eZXMLTextType::concatTextContent( $dom->documentElement ) );
            // the attribute values library custom tags name in SearchText[] (nothing for any other tag)
            if ( strpos( $text, '<custom' ) !== false )
            {
                $tagText = expCustomTagRegistry::instance()->searchText( $dom );
                if ( $tagText !== '' )
                    $metaData = trim( $metaData . ' ' . $tagText );
            }
        }
        return $metaData;
    }

    /**
     * Recursively drills down in the xml tree in $node and
     * concatenates text content from the DOMNodes with a space
     * in-between to make sure search words from two different lines
     * are merged.
     *
     * @param DOMNode $node
     * @return string
     */
    static function concatTextContent( $node )
    {
        $retString = '';
        if ( !( $node instanceof DOMNode ) )
        {
            return $retString;
        }
        if ( $node->hasChildNodes() )
        {
            $childArray = $node->childNodes;
            foreach ( $childArray as $child )
            {
                $retString .= eZXMLTextType::concatTextContent( $child );
            }
        }
        elseif ( $node->nodeType === XML_TEXT_NODE )
        {
            return $node->textContent . ' ';
        }
        return $retString;
    }

    /*!
     \return string representation of an contentobjectattribute data for simplified export

    */
    function toString( $contentObjectAttribute )
    {
        return $contentObjectAttribute->attribute( 'data_text' );
    }

    function fromString( $contentObjectAttribute, $string )
    {
        // The value is the stored XML as toString() gives it, stored as is;
        // anything that is not a string is refused and the value kept
        if ( !is_string( $string ) )
        {
            return false;
        }
        return $contentObjectAttribute->setAttribute( 'data_text', $string );
    }


    /*!
     Returns the text.
    */
    function title( $contentObjectAttribute, $value = null )
    {
        $text = eZXMLTextType::rawXMLText( $contentObjectAttribute );
        // An empty value has no title; loadXML( '' ) throws a ValueError
        if ( !is_string( $text ) || trim( $text ) === '' )
        {
            return '';
        }

        $dom = new DOMDocument( '1.0', 'utf-8' );
        $useInternalErrors = libxml_use_internal_errors( true );
        $success = $dom->loadXML( $text );
        libxml_clear_errors();
        libxml_use_internal_errors( $useInternalErrors );

        // Get first text element of xml
        if ( !$success )
        {
            return $text;
        }

        $root = $dom->documentElement;
        $section = $root ? $root->firstChild : null;
        $textDom = false;
        if ( $section )
        {
            $textDom = $section->firstChild;
        }

        // A document without text (the empty <section/> of a new object) has
        // no title; the stored XML used to be returned as the title instead
        $title = '';
        if ( $textDom && $textDom->hasChildNodes() )
        {
            $title = $textDom->firstChild->textContent;
        }
        elseif ( $textDom )
        {
            $title = $textDom->textContent;
        }

        return $title;
    }

    function hasObjectAttributeContent( $contentObjectAttribute )
    {
        $content = $this->objectAttributeContent( $contentObjectAttribute );
        if ( is_object( $content ) and
             !$content->attribute( 'is_empty' ) )
            return true;
        return false;
    }

    function isIndexable()
    {
        return true;
    }

    function isInformationCollector()
    {
        return false;
    }

    /*!
     Makes sure content/datatype/.../ezxmltags/... are included.
    */
    function templateList()
    {
        return array( array( 'regexp',
                             '#^content/datatype/[a-zA-Z]+/ezxmltags/#' ) );
    }

    function serializeContentClassAttribute( $classAttribute, $attributeNode, $attributeParametersNode )
    {
        $textColumns = $classAttribute->attribute( self::COLS_FIELD );
        $dom = $attributeParametersNode->ownerDocument;
        $textColumnCountNode = $dom->createElement( 'text-column-count' );
        $textColumnCountNode->appendChild( $dom->createTextNode( $textColumns ) );
        $attributeParametersNode->appendChild( $textColumnCountNode );
    }

    function unserializeContentClassAttribute( $classAttribute, $attributeNode, $attributeParametersNode )
    {
        // A package without the element keeps the default row count
        $textColumnsNode = $attributeParametersNode->getElementsByTagName( 'text-column-count' )->item( 0 );
        if ( $textColumnsNode )
        {
            $classAttribute->setAttribute( self::COLS_FIELD, $textColumnsNode->textContent );
        }
    }

    function customObjectAttributeHTTPAction( $http, $action, $contentObjectAttribute, $parameters )
    {
        $content = $this->objectAttributeContent( $contentObjectAttribute );
        $inputHandler = $content->attribute( 'input' );
        $inputHandler->customObjectAttributeHTTPAction( $http, $action, $contentObjectAttribute );
    }

    /*!
     \return a DOM representation of the content object attribute
    */
    function serializeContentObjectAttribute( $package, $objectAttribute )
    {

        $DOMNode = $this->createContentObjectAttributeDOMNode( $objectAttribute );
        $xmlString = $objectAttribute->attribute( 'data_text' );

        if ( $xmlString != '' )
        {
            // A stored value that does not parse is exported without content
            // rather than stopping the whole package export
            $doc = new DOMDocument( '1.0', 'utf-8' );
            $useInternalErrors = libxml_use_internal_errors( true );
            $success = $doc->loadXML( $xmlString );
            libxml_clear_errors();
            libxml_use_internal_errors( $useInternalErrors );
            if ( !$success || !$doc->documentElement )
            {
                eZDebug::writeWarning( 'Stored XML of attribute #' . $objectAttribute->attribute( 'id' ) . ' does not parse, exported empty', __METHOD__ );
                return $DOMNode;
            }

            /* For all links found in the XML, do the following:
             * - add "href" attribute fetching it from ezurl table.
             * - remove "id" attribute.
             */

            $links = $doc->getElementsByTagName( 'link' );
            $embeds = $doc->getElementsByTagName( 'embed' );
            $objects = $doc->getElementsByTagName( 'object' );
            $embedsInline = $doc->getElementsByTagName( 'embed-inline' );

            eZXMLTextType::transformLinksToRemoteLinks( $links );
            eZXMLTextType::transformLinksToRemoteLinks( $embeds );
            eZXMLTextType::transformLinksToRemoteLinks( $objects );
            eZXMLTextType::transformLinksToRemoteLinks( $embedsInline );

            $importedRootNode = $DOMNode->ownerDocument->importNode( $doc->documentElement, true );
            $DOMNode->appendChild( $importedRootNode );
        }

        return $DOMNode;
    }

    static function transformLinksToRemoteLinks( DOMNodeList $nodeList )
    {
        foreach ( $nodeList as $node )
        {
            $linkID = $node->getAttribute( 'url_id' );
            $isObject = ( $node->localName == 'object' );
            $objectID = $isObject ? $node->getAttribute( 'id' ) : $node->getAttribute( 'object_id' );
            $nodeID = $node->getAttribute( 'node_id' );

            if ( $linkID )
            {
                $urlObj = eZURL::fetch( $linkID );
                if ( !$urlObj ) // an error occured
                {
                    continue;
                }
                $url = $urlObj->attribute( 'url' );
                $node->setAttribute( 'href', $url );
                $node->removeAttribute( 'url_id' );
            }
            elseif ( $objectID )
            {
                $object = eZContentObject::fetch( $objectID, false );
                if ( is_array( $object ) )
                {
                    $node->setAttribute( 'object_remote_id', $object['remote_id'] );
                }

                if ( $isObject )
                {
                    $node->removeAttribute( 'id' );
                }
                else
                {
                    $node->removeAttribute( 'object_id' );
                }
            }
            elseif ( $nodeID )
            {
                $nodeData = eZContentObjectTreeNode::fetch( $nodeID, false, false );
                if ( is_array( $nodeData ) )
                {
                    $node->setAttribute( 'node_remote_id', $nodeData['remote_id'] );
                }
                $node->removeAttribute( 'node_id' );
            }
        }
    }

    /*!
     \param contentobject attribute object
     \param domnode object
    */
    function unserializeContentObjectAttribute( $package, $objectAttribute, $attributeNode )
    {
        /* For all links found in the XML, do the following:
         * Search for url specified in 'href' link attribute (in ezurl table).
         * If the url not found then create a new one.
         * Then associate the found (or created) URL with the object attribute by creating new url-object link.
         * After that, remove "href" attribute, add new "id" attribute.
         * This new 'id' will always refer to the existing url object.
         */
        $linkNodes = $attributeNode->getElementsByTagName( 'link' );

        foreach ( $linkNodes as $linkNode )
        {
            $href = $linkNode->getAttribute( 'href' );
            if ( !$href )
                continue;
            $urlObj = eZURL::urlByURL( $href );

            if ( !$urlObj )
            {
                $urlObj = eZURL::create( $href );
                $urlObj->store();
            }

            $linkNode->removeAttribute( 'href' );
            $linkNode->setAttribute( 'url_id', $urlObj->attribute( 'id' ) );
            $urlObjectLink = eZURLObjectLink::create( $urlObj->attribute( 'id' ),
                                                      $objectAttribute->attribute( 'id' ),
                                                      $objectAttribute->attribute( 'version' ) );
            $urlObjectLink->store();
        }

        foreach ( $attributeNode->childNodes as $childNode )
        {
            if ( $childNode->nodeType == XML_ELEMENT_NODE )
            {
                $xmlString = $childNode->ownerDocument->saveXML( $childNode );
                $objectAttribute->setAttribute( 'data_text', $xmlString );
                break;
            }
        }
    }

    function postUnserializeContentObjectAttribute( $package, $objectAttribute )
    {
        $xmlString = $objectAttribute->attribute( 'data_text' );
        if ( !is_string( $xmlString ) || trim( $xmlString ) === '' )
        {
            return false;
        }
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $useInternalErrors = libxml_use_internal_errors( true );
        $success = $doc->loadXML( $xmlString );
        libxml_clear_errors();
        libxml_use_internal_errors( $useInternalErrors );

        if ( !$success )
        {
            return false;
        }

        $links = $doc->getElementsByTagName( 'link' );
        $objects = $doc->getElementsByTagName( 'object' );
        $embeds = $doc->getElementsByTagName( 'embed' );
        $embedsInline = $doc->getElementsByTagName( 'embed-inline' );

        $modified = array();
        $modified[] = eZXMLTextType::transformRemoteLinksToLinks( $links, $objectAttribute );
        $modified[] = eZXMLTextType::transformRemoteLinksToLinks( $objects, $objectAttribute );
        $modified[] = eZXMLTextType::transformRemoteLinksToLinks( $embeds, $objectAttribute );
        $modified[] = eZXMLTextType::transformRemoteLinksToLinks( $embedsInline, $objectAttribute );

        if ( in_array( true, $modified ) )
        {
            $objectAttribute->setAttribute( 'data_text', eZXMLTextType::domString( $doc ) );
            return true;
        }
        else
        {
            return false;
        }
    }

    static function transformRemoteLinksToLinks( DOMNodeList $nodeList, $objectAttribute )
    {
        $modified = false;

        $contentObject = $objectAttribute->attribute( 'object' );
        foreach ( $nodeList as $node )
        {
            $objectRemoteID = $node->getAttribute( 'object_remote_id' );
            $nodeRemoteID = $node->getAttribute( 'node_remote_id' );
            if ( $objectRemoteID )
            {
                $objectArray = eZContentObject::fetchByRemoteID( $objectRemoteID, false );
                if ( !is_array( $objectArray ) )
                {
                    eZDebug::writeWarning( "Can't fetch object with remoteID = $objectRemoteID", __METHOD__ );
                    continue;
                }

                $objectID = $objectArray['id'];
                if ( $node->localName == 'object' )
                    $node->setAttribute( 'id', $objectID );
                else
                    $node->setAttribute( 'object_id', $objectID );
                $node->removeAttribute( 'object_remote_id' );
                $modified = true;

                // add as related object
                if ( $contentObject )
                {
                    $relationType = $node->localName == 'link' ? eZContentObject::RELATION_LINK : eZContentObject::RELATION_EMBED;
                    $contentObject->addContentObjectRelation( $objectID, $objectAttribute->attribute( 'version' ), 0, $relationType );
                }
            }
            elseif ( $nodeRemoteID )
            {
                $nodeArray = eZContentObjectTreeNode::fetchByRemoteID( $nodeRemoteID, false );
                if ( !is_array( $nodeArray ) )
                {
                    eZDebug::writeWarning( "Can't fetch node with remoteID = $nodeRemoteID", __METHOD__ );
                    continue;
                }

                $node->setAttribute( 'node_id', $nodeArray['node_id'] );
                $node->removeAttribute( 'node_remote_id' );
                $modified = true;

                // add as related object
                if ( $contentObject )
                {
                    $relationType = $node->nodeName == 'link' ? eZContentObject::RELATION_LINK : eZContentObject::RELATION_EMBED;
                    $contentObject->addContentObjectRelation( $nodeArray['id'], $objectAttribute->attribute( 'version' ), 0, $relationType );
                }
            }
        }

        return $modified;
    }

    /*!
     Delete stored object attribute, this will clean up the ezurls and ezobjectlinks
    */
    function deleteStoredObjectAttribute( $contentObjectAttribute, $version = null )
    {
        $contentObjectAttributeID = $contentObjectAttribute->attribute( "id" );

        if ( isset( self::$deletedStoredObjectAttribute[ $contentObjectAttributeID ] ) )
            return;

        $linkVersion = $version ? $version : false;
        $db = eZDB::instance();
        $db->begin();
        try
        {
            // Only the addresses this attribute (version) named are candidates for removal.
            $urlIDs = eZURLObjectLink::fetchLinkList( $contentObjectAttributeID, $linkVersion, false );
            eZURLObjectLink::removeURLlinkList( $contentObjectAttributeID, $linkVersion );
            eZURL::removeUnlinked( $urlIDs );
        }
        catch ( Throwable $e )
        {
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        /* If all the versions/urls of the attribute were removed, do not try to remove them again */
        if ( $version == null )
        {
            self::$deletedStoredObjectAttribute[ $contentObjectAttributeID ] = true;
        }
    }

    /**
     * An XML text of nothing but empty paragraphs and lines, as an empty form field is stored.
     *
     * @see eZDataType::isEmptyStoredString()
     */
    function isEmptyStoredString( $contentObjectAttribute, $field, $plain )
    {
        if ( trim( $plain ) === '' )
            return true;
        $useErrors = libxml_use_internal_errors( true );
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $success = $doc->loadXML( $plain );
        libxml_clear_errors();
        libxml_use_internal_errors( $useErrors );
        if ( !$success || !$doc->documentElement )
            return false;
        foreach ( $doc->documentElement->getElementsByTagName( '*' ) as $element )
        {
            if ( !in_array( $element->nodeName, array( 'section', 'paragraph', 'line' ), true ) )
                return false;
        }
        return trim( str_replace( "\xC2\xA0", ' ', $doc->documentElement->textContent ) ) === '';
    }

    function diff( $old, $new, $options = false )
    {
        $diff = new eZDiff();
        $diff->setDiffEngineType( $diff->engineType( 'xml' ) );
        $diff->initDiffEngine();
        $diffObject = $diff->diff( $old, $new );
        return $diffObject;
    }

    function supportsBatchInitializeObjectAttribute()
    {
        return true;
    }

    function batchInitializeObjectAttributeData( $classAttribute )
    {
        $parser = new eZXMLInputParser();
        $doc = $parser->createRootNode();
        $xmlText = eZXMLTextType::domString( $doc );
        $db = eZDB::instance();
        $xmlText = "'" . $db->escapeString( $xmlText ) . "'";
        return array( 'data_text' => $xmlText );
    }

    /**
     * List of fully deleted object attributes by id, used to know when we don't need to perform additional url cleanup.
     * Static, per request: the datatype object is a kept global in a persistent worker, so an
     * instance property grew for the worker's life and crossed siteaccess databases.
     * @var array
     */
    protected static $deletedStoredObjectAttribute = array();
}

eZDataType::register( eZXMLTextType::DATA_TYPE_STRING, "eZXMLTextType" );

?>
