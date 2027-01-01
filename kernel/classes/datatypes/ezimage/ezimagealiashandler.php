<?php
/**
 * File containing the eZImageAliasHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZImageAliasHandler ezimagealiashandler.php
  \ingroup eZDatatype
  \brief Internal manager for the eZImage datatype

  Takes care of image conversion and serialization from and to
  the internal XML format.

  \note This handler was introduced in eZ Publish 3.3 and will detect older
        eZImage structures and convert them on the fly.

  \note The XML storage was improved in 3.8, from then it always stores the
        attribute ID, version and language in the <original> tag.
        This was required to get the new multi-language features to work.
*/

class eZImageAliasHandler
{
    /**
     * Creates the handler and creates a reference to the contentobject attribute that created it.
     *
     * @param eZContentObjectAttribute $contentObjectAttribute
     */
    public function __construct( $contentObjectAttribute )
    {
        $this->ContentObjectAttributeData = array();
        if ( is_object( $contentObjectAttribute ) )
        {
            $this->ContentObjectAttributeData['id'] = $contentObjectAttribute->attribute( 'id' );
            $this->ContentObjectAttributeData['contentobject_id'] = $contentObjectAttribute->attribute( 'contentobject_id' );
            $this->ContentObjectAttributeData['version'] = $contentObjectAttribute->attribute( 'version' );
            $this->ContentObjectAttributeData['language_code'] = $contentObjectAttribute->attribute( 'language_code' );
            $this->ContentObjectAttributeData['can_translate'] = $contentObjectAttribute->attribute( 'can_translate' );
            $this->ContentObjectAttributeData['data_text'] = $contentObjectAttribute->attribute( 'data_text' );
            // an encrypted value the user may not see reads as '': there is an image, and nothing may replace it
            $this->ValueIsHidden = $this->ContentObjectAttributeData['data_text'] === '' &&
                                   $contentObjectAttribute instanceof eZContentObjectAttribute &&
                                   $contentObjectAttribute->storedEnvelope( 'data_text' ) !== null;
            $this->ContentObjectAttributeData['DataTypeCustom'] = $contentObjectAttribute->DataTypeCustom;
            if ( !is_array( $this->ContentObjectAttributeData['DataTypeCustom'] ) )
            {
                $this->ContentObjectAttributeData['DataTypeCustom'] = array();
            }
        }
        else
        {
            eZDebug::writeWarning( 'Invalid eZContentObjectAttribute', __METHOD__ );
        }
    }

    /*!
     Lists all available image aliases as attributes as well as:
     - alternative_text - The alternative text input by the user, can be empty
     - original_filename - The name of image which it had on the users disk before it was uploaded
     - is_valid - A boolean which says if there is an image here or not.
    */
    function attributes()
    {
        $imageManager = eZImageManager::factory();
        $aliasList = $imageManager->aliasList();
        return array_merge( array( 'alternative_text',
                                   'original_filename',
                                   'is_valid',
                                   'focal_point',
                                   'crop_rectangle',
                                   'existing_image_pick' ),
                            array_keys( $aliasList ) );
    }

    /*!
     \return true if the attribute named \a $attributeName exists.
     See eZImageAliasHandler::attributes() for which attributes are available.
    */
    function hasAttribute( $attributeName )
    {
        if ( in_array( $attributeName,
                       array( 'alternative_text',
                              'original_filename',
                              'is_valid',
                              'focal_point',
                              'crop_rectangle',
                              'existing_image_pick' ) ) )
            return true;

        $imageManager = eZImageManager::factory();
        if ( $imageManager->hasAlias( $attributeName ) )
            return true;
        return false;
    }

    /*!
     \return the value of the attribute named \a $attributeName.
     See eZImageAliasHandler::attributes() for which attributes are available.
    */
    function attribute( $attributeName )
    {
        if ( in_array( $attributeName,
                       array( 'alternative_text',
                              'original_filename',
                              'is_valid' ) ) )
        {
            return $this->attributeFromOriginal( $attributeName );
        }
        if ( $attributeName === 'focal_point' )
        {
            $focal = $this->focalPoint();
            return $focal === null ? null : $focal + array( 'position' => expImageFocalPoint::cssPosition( $focal ) );
        }
        if ( $attributeName === 'crop_rectangle' )
        {
            return $this->cropRectangle();
        }
        if ( $attributeName === 'existing_image_pick' )
        {
            return $this->existingImagePick();
        }
        $aliasName = $attributeName;
        return $this->imageAlias( $aliasName );
    }

    /*!
     \return The value of the attribute named \a $attributeName from the 'original' image alias.

     This is a quick way for extracting information from the 'original' image alias.
    */
    function &attributeFromOriginal( $attributeName )
    {
        $originalAlias = $this->attribute( 'original' );
        if ( $originalAlias )
            return $originalAlias[$attributeName];
        $retValue = null;
        return $retValue;
    }

    /*!
     Sets the attribute named \a $attributeName to have the value \a $attributeValue.

     The following attributes can be set:
     - alternative text
     - original_filename
    */
    function setAttribute( $attributeName, $attributeValue )
    {
        if ( in_array( $attributeName,
                       array( 'alternative_text',
                              'original_filename' ) ) )
        {
            // Plain text the XML can hold: an array was a TypeError in setAttribute()
            // of the DOM, and a control character made the stored XML unreadable
            $attributeValue = eZImageType::cleanAlternativeText( $attributeValue );
            $aliasList = $this->aliasList();
            foreach ( array_keys( $aliasList ) as $aliasName )
            {
                $this->setAliasAttribute( $aliasName, $attributeName, $attributeValue );
            }
            if ( $attributeName == 'alternative_text' )
            {
                $text = $this->displayText( $attributeValue );
                foreach ( array_keys( $aliasList ) as $aliasName )
                {
                    $this->setAliasAttribute( $aliasName, 'text', $text );
                }
            }
            $this->recreateDOMTree();
            $this->setStorageRequired();
            return true;
        }
        return false;
    }

    /*!
     \return \c true if this is considered to be owner of the image.

     It will be considered an owner if attribute data is not a copy
     of another attribute. For instance each time a new image is uploaded
     this will return \c true.
    */
    function isImageOwner()
    {
        $originalData = $this->originalAttributeData();
        return ( $originalData['attribute_id'] == false ||
                 ( $originalData['attribute_id'] == $this->ContentObjectAttributeData['id'] &&
                   $originalData['attribute_version'] == $this->ContentObjectAttributeData['version'] &&
                   $originalData['attribute_language'] == $this->ContentObjectAttributeData['language_code'] ) );
    }

    /*!
     \return The current serial number, the value will be 1 or higher.

     The serial number is used to create unique filenames for uploaded images,
     it will be increased each time an image is uploaded.


     \note This was required to get around the problem where browsers
           caches image information, if two images were uploaded in one version (e.g. a draft)
           the browser would not load the new image since it thought it had not changed.
    */
    function imageSerialNumber()
    {
        $serialNumber = $this->imageSerialNumberRaw();
        if ( $serialNumber < 1 )
        {
            $serialNumber = 1;
        }
        return $serialNumber;
    }

    /*!
     Increases the serial by one.
    */
    function increaseImageSerialNumber()
    {
        $this->setImageSerialNumber( $this->imageSerialNumberRaw() + 1 );
    }

    /*!
     Resets the serial number to zero.
    */
    function resetImageSerialNumber()
    {
        $this->setImageSerialNumber( 0 );
    }

    /*!
     \return A text string which can be used as display for the image.

     The text string will either contain the alternative text from the attribute
     or the parameter \a $alternativeText if it is set.
    */
    function displayText( $alternativeText = null )
    {
        if ( $alternativeText === null )
            $text = $this->attribute( 'alternative_text' );
        else
            $text = $alternativeText;

        return $text;
    }

    /*!
     \return The full directory path to the image, this includes the var and storage directory.
    */
    function directoryPath()
    {
        $aliasList = $this->aliasList();
        if ( isset( $aliasList['original'] ) )
        {
            return $aliasList['original']['dirpath'];
        }
        return false;
    }

    /*!
     \return A normalized name for the image.

     The image name will generated from the name of the current version.
     If this is empty it will use the object name or the alternative text.

     This ensures that the image has a name which corresponds to the object it belongs to.

     The normalization ensures that the name only contains filename and URL friendly characters.
    */
    function imageName( $contentObjectAttribute, $contentVersion, $language = false )
    {
        if ( $language === false )
        {
            if ( is_object( $contentObjectAttribute ) ) // for backward compatibility when eZImageAliasHandler used $this->contentObjectAttribute
            {
                $language = $contentObjectAttribute->attribute( 'language_code' );
            }
            else
            {
                $language = $contentObjectAttribute['language_code'];
            }
        }
        // No version (an attribute of a version not stored, a package import):
        // the name comes from the alternative text or the default
        $objectName = $contentVersion instanceof eZContentObjectVersion ? $contentVersion->versionName( $language ) : false;
        if ( !$objectName )
        {
            $objectName = $contentVersion instanceof eZContentObjectVersion ? $contentVersion->name( $language ) : false;
            if ( !$objectName )
            {
                $objectName = $this->attribute( 'alternative_text' );
                if ( !$objectName )
                {
                    $objectName = ezpI18n::tr( 'kernel/classes/datatypes', 'image', 'Default image name' );
                }
            }
        }
        $objectName = eZImageAliasHandler::normalizeImageName( $objectName );
        $objectName = $this->dotFreeImageName( $objectName );
        $objectName = $this->trimToFileSystemFileName( $objectName ) . $this->imageSerialNumber();

        return $objectName;
    }

    /**
     * Removes the dots from a normalized image name, so that the only dot in a stored file
     * name is the one before the extension. A web server that hands every file with ".php."
     * in its name to the PHP handler would otherwise run an image named after such an object.
     *
     * Each run of dots with adjacent hyphens becomes one hyphen, leading and trailing hyphens
     * are removed. A name with nothing left takes the default image name, and "image" when
     * even that is empty.
     *
     * @param string $normalizedName
     * @return string
     */
    private function dotFreeImageName( $normalizedName )
    {
        $clean = static function ( $name )
        {
            return trim( preg_replace( '/-*\.[.-]*/', '-', $name ), '-' );
        };

        $name = $clean( $normalizedName );
        if ( $name === '' )
        {
            $default = $this->normalizeImageName(
                ezpI18n::tr( 'kernel/classes/datatypes', 'image', 'Default image name' )
            );
            $name = $clean( $default );
        }
        return $name === '' ? 'image' : $name;
    }

    /*!
     \return A normalized name for the image based on a node.

     Similar to \a imageName() but fetches name information from the node \a $mainNode.

     The normalization ensures that the name only contains filename and URL friendly characters.
    */
    function imageNameByNode( $contentObjectAttribute, $mainNode, $language = false )
    {
        if ( $language === false )
        {
            if ( is_object( $contentObjectAttribute ) ) // for backward compatibility when eZImageAliasHandler used $this->contentObjectAttribute
            {
                $language = $contentObjectAttribute->attribute( 'language_code' );
            }
            else
            {
                $language = $contentObjectAttribute['language_code'];
            }
        }
        $objectName = $mainNode->getName( $language );
        if ( !$objectName )
        {
            $objectName = $this->attribute( 'alternative_text' );
            if ( !$objectName )
            {
                $objectName = ezpI18n::tr( 'kernel/classes/datatypes', 'image', 'Default image name' );
            }
        }
        $objectName = eZImageAliasHandler::normalizeImageName( $objectName );
        $objectName = $this->dotFreeImageName( $objectName );
        return $this->trimToFileSystemFileName( $objectName );
    }

    /*!
     \return The storage path for the image.

     The path is calculated by using information from the current object and version.
     If the object is in the node tree it will contain a path that matches the node path,
     if not it will be placed in the versioned storage repository.
    */
    function imagePath( $contentObjectAttribute, $contentVersion, $isImageOwner = null )
    {
        $useVersion = false;
        if ( $isImageOwner === null )
            $isImageOwner = $this->isImageOwner();
        // Without a version (or its object) the image goes to the versioned storage
        if ( $contentVersion instanceof eZContentObjectVersion and
             ( $contentVersion->attribute( 'status' ) == eZContentObjectVersion::STATUS_PUBLISHED or
               !$isImageOwner ) )
        {
            $contentObject = $contentVersion->attribute( 'contentobject' );
            $mainNode = $contentObject ? $contentObject->attribute( 'main_node' ) : false;
            if ( !$mainNode )
            {
                $ini = eZINI::instance( 'image.ini' );
                $contentImageSubtree = $ini->variable( 'FileSettings', 'VersionedImages' );
                $pathString = $contentImageSubtree;
                $useVersion = true;
            }
            else
            {
                $ini = eZINI::instance( 'image.ini' );
                $contentImageSubtree = $ini->variable( 'FileSettings', 'PublishedImages' );
                $pathString = $mainNode->pathWithNames();
                $pathString = function_exists( 'mb_strtolower' ) ? mb_strtolower( $pathString ) : strtolower( $pathString );
                $pathString = $contentImageSubtree . '/' . $pathString;
            }
        }
        else
        {
            $ini = eZINI::instance( 'image.ini' );
            $contentImageSubtree = $ini->variable( 'FileSettings', 'VersionedImages' );
            $pathString = $contentImageSubtree;
            $useVersion = true;
        }
        $attributeData = $this->originalAttributeData();
        $attributeID = $attributeData['attribute_id'];
        $attributeVersion = $attributeData['attribute_version'];
        $attributeLanguage = $attributeData['attribute_language'];
        if ( $useVersion )
            $identifierString = $attributeID . '/' . $attributeVersion . '-' . $attributeLanguage;
        else
            $identifierString = $attributeID . '-' . $attributeVersion . '-' . $attributeLanguage;
        $imagePath = eZSys::storageDirectory() . '/' . $pathString . '/' . $identifierString;
        return $imagePath;
    }

    /*!
     \return The storage path for the image based on a node.

     Similar to \a imagePath() but fetches name information from the node \a $mainNode.
    */
    function imagePathByNode( $contentObjectAttribute, $mainNode )
    {
        $pathString = $mainNode->pathWithNames();
        $pathString = function_exists( 'mb_strtolower' ) ? mb_strtolower( $pathString ) : strtolower( $pathString );

        $ini = eZINI::instance( 'image.ini' );
        $contentImageSubtree = $ini->variable( 'FileSettings', 'PublishedImages' );
        $attributeData = $this->originalAttributeData();
        $attributeID = $attributeData['attribute_id'];
        $attributeVersion = $attributeData['attribute_version'];
        $attributeLanguage = $attributeData['attribute_language'];
        $pathParts = array( eZSys::storageDirectory(), $contentImageSubtree );
        if ( $pathString != '' )
        {
            //Make sure that all folders are smaller than the FS limit
            foreach ( explode( '/', $pathString ) as $folder )
            {
                $pathParts[] = $this->trimToFileSystemFileName( $folder );
            }
        }
        $pathParts[] = $attributeID . '-' . $attributeVersion . '-' . $attributeLanguage;
        $imagePath = implode( '/', $pathParts );
        return $imagePath;
    }

    /**
     * Trims a filename to a given limit (in bytes).
     * It can be used to avoid file system limitations
     *
     * @param string $longName
     * @param int $limit in bytes
     *
     * @return string shortened name
     */
    private function trimToFileSystemFileName( $longName, $limit = 200 )
    {
        if ( strlen( $longName ) <= $limit )
        {
            return $longName;
        }

        return mb_strcut( $longName, 0, $limit, "utf-8" );
    }

    /*!
     \return The image alias structure for the alias named \a $aliasName.

     This will create the image alias if it does not exist yet, this can involve
     running image operations to for instance scale the image.
    */
    function imageAlias( $aliasName )
    {
        $imageManager = eZImageManager::factory();
        if ( !$imageManager->hasAlias( $aliasName ) )
        {
            return null;
        }

        $aliasList = $this->aliasList();
        // An SVG is never scaled: every alias is the original file, with its size. Not stored
        // as an alias in the XML (that would name one file twice, for removal and moves).
        if ( $aliasName !== 'original' && isset( $aliasList['original'] ) && self::isSVGAlias( $aliasList['original'] ) )
        {
            $alias = $aliasList['original'];
            $alias['name'] = $aliasName;
            $alias['is_new'] = false;
            $alias['alias_key'] = $imageManager->createImageAliasKey( $imageManager->alias( $aliasName ) );
            return $alias;
        }
        if ( array_key_exists( $aliasName, $aliasList ) )
        {
            // On-demand mode, an alias with formats to negotiate (Formats[]=webp): its signed content/image URL, which
            // answers each browser in the format it accepts
            if ( class_exists( 'expImageAliasSettings' ) && expImageAliasSettings::isOnDemand()
                 && expImageAliasSettings::negotiatedFormats( $aliasName ) )
            {
                $negotiatedAlias = $this->negotiatedImageAlias( $aliasName, $aliasList );
                if ( $negotiatedAlias !== null )
                    return $negotiatedAlias;
            }
            return $aliasList[$aliasName];
        }
        // Without an original (XML without an <ezimage> element), or with an
        // original that never stored a file (url=""), there is nothing to scale.
        else if ( isset( $aliasList['original'] ) && (string)( $aliasList['original']['url'] ?? '' ) !== '' )
        {
            // On-demand mode (image.ini [AliasSettings] AliasGeneration): the alias as it will be, without
            // converting; it is made when the browser asks for it (content/image, index_image.php)
            if ( class_exists( 'expImageAliasSettings' ) && expImageAliasSettings::isOnDemand() )
            {
                $computedAlias = $this->computedImageAlias( $aliasName, $aliasList );
                if ( $computedAlias !== null )
                    return $computedAlias;
            }
            $original = $aliasList['original'];
            $basename = $original['basename'];
            $parameters = array( 'basename' => $basename,
                                 'contentobject_id' => $this->ContentObjectAttributeData['contentobject_id'],
                                 'attribute_id' => $this->ContentObjectAttributeData['id'] );
            // Only an image with a focal point or crop rectangle passes them: every other image is
            // converted exactly as before
            $focalData = $this->focalData();
            if ( $focalData['focal'] !== null || $focalData['crop'] !== null )
            {
                $parameters['focal'] = $focalData + array( 'width' => (int)$original['width'], 'height' => (int)$original['height'] );
            }
            if ( $imageManager->createImageAlias( $aliasName, $aliasList, $parameters ) )
            {
                $text = $this->displayText( $original['alternative_text'] );
                $originalFilename = $original['original_filename'];
                foreach ( $aliasList as $aliasKey => $alias )
                {
                    $alias['original_filename'] = $originalFilename;
                    $alias['text'] = $text;
                    if ( $alias['url'] )
                    {
                        $aliasFile = eZClusterFileHandler::instance( $alias['url'] );
                        if( $aliasFile->exists() )
                            $alias['filesize'] = $aliasFile->size();
                    }
                    if ( $alias['is_new'] )
                    {
                        eZImageFile::appendFilepath( $this->ContentObjectAttributeData['id'], $alias['url'] );
                    }
                    $aliasList[$aliasKey] = $alias;
                }
                $this->setAliasList( $aliasList );
                $this->addImageAliases( $aliasList );
                $aliasList = $this->aliasList();
                return $aliasList[$aliasName];
            }
        }

        return null;
    }

    /**
     * The alias $aliasName as it will be made, computed without converting (on-demand mode, see expImageAliasUrl):
     * its URL in the configured form, file name, MIME type and size. Kept for the request; never written to the
     * XML. Null when it cannot be computed (the alias is then made at once, as in render mode).
     *
     * @param string $aliasName
     * @param array $aliasList the current alias list
     * @return array|null
     */
    protected function computedImageAlias( $aliasName, array $aliasList )
    {
        $custom =& $this->ContentObjectAttributeData['DataTypeCustom'];
        if ( isset( $custom['on_demand_alias'][$aliasName] ) )
            return $custom['on_demand_alias'][$aliasName];
        $attribute = array( 'id' => $this->ContentObjectAttributeData['id'],
                            'version' => $this->ContentObjectAttributeData['version'],
                            'language_code' => $this->ContentObjectAttributeData['language_code'],
                            'contentobject_id' => $this->ContentObjectAttributeData['contentobject_id'] );
        $options = array();
        // An outdated file (the XML has the alias, made with other settings): the URL asks for it to be made again;
        // the unsigned forms (storage, ids, node) would show the old file, so that alias is made now, as in render mode
        if ( isset( $custom['outdated_aliases'] ) && in_array( $aliasName, $custom['outdated_aliases'], true ) )
        {
            if ( !in_array( expImageAliasSettings::urlForm(), array( 'token', 'ids-token' ), true ) )
                return null;
            $options['outdated'] = true;
        }
        if ( expImageAliasSettings::urlForm() === 'node' )
        {
            // The node form names the node and the attribute identifier (two lookups; the other forms need none)
            $object = eZContentObject::fetch( (int)$attribute['contentobject_id'] );
            $objectAttribute = eZContentObjectAttribute::fetch( (int)$attribute['id'], (int)$attribute['version'] );
            if ( $object instanceof eZContentObject && $objectAttribute instanceof eZContentObjectAttribute )
            {
                $options['node'] = (int)$object->attribute( 'main_node_id' );
                $attribute['contentclass_attribute_identifier'] = $objectAttribute->attribute( 'contentclass_attribute_identifier' );
            }
        }
        $entry = expImageAliasUrl::computedEntry( $aliasName, $aliasList, $this->focalData(), $attribute, $options );
        if ( $entry === null )
            return null;
        // A page with many images not made yet links the rest to a static placeholder ([AliasSettings]
        // PagePlaceholders): no PHP request per image; the backlog makes them and the swap script shows them
        if ( class_exists( 'expImageAliasPagePlaceholder' ) )
            $entry = expImageAliasPagePlaceholder::apply( $entry, $attribute, $aliasName, $options );
        $custom['on_demand_alias'][$aliasName] = $entry;
        return $entry;
    }

    /**
     * An alias that exists, with formats to negotiate (on-demand mode, see expImageAliasUrl::negotiatedEntry()): the
     * entry with its signed content/image URL. Kept for the request; never written to the XML. Null when the entry
     * stays as it is (an alias of another format already, an SVG or GIF, an unsigned URL form).
     *
     * @param string $aliasName
     * @param array $aliasList
     * @return array|null
     */
    protected function negotiatedImageAlias( $aliasName, array $aliasList )
    {
        $custom =& $this->ContentObjectAttributeData['DataTypeCustom'];
        if ( isset( $custom['negotiated_alias'] ) && array_key_exists( $aliasName, $custom['negotiated_alias'] ) )
            return $custom['negotiated_alias'][$aliasName];
        $entry = null;
        if ( isset( $aliasList['original'] ) && is_array( $aliasList[$aliasName] ) )
        {
            $applies = false;
            foreach ( expImageAliasSettings::negotiatedFormats( $aliasName ) as $format )
            {
                if ( expImageFormatConverter::variantApplies( (string)( $aliasList[$aliasName]['mime_type'] ?? '' ), $format ) )
                    $applies = true;
            }
            if ( $applies )
            {
                $attribute = array( 'id' => $this->ContentObjectAttributeData['id'],
                                    'version' => $this->ContentObjectAttributeData['version'],
                                    'language_code' => $this->ContentObjectAttributeData['language_code'] );
                $entry = expImageAliasUrl::negotiatedEntry( $aliasList[$aliasName] + array( 'name' => $aliasName ), $aliasList['original'], $attribute );
            }
        }
        $custom['negotiated_alias'][$aliasName] = $entry;
        return $entry;
    }

    /**
     * Removes the format variants (WebP, AVIF: "<alias file>.webp", see expImageFormatConverter) of an alias file.
     * They are named neither in the XML nor in ezimagefile and go with their alias: when it is removed, purged or
     * moved; a variant older than its alias is never served, so they are made again from the new file.
     *
     * @param string $aliasFile
     */
    public static function removeAliasVariants( $aliasFile )
    {
        if ( !class_exists( 'expImageFormatConverter' ) || !self::isStorageFilePath( $aliasFile ) )
            return;
        foreach ( array_keys( expImageFormatConverter::FORMATS ) as $format )
        {
            $variant = eZClusterFileHandler::instance( expImageFormatConverter::variantPath( $aliasFile, $format ) );
            if ( $variant->exists() )
                $variant->delete();
        }
    }

    /**
     * Forgets the entry of the alias $aliasName for this request when the XML names it but its file is gone (aliases
     * deleted on disk, a staging site without the files): imageAlias() then makes it again, and the new entry replaces
     * the old one in the XML. Used by content/image and index_image.php (expImageAliasServer).
     *
     * @param string $aliasName
     * @return bool true when an entry was forgotten
     */
    public function forgetMissingAliasFile( $aliasName )
    {
        if ( $aliasName === 'original' )
            return false;
        $aliasList = $this->aliasList();
        if ( !isset( $aliasList[$aliasName] ) || (string)( $aliasList[$aliasName]['url'] ?? '' ) === '' )
            return false;
        if ( eZClusterFileHandler::instance( $aliasList[$aliasName]['url'] )->exists() )
            return false;
        unset( $aliasList[$aliasName] );
        $this->setAliasList( $aliasList );
        return true;
    }

    /*!
     Set alias list. Set alias list to current object

     \param aliasList alias list
    */
    protected function setAliasList( $aliasList )
    {
        $this->ContentObjectAttributeData['DataTypeCustom']['alias_list'] = $aliasList;
    }

    /*
     Set alias variation

     \param alias name
     \param variation array
    */
    protected function setAliasVariation( $aliasName, $variation )
    {
        $this->ContentObjectAttributeData['DataTypeCustom']['alias_list'][$aliasName] = $variation;
    }

    /*!
     Set alias value.

     \param aliasName alias name
     \param attributeName attribute name
     \param value attribute value
    */
    protected function setAliasAttribute( $aliasName, $attributeName, $value )
    {
        $this->ContentObjectAttributeData['DataTypeCustom']['alias_list'][$aliasName][$attributeName] = $value;
    }

    /*!
     \private
     \return A list of aliases structures for the current attribute.ezxml

     The first this is called the XML data will be parsed into the internal
     structures. Subsequent calls will simply return the internal structure.
    */
    function aliasList( $checkValidity = true )
    {
        if ( $checkValidity && isset( $this->ContentObjectAttributeData['DataTypeCustom']['alias_list'] ) )
        {
            return $this->ContentObjectAttributeData['DataTypeCustom']['alias_list'];
        }

        eZDebug::accumulatorStart('imageparse', 'XML', 'Image XML parsing' );

        // On-demand mode: no cluster lookup per alias while rendering (one database query each on a cluster); a
        // missing file is made when it is asked for, the file size is not known (false)
        $onDemand = class_exists( 'expImageAliasSettings' ) && expImageAliasSettings::isOnDemand();
        $outdatedAliases = array();

        $domTree = new DOMDocument( '1.0', 'utf-8' );

        $xmlString = $this->ContentObjectAttributeData['data_text'];

        $success = false;
        if ( is_string( $xmlString ) && $xmlString != '' )
        {
            // Broken stored XML is read as the empty image below (generateXMLDataForUnparsedText())
            $useErrors = libxml_use_internal_errors( true );
            $success = $domTree->loadXML( $xmlString );
            libxml_clear_errors();
            libxml_use_internal_errors( $useErrors );
        }

        if ( !$success )
        {
            $this->generateXMLDataForUnparsedText( $xmlString );
            $xmlString = $this->ContentObjectAttributeData['data_text'];
            $success = $domTree->loadXML( $xmlString );
        }

        $this->ContentObjectAttributeData['DataTypeCustom']['dom_tree'] = $domTree;
        $imageNodeArray = $domTree->getElementsByTagName( "ezimage" );

        $aliasList = array();

        // I think this is a bug in the plain package or related to the bug I filed
        // about the image datatype serialization
        // http://ez.no/bugs/view/8821 ezpm Error: (eZFileHandler::copy) Unable to open source file in read mode
        if ( $imageNodeArray->length == 0 )
        {
            return $aliasList;
        }

        $imageNode = $imageNodeArray->item( 0 );

        $imageInfoNodeArray = $imageNode->getElementsByTagName( "information" );
        $imageVariationNodeArray = $imageNode->getElementsByTagName( "alias" );
        $imageOriginalArray = $imageNode->getElementsByTagName( "original" );

        $aliasEntry = array();

        $alternativeText = $imageNode->getAttribute( 'alternative_text' );
        $originalFilename = $imageNode->getAttribute( 'original_filename' );
        $basename = $imageNode->getAttribute( 'basename' );
        $displayText = $this->displayText( $alternativeText );

        $originalData = array( 'attribute_id' => '',
                               'attribute_version' => '',
                               'attribute_language' => '' );
        if ( $imageOriginalArray->length > 0 )
        {
            $imageOriginalNode = $imageOriginalArray->item( 0 );
            $originalData = array( 'attribute_id' => $imageOriginalNode->getAttribute( 'attribute_id' ),
                                   'attribute_version' => $imageOriginalNode->getAttribute( 'attribute_version' ),
                                   'attribute_language' => $imageOriginalNode->getAttribute( 'attribute_language' ) );
        }
        if ( strlen( $originalData['attribute_id'] ) == 0 ||
             strlen( $originalData['attribute_version'] ) == 0 ||
             strlen( $originalData['attribute_language'] ) == 0 )
        {
            $originalData = array( 'attribute_id' => $this->ContentObjectAttributeData['id'],
                                   'attribute_version' => $this->ContentObjectAttributeData['version'],
                                   'attribute_language' => $this->ContentObjectAttributeData['language_code'] );
        }
        $this->setOriginalAttributeData( $originalData );

        $aliasEntry['name'] = 'original';
        $aliasEntry['width'] = $imageNode->getAttribute( 'width' );
        $aliasEntry['height'] = $imageNode->getAttribute( 'height' );
        $aliasEntry['mime_type'] = $imageNode->getAttribute( 'mime_type' );
        $aliasEntry['filename'] = $imageNode->getAttribute( 'filename' );
        $aliasEntry['suffix'] = $imageNode->getAttribute( 'suffix' );
        $aliasEntry['dirpath'] = $imageNode->getAttribute( 'dirpath' );
        $aliasEntry['basename'] = $basename;
        $aliasEntry['alternative_text'] = $alternativeText;
        $aliasEntry['text'] = $displayText;
        $aliasEntry['original_filename'] = $originalFilename;
        $aliasEntry['url'] = $imageNode->getAttribute( 'url' );
        $aliasEntry['alias_key'] = $imageNode->getAttribute( 'alias_key' );
        $aliasEntry['timestamp'] = $imageNode->getAttribute( 'timestamp' );
        $aliasEntry['full_path'] = $aliasEntry['url'];
        $aliasEntry['is_valid'] = $imageNode->getAttribute( 'is_valid' );
        $aliasEntry['is_new'] = false;
        $aliasEntry['filesize'] = false;

        if ( $aliasEntry['url'] && !$onDemand )
        {
            $aliasFile = eZClusterFileHandler::instance( $aliasEntry['url'] );

            if ( $aliasFile->exists() )
                $aliasEntry['filesize'] = $aliasFile->size();
        }

        $imageInformation = false;
        if ( $imageInfoNodeArray->length > 0 )
        {
            $imageInfoNode = $imageInfoNodeArray->item( 0 );
            $imageInformation = $this->parseInformationNode( $imageInfoNode );
        }
        $aliasEntry['info'] = $imageInformation;

        $serialNumber = $imageNode->getAttribute( 'serial_number' );
        if ( $serialNumber )
        {
            $this->setImageSerialNumber( $serialNumber );
        }

        $aliasList['original'] = $aliasEntry;

        if ( $imageVariationNodeArray->length > 0 )
        {
            $imageManager = eZImageManager::factory();
            foreach ( $imageVariationNodeArray as $imageVariation )
            {
                $aliasEntry = array();
                $aliasEntry['name'] = $imageVariation->getAttribute( 'name' );
                $aliasEntry['width'] = $imageVariation->getAttribute( 'width' );
                $aliasEntry['height'] = $imageVariation->getAttribute( 'height' );
                $aliasEntry['mime_type'] = $imageVariation->getAttribute( 'mime_type' );
                $aliasEntry['filename'] = $imageVariation->getAttribute( 'filename' );
                $aliasEntry['suffix'] = $imageVariation->getAttribute( 'suffix' );
                $aliasEntry['dirpath'] = $imageVariation->getAttribute( 'dirpath' );
                $aliasEntry['alias_key'] = $imageVariation->getAttribute( 'alias_key' );
                $aliasEntry['timestamp'] = $imageVariation->getAttribute( 'timestamp' );
                $aliasEntry['is_valid'] = $imageVariation->getAttribute( 'is_valid' );
                $aliasEntry['url'] = $imageVariation->getAttribute( 'url' );
                $aliasEntry['basename'] = $basename;
                $aliasEntry['alternative_text'] = $alternativeText;
                $aliasEntry['text'] = $displayText;
                $aliasEntry['original_filename'] = $originalFilename;
                $aliasEntry['full_path'] = $aliasEntry['url'];
                $aliasEntry['is_new'] = false;
                $aliasEntry['info'] = $imageInformation;

                if ( $aliasEntry['url'] && !$onDemand )
                {
                    $aliasFile = eZClusterFileHandler::instance( $aliasEntry['url'] );

                    if ( $aliasFile->exists() )
                        $aliasEntry['filesize'] = $aliasFile->size();
                }

                if ( $imageManager->isImageAliasValid( $aliasEntry ) || !$checkValidity )
                {
                    $aliasList[$aliasEntry['name']] = $aliasEntry;
                }
                else if ( $onDemand )
                {
                    // Its file is outdated (other alias settings, aliases cleared): content/image makes it again
                    $outdatedAliases[] = $aliasEntry['name'];
                }
            }
        }
        if ( $onDemand && $checkValidity )
            $this->ContentObjectAttributeData['DataTypeCustom']['outdated_aliases'] = $outdatedAliases;
        if ( $checkValidity )
            $this->setAliasList( $aliasList );
        eZDebug::accumulatorStop( 'imageparse' );
        return $aliasList;
    }

    /**
     * Removes all image alias files which the attribute refers to.
     *
     * @param eZContentObjectAttribute
     * @note If you want to remove the alias information use removeAliases().
     *
     * @deprecated use removeAliases, it does the same thing
     */
    static function removeAllAliases( $contentObjectAttribute )
    {
        /** @var eZImageAliasHandler $handler */
        $handler = $contentObjectAttribute->attribute( 'content' );
        if ( !$handler->isImageOwner() )
        {
            return;
        }
        $attributeData = $handler->originalAttributeData();
        $files = eZImageFile::fetchForContentObjectAttribute( $attributeData['attribute_id'], false );
        $dirs = array();

        foreach ( $files as $filepath )
        {
            if ( !self::isStorageFilePath( $filepath ) )
                continue;
            self::removeAliasVariants( $filepath );
            $file = eZClusterFileHandler::instance( $filepath );
            if ( $file->exists() )
            {
                $file->fileDelete( $filepath );
                $dirs[] = eZDir::dirpath( $filepath );
            }
        }
        $dirs = array_unique( $dirs );
        foreach ( $dirs as $dirpath )
        {
            eZDir::cleanupEmptyDirectories( $dirpath );
        }
        eZImageFile::removeForContentObjectAttribute( $attributeData['attribute_id'] );
    }

    /**
     * Removes the images alias while keeping the original image.
     * @see eZCache::purgeAllAliases()
     */
    public function purgeAllAliases()
    {
        $aliasList = $this->aliasList( false );
        if ( !isset( $aliasList['original'] ) )
            return;
        ezpEvent::getInstance()->notify( 'image/purgeAliases', array( $aliasList['original']['url'] ) );
        unset( $aliasList['original'] ); // keeping original

        foreach ( $aliasList as $alias )
        {
            if ( $alias['is_valid'] && !empty( $alias['url'] ) )
                $this->removeAliasFile( $alias['url'] );

            // remove entry from DOM model
            $doc = $this->ContentObjectAttributeData['DataTypeCustom']['dom_tree'];
            $domXPath = new DOMXPath( $doc );
            // Compared in PHP: a quote in an alias name broke the XPath expression
            foreach ( iterator_to_array( $doc->getElementsByTagName( 'alias' ) ) as $aliasNode )
            {
                if ( $aliasNode->getAttribute( 'name' ) === (string)$alias['name'] )
                    $aliasNode->parentNode->removeChild( $aliasNode );
            }
        }

        if ( isset( $doc ) )
            $this->storeDOMTree( $doc, true, false );
    }

    /**
     * Removes the files of the aliases $aliasNames of this image and their entries in the XML, as purgeAllAliases()
     * does for all of them (the bulk purge of image aliases, expImageAliasJob). The original is never removed.
     *
     * @param string[] $aliasNames
     * @return int how many entries were removed
     */
    public function purgeAliases( array $aliasNames )
    {
        $aliasList = $this->aliasList( false );
        if ( !isset( $aliasList['original'] ) )
            return 0;
        $doc = $this->ContentObjectAttributeData['DataTypeCustom']['dom_tree'] ?? null;
        $removed = 0;
        foreach ( $aliasNames as $aliasName )
        {
            $aliasName = (string)$aliasName;
            if ( $aliasName === 'original' || !isset( $aliasList[$aliasName] ) )
                continue;
            $alias = $aliasList[$aliasName];
            if ( $alias['is_valid'] && !empty( $alias['url'] ) && $alias['url'] !== $aliasList['original']['url'] )
                $this->removeAliasFile( $alias['url'] );
            if ( $doc instanceof DOMDocument )
            {
                foreach ( iterator_to_array( $doc->getElementsByTagName( 'alias' ) ) as $aliasNode )
                {
                    if ( $aliasNode->getAttribute( 'name' ) === $aliasName )
                        $aliasNode->parentNode->removeChild( $aliasNode );
                }
            }
            $removed++;
        }
        if ( $removed && $doc instanceof DOMDocument )
            $this->storeDOMTree( $doc, true, false );
        return $removed;
    }

    /**
     * Removes aliases from the attribute.
     *
     * Files, as well as their references in ezimagefile, are only removed if this attribute/version was
     * the last one referencing it. The attribute's XML is then reset to reference no image.
     */
    function removeAliases()
    {
        // Every alias the XML names, also one this siteaccess does not configure (made for a related siteaccess:
        // pre-generation, a page of another site) or made with other settings: otherwise its file stays behind
        $aliasList = $this->aliasList( false );
        $removed = array();
        foreach ( $aliasList as $alias )
        {
            if ( $alias['is_valid'] && !empty( $alias['url'] ) )
            {
                $this->removeAliasFile( $alias['url'] );
                $removed[$alias['url']] = true;
            }
        }

        // An alias generated for a draft is recorded in ezimagefile, but the
        // draft's XML does not always name it any more by the time the draft
        // goes (the image was replaced, or its XML written again from the
        // original only), so it was never removed: the original went and the
        // _medium, _reference ... files and their rows stayed behind. Every
        // file ezimagefile records for this attribute in this version's own
        // directory goes too. Files of a published version live in a directory
        // all its versions share and are left to the list above;
        // removeAliasFile() keeps a file another version still names.
        $attributeID = (int)$this->ContentObjectAttributeData['id'];
        $version = (int)$this->ContentObjectAttributeData['version'];
        $language = (string)$this->ContentObjectAttributeData['language_code'];
        if ( $attributeID > 0 && $language !== '' )
        {
            $versionedImages = eZINI::instance( 'image.ini' )->variable( 'FileSettings', 'VersionedImages' );
            $versionDirectory = eZSys::storageDirectory() . '/' . $versionedImages . '/' . $attributeID . '/' . $version . '-' . $language;
            foreach ( eZImageFile::fetchForContentObjectAttribute( $attributeID ) as $filePath )
            {
                if ( !isset( $removed[$filePath] ) && dirname( $filePath ) === $versionDirectory )
                {
                    $this->removeAliasFile( $filePath );
                    $removed[$filePath] = true;
                }
            }
        }

        if ( !empty( $aliasList['original']['url'] ) )
        {
            ezpEvent::getInstance()->notify( 'image/removeAliases', array( $aliasList['original']['url'] ) );
        }

        $this->generateXMLData();
    }

    /**
     * Removes $aliasFile and references to it for the attribute.
     *
     * The eZImageFile entry as well as the file are only removed if this attribute was the last reference.
     *
     * @param string $aliasFile
     *
     * @return array bool true if something was actually done, false otherwise
     */
    public function removeAliasFile( $aliasFile )
    {
        if ( $aliasFile == '' )
            throw new InvalidArgumentException( "Expecting image file path" );

        // The path comes from the stored XML: only a file in a storage
        // directory is ever deleted from here
        if ( !self::isStorageFilePath( $aliasFile ) )
        {
            eZDebug::writeError( "Image file {$aliasFile} is not inside a storage directory, it is not removed", __METHOD__ );
            return;
        }

        // We only delete the eZImageFile if it isn't referenced by attributes of the same id but different version/language
        if ( eZImageFile::isReferencedByOtherAttributes(
            $aliasFile,
            $this->ContentObjectAttributeData['id'],
            $this->ContentObjectAttributeData['version'],
            $this->ContentObjectAttributeData['language_code'] ) )
        {
            return;
        }

        if ( !$this->copyFileForOtherVersions( $aliasFile ) )
            return;

        eZImageFile::removeObject(
            eZImageFile::definition(),
            array(
                'contentobject_attribute_id' => $this->ContentObjectAttributeData['id'],
                'filepath' => $aliasFile
            )
        );

        // We only remove the image file if other eZImageFile of the same attribute use it (other versions)
        if ( eZImageFile::isReferencedByOtherImageFiles( $aliasFile, $this->ContentObjectAttributeData['id'] ) ||
             $this->isNamedByOtherTranslation( $aliasFile ) )
        {
            return;
        }

        // Its WebP/AVIF variants go with it
        self::removeAliasVariants( $aliasFile );

        // finally, remove file if applicable
        $file = eZClusterFileHandler::instance( $aliasFile );
        if ( !$file->exists() )
        {
            eZDebug::writeError( "Image file {$aliasFile} does not exist, could not remove from disk", __METHOD__ );
            return;
        }
        $file->delete();
        eZDir::cleanupEmptyDirectories( dirname( $aliasFile ) );
    }

    /**
     * True if $path, an image path from the stored XML or ezimagefile, is a
     * relative path inside a storage directory: below eZSys::storageDirectory()
     * or a var/.../storage/ directory of an earlier var directory setting, with
     * no ".." segment and no NUL byte. Only such files are deleted or moved.
     *
     * @param string $path
     * @return bool
     */
    static function isStorageFilePath( $path )
    {
        if ( !is_string( $path ) || $path === '' || strpos( $path, "\0" ) !== false || $path[0] === '/' || strpos( $path, '\\' ) !== false )
            return false;
        if ( in_array( '..', explode( '/', $path ), true ) )
            return false;
        $storage = trim( eZSys::storageDirectory(), '/' );
        if ( $storage !== '' && strpos( $path, $storage . '/' ) === 0 )
            return true;
        return preg_match( '#^var/(?:[^/]+/)*storage/#', $path ) === 1;
    }

    /*!
     Will update the path for images to point to the new path \a $dirpath and filename \a $name.

     This is usually called when the object contain the image attribute is moved in the tree.
    */
    function updateAliasPath( $dirpath, $name )
    {
        if ( !file_exists( $dirpath ) )
        {
            eZDir::mkdir( $dirpath, false, true );
        }
        $aliasList = $this->aliasList();
        $this->resetImageSerialNumber();
        $moved = array();

        foreach ( $aliasList as $aliasName => $alias )
        {
            if ( $alias['dirpath'] != $dirpath )
            {
                $oldDirpath = $alias['url'];
                $oldURL = $alias['url'];
                $basename = $name;
                if ( $aliasName != 'original' )
                    $basename .= '_' . $aliasName;
                eZMimeType::changeFileData( $alias, $dirpath, $basename );
                $alias['full_path'] = $alias['url'];
                if ( $this->isImageOwner() )
                {
                    if ( $oldURL == '' )
                    {
                        continue;
                    }
                    // A stored path outside the storage directories is not moved
                    // into it (that would publish any file the web server can read)
                    if ( !self::isStorageFilePath( $oldURL ) )
                    {
                        eZDebug::writeError( "Image file {$oldURL} is not inside a storage directory, it is not moved", __METHOD__ );
                        continue;
                    }
                    // A generated alias without a file is made again on request; an original
                    // without a file keeps its name
                    if ( $aliasName != 'original' )
                    {
                        if ( $this->forgetMissingAliasFile( $aliasName ) )
                        {
                            eZImageFile::removeFilepath( $this->ContentObjectAttributeData['id'], $oldURL );
                            continue;
                        }
                    }
                    elseif ( !eZClusterFileHandler::instance( $oldURL )->exists() )
                    {
                        eZDebug::writeError( "Image file {$oldURL} does not exist, it is not moved", __METHOD__ );
                        continue;
                    }

                    $fileHandler = eZClusterFileHandler::instance();
                    $fileHandler->fileMove( $oldURL, $alias['url'] );
                    if ( !eZClusterFileHandler::instance( $alias['url'] )->exists() )
                    {
                        eZDebug::writeError( "Image file {$oldURL} could not be moved to {$alias['url']}, it keeps its address", __METHOD__ );
                        continue;
                    }
                    $moved[$oldURL] = $alias;
                    // The variants are not moved: made again under the new name when asked for
                    self::removeAliasVariants( $oldURL );

                    eZDir::cleanupEmptyDirectories( $oldDirpath );
                    eZImageFile::moveFilepath( $this->ContentObjectAttributeData['id'], $oldURL, $alias['url'] );
                }
                else
                {
                    // Same as above: no link to a file that is not there
                    if ( $aliasName != 'original' )
                    {
                        if ( $this->forgetMissingAliasFile( $aliasName ) )
                            continue;
                    }
                    elseif ( $oldURL !== '' && !eZClusterFileHandler::instance( $oldURL )->exists() )
                    {
                        eZDebug::writeError( "Image file {$oldURL} does not exist, it is not linked", __METHOD__ );
                        continue;
                    }

                    $fileHandler = eZClusterFileHandler::instance();
                    $fileHandler->fileLinkCopy( $oldURL, $alias['url'], false );

                    // we still move the file if no other attribute from the current content uses it
                    // The file was linked, not moved: the old one still exists for the
                    // attribute that owns it, so only this attribute's row moves (false)
                    if ( count( eZImageFile::fetchImageAttributesByFilepath( $oldURL, $this->ContentObjectAttributeData['id'] ) ) == 1 )
                    {
                        eZImageFile::moveFilepath( $this->ContentObjectAttributeData['id'], $oldURL, $alias['url'], false );
                    }
                    else
                    {
                        eZImageFile::appendFilepath( $this->ContentObjectAttributeData['id'], $alias['url'] );
                    }
                }
                $this->setAliasVariation( $aliasName, $alias );
            }
        }

        // Each version Exponential Platform has written names itself as the owner of a file it shares with others
        if ( $moved )
            $this->moveAddressesOfOtherVersions( $moved );
        $this->recreateDOMTree();
        $this->setStorageRequired();
    }

    /**
     * Moves the files of this image, the original and its aliases, into the directory $dirpath under the name $name,
     * for an object that goes to the trash or comes back.
     *
     * A new version names the file of the version before it. Whoever the XML names as the owner, the file is moved
     * once, and every version and translation of the object that names the old address gets the new one, in the same
     * transaction. An entry that is in $dirpath already stays as it is.
     *
     * No file is overwritten: where another file has the new name, a free one is taken. A file that an image of
     * another object names too is linked or copied, and stays where it is for that object. An original that cannot be
     * moved keeps its file and its address in every version.
     *
     * @param string $dirpath
     * @param string $name file name without suffix
     * @return bool true when an address has changed and the image has to be stored
     */
    public function moveStoredFiles( $dirpath, $name )
    {
        $aliasList = $this->aliasList( false );
        if ( !isset( $aliasList['original'] ) )
            return false;

        $attributeID = (int)$this->ContentObjectAttributeData['id'];
        $newList = $aliasList;
        $changed = false;
        // old address => the entry before and after
        $before = array();
        $moved = array();
        $taken = array();
        foreach ( $aliasList as $aliasName => $alias )
        {
            $oldURL = (string)$alias['url'];
            if ( $oldURL === '' || $alias['dirpath'] === $dirpath )
                continue;
            // An alias that names a file seen above, as the original itself
            if ( isset( $moved[$oldURL] ) )
            {
                $newList[$aliasName] = self::withAddressOf( $alias, $moved[$oldURL] );
                continue;
            }
            // A stored path outside the storage directories is not moved into it (see updateAliasPath())
            if ( !self::isStorageFilePath( $oldURL ) )
            {
                eZDebug::writeError( "Image file {$oldURL} is not inside a storage directory, it is not moved", __METHOD__ );
                if ( $aliasName === 'original' )
                    return false;
                continue;
            }
            if ( !eZClusterFileHandler::instance( $oldURL )->exists() )
            {
                if ( $aliasName === 'original' )
                {
                    eZDebug::writeError( "Image file {$oldURL} does not exist, it is not moved", __METHOD__ );
                    return false;
                }
                // A generated alias without a file is made again on request
                eZImageFile::removeFilepath( $attributeID, $oldURL );
                unset( $newList[$aliasName] );
                $changed = true;
                continue;
            }

            $before[$oldURL] = $alias;
            $basename = $aliasName === 'original' ? $name : $name . '_' . $aliasName;
            eZMimeType::changeFileData( $alias, $dirpath, $basename );
            for ( $i = 2; isset( $taken[$alias['url']] ) || eZClusterFileHandler::instance( $alias['url'] )->exists(); ++$i )
                eZMimeType::changeFileData( $alias, $dirpath, $basename . '-' . $i );
            $alias['full_path'] = $alias['url'];
            $taken[$alias['url']] = true;
            $moved[$oldURL] = $alias;
            $newList[$aliasName] = $alias;
        }

        // The addresses first, then the files: a statement that fails in a transaction ends the script
        // (eZDBInterface::reportError()), and the files are still where the database says
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $linked = array();
            foreach ( $moved as $oldURL => $alias )
                $linked[$oldURL] = eZImageFile::isNamedByOtherObject( $oldURL, $attributeID );
            $this->moveAddresses( $moved );

            $done = array();
            try
            {
                $failed = $this->moveFiles( $moved, $linked, $done );
                if ( $failed )
                {
                    $back = array();
                    foreach ( $failed as $oldURL )
                    {
                        $back[$moved[$oldURL]['url']] = $before[$oldURL];
                        foreach ( $aliasList as $aliasName => $alias )
                        {
                            if ( (string)$alias['url'] === $oldURL )
                                $newList[$aliasName] = $alias;
                        }
                    }
                    $this->moveAddresses( $back );
                }
            }
            catch ( Throwable $e )
            {
                foreach ( $done as $oldURL )
                {
                    if ( $linked[$oldURL] )
                        eZClusterFileHandler::instance( $moved[$oldURL]['url'] )->delete();
                    else
                        eZClusterFileHandler::instance()->fileMove( $moved[$oldURL]['url'], $oldURL );
                }
                throw $e;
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

        foreach ( $done as $oldURL )
        {
            $changed = true;
            if ( $linked[$oldURL] )
                continue;
            // The variants are not moved: made again under the new name when asked for
            self::removeAliasVariants( $oldURL );
            eZDir::cleanupEmptyDirectories( dirname( $oldURL ) );
        }
        if ( $changed )
        {
            $this->resetImageSerialNumber();
            $this->setAliasList( $newList );
            $this->recreateDOMTree();
            $this->setStorageRequired();
        }
        return $changed;
    }

    /** @return array the alias entry $alias with the file of the entry $other */
    private static function withAddressOf( array $alias, array $other )
    {
        foreach ( array( 'url', 'dirpath', 'filename', 'basename', 'full_path' ) as $key )
            $alias[$key] = $other[$key];
        return $alias;
    }

    /**
     * Moves (or, for a file of another object too, links) each file to its new address.
     *
     * @param array $moved old address => the alias entry with the new one; the original comes first
     * @param bool[] $linked old address => whether the file stays for another object
     * @param string[] $done filled with the old addresses of the files that have moved
     * @return string[] the old addresses of the files that could not be moved; all of them when the original could not
     */
    private function moveFiles( array $moved, array $linked, array &$done )
    {
        $fileHandler = eZClusterFileHandler::instance();
        $originalURL = $this->aliasList( false )['original']['url'];
        $failed = array();
        foreach ( $moved as $oldURL => $alias )
        {
            if ( !file_exists( $alias['dirpath'] ) )
                eZDir::mkdir( $alias['dirpath'], false, true );
            if ( $linked[$oldURL] )
                $fileHandler->fileLinkCopy( $oldURL, $alias['url'], false );
            else
                $fileHandler->fileMove( $oldURL, $alias['url'] );
            if ( eZClusterFileHandler::instance( $alias['url'] )->exists() )
            {
                $done[] = $oldURL;
                continue;
            }
            eZDebug::writeError( "Image file {$oldURL} could not be moved to {$alias['url']}, it keeps its address", __METHOD__ );
            if ( $oldURL === $originalURL )
                return array_keys( $moved );
            $failed[] = $oldURL;
        }
        return $failed;
    }

    /**
     * Writes new addresses into the rows of ezimagefile and into the other versions and translations.
     *
     * @param array $moved old address => the alias entry with the new one
     */
    private function moveAddresses( array $moved )
    {
        if ( !$moved )
            return;
        foreach ( $moved as $oldURL => $alias )
            eZImageFile::moveFilepath( $this->ContentObjectAttributeData['id'], $oldURL, $alias['url'] );
        $this->moveAddressesOfOtherVersions( $moved );
    }

    /**
     * Writes the new addresses of moved files into the image XML of the other versions and translations of the object.
     *
     * @param array $moved old address => the alias entry (url, dirpath, filename, basename) with the new one
     */
    private function moveAddressesOfOtherVersions( array $moved )
    {
        $directories = array();
        foreach ( array_keys( $moved ) as $oldURL )
        {
            $dirpath = dirname( $oldURL );
            if ( self::isTrashDirectory( $dirpath ) )
                $dirpath = dirname( $dirpath );
            $directories[htmlspecialchars( $dirpath, ENT_XML1 | ENT_COMPAT ) . '/'] = true;
        }
        $ownID = (int)$this->ContentObjectAttributeData['id'];
        $rows = eZPersistentObject::fetchObjectList(
            eZContentObjectAttribute::definition(), array( 'id', 'version', 'data_text' ),
            array( 'contentobject_id' => (int)$this->ContentObjectAttributeData['contentobject_id'],
                   'data_type_string' => 'ezimage' ), null, null, false );
        foreach ( (array)$rows as $row )
        {
            if ( $row['id'] == $this->ContentObjectAttributeData['id'] &&
                 $row['version'] == $this->ContentObjectAttributeData['version'] )
                continue;
            // Only versions that name a file of these directories are read as objects; an encrypted value always
            $text = (string)$row['data_text'];
            $isCandidate = strncmp( $text, '$expenc$', 8 ) === 0;
            foreach ( array_keys( $directories ) as $directory )
                $isCandidate = $isCandidate || strpos( $text, (string)$directory ) !== false;
            if ( !$isCandidate )
                continue;
            $attribute = eZContentObjectAttribute::fetch( $row['id'], $row['version'] );
            if ( !$attribute instanceof eZContentObjectAttribute )
                continue;
            // an encrypted value is read for the kernel, whatever the user may see: storeData() encrypts it again
            $text = expEncryptionAccess::asSystem( function () use ( $attribute ) {
                return $attribute->attribute( 'data_text' );
            } );
            $doc = self::parseStoredXML( $text );
            if ( !$doc )
                continue;
            $trashed = self::trashedAddresses( $doc );
            $changed = false;
            foreach ( self::imageElements( $doc ) as $element )
            {
                $url = $element->getAttribute( 'url' );
                // A version trashed before the addresses of all versions followed names the address before the trash
                if ( !isset( $moved[$url] ) && isset( $trashed[$url], $moved[$trashed[$url]] ) &&
                     !eZClusterFileHandler::instance( $url )->exists() )
                    $url = $trashed[$url];
                if ( !isset( $moved[$url] ) )
                    continue;
                self::setElementAddress( $element, $moved[$url] );
                $changed = true;
                // moveFilepath() moves the rows that name the old address. A translation without one gets it here:
                // only a row keeps the file when another translation is removed
                if ( (int)$row['id'] !== $ownID )
                    eZImageFile::appendFilepath( $row['id'], $moved[$url]['url'], true );
            }
            if ( $changed )
            {
                $attribute->setAttribute( 'data_text', $doc->saveXML() );
                $attribute->storeData();
            }
        }
    }

    /**
     * For a version trashed before the addresses of all versions followed (moveStoredFiles()): its XML names the
     * address before the trash, and another version of the object has taken the file along. Takes the address in the
     * trash for every entry whose file is there and not at the stored address.
     *
     * @return bool true when an address has changed
     */
    public function findTrashedFiles()
    {
        $doc = self::parseStoredXML( $this->ContentObjectAttributeData['data_text'] );
        if ( !$doc )
            return false;
        $attributeID = (int)$this->ContentObjectAttributeData['id'];
        $trashed = self::trashedAddresses( $doc );
        $changed = false;
        foreach ( self::imageElements( $doc ) as $element )
        {
            $url = $element->getAttribute( 'url' );
            if ( !isset( $trashed[$url] ) || !self::isStorageFilePath( $url ) ||
                 eZClusterFileHandler::instance( $url )->exists() ||
                 !eZClusterFileHandler::instance( $trashed[$url] )->exists() )
                continue;
            // The address is computed: a file that only another object names is not taken
            if ( eZImageFile::isNamedByOtherObject( $trashed[$url], $attributeID ) &&
                 !eZImageFile::isNamedByObject( $trashed[$url], $attributeID ) )
                continue;
            self::setElementAddress( $element, array( 'url' => $trashed[$url], 'dirpath' => dirname( $trashed[$url] ), 'filename' => basename( $trashed[$url] ),
                                                      'basename' => pathinfo( $trashed[$url], PATHINFO_FILENAME ) ) );
            eZImageFile::moveFilepath( $attributeID, $url, $trashed[$url] );
            $changed = true;
        }
        if ( $changed )
        {
            // aliasList( false ) and the DOM tree are read from the stored text
            $this->ContentObjectAttributeData['data_text'] = $doc->saveXML();
            unset( $this->ContentObjectAttributeData['DataTypeCustom']['alias_list'], $this->ContentObjectAttributeData['DataTypeCustom']['dom_tree'] );
        }
        return $changed;
    }

    /** @return bool whether an alias of this image is in the trash */
    public function hasTrashedAliases()
    {
        foreach ( $this->aliasList( false ) as $aliasName => $alias )
        {
            if ( $aliasName !== 'original' && self::isTrashDirectory( $alias['dirpath'] ) )
                return true;
        }
        return false;
    }

    /**
     * Whether the image XML of another attribute of this object (a translation, another field) names $filepath. Their
     * rows in ezimagefile say the same, but content of earlier releases can miss them.
     *
     * @param string $filepath
     * @return bool
     */
    private function isNamedByOtherTranslation( $filepath )
    {
        $data = $this->ContentObjectAttributeData;
        $rows = eZPersistentObject::rowsOrFalse( function () use ( $data )
        {
            return eZPersistentObject::fetchObjectList(
                eZContentObjectAttribute::definition(), array( 'id', 'version', 'data_text' ),
                array( 'contentobject_id' => (int)$data['contentobject_id'],
                       'data_type_string' => 'ezimage',
                       'id' => array( '!=', (int)$data['id'] ) ), null, null, false );
        } );
        // not read is not "not named"
        if ( $rows === false )
            return true;
        $url = 'url="' . htmlspecialchars( $filepath, ENT_XML1 | ENT_COMPAT ) . '"';
        foreach ( $rows as $row )
        {
            if ( strpos( (string)$row['data_text'], $url ) !== false )
                return true;
        }
        return false;
    }

    /**
     * Before the original $filepath is removed with this version: another version may name an address without a file,
     * because a trash and restore of an earlier release moved the shared file for one version only. When $filepath is
     * the one existing file with the picture that version names (pictureIdentity()), it gets a copy of its own.
     *
     * @param string $filepath
     * @return bool false when the other versions could not be read: the file must stay
     */
    private function copyFileForOtherVersions( $filepath )
    {
        $own = isset( $this->ContentObjectAttributeData['data_text'] ) ? $this->ContentObjectAttributeData['data_text'] : '';
        $doc = self::parseStoredXML( $own );
        $identity = self::pictureIdentity( $own );
        if ( !$doc || $identity === '' || $doc->documentElement->getAttribute( 'url' ) !== $filepath ||
             !eZClusterFileHandler::instance( $filepath )->exists() )
            return true;
        $attributeID = (int)$this->ContentObjectAttributeData['id'];
        $rows = eZPersistentObject::rowsOrFalse( function () use ( $attributeID )
        {
            return eZPersistentObject::fetchObjectList(
                eZContentObjectAttribute::definition(), array( 'id', 'version', 'data_text' ),
                array( 'id' => $attributeID, 'version' => array( '!=', (int)$this->ContentObjectAttributeData['version'] ) ), null, null, false );
        } );
        if ( $rows === false )
            return false;
        $missing = array();
        foreach ( $rows as $row )
        {
            $other = self::pictureIdentity( $row['data_text'] ) === $identity ? self::parseStoredXML( $row['data_text'] ) : false;
            $url = $other ? $other->documentElement->getAttribute( 'url' ) : '';
            if ( $url === '' || $url === $filepath || !self::isStorageFilePath( $url ) )
                continue;
            // a second file with this picture: which of them the version had is not known, and one stays
            if ( eZClusterFileHandler::instance( $url )->exists() )
                return true;
            $missing[$url] = true;
        }
        foreach ( array_keys( $missing ) as $url )
        {
            if ( eZClusterFileHandler::instance() instanceof eZFSFileHandler )
                eZDir::mkdir( dirname( $url ), false, true );
            eZClusterFileHandler::instance()->fileCopy( $filepath, $url );
            eZImageFile::appendFilepath( $attributeID, $url, true );
        }
        return true;
    }

    /**
     * What tells whether two versions of an image field have the same picture: the name it was uploaded with, its type
     * and its size in pixels.
     *
     * @param string $xml the stored image XML
     * @return string '' when one of them is not known
     */
    public static function pictureIdentity( $xml )
    {
        $doc = self::parseStoredXML( $xml );
        if ( !$doc )
            return '';
        $values = array();
        foreach ( array( 'original_filename', 'mime_type', 'width', 'height' ) as $name )
        {
            $value = $doc->documentElement->getAttribute( $name );
            if ( $value === '' )
                return '';
            $values[] = $value;
        }
        return implode( '|', $values );
    }

    /**
     * Whether the directory $dirpath is the one trashed images are kept in.
     *
     * @param string $dirpath
     * @return bool
     */
    public static function isTrashDirectory( $dirpath )
    {
        return substr( (string)$dirpath, -8 ) === '/trashed';
    }

    /**
     * The address each file named by the image XML has in the trash: a directory "trashed" next to it, the name
     * replaced by its checksum. Entries in the trash are left out.
     *
     * @return string[] address => address in the trash
     */
    private static function trashedAddresses( DOMDocument $doc )
    {
        $addresses = array();
        $basename = $doc->documentElement->getAttribute( 'basename' );
        foreach ( self::imageElements( $doc ) as $element )
        {
            $url = $element->getAttribute( 'url' );
            $dirpath = $element->getAttribute( 'dirpath' );
            if ( $url === '' || self::isTrashDirectory( $dirpath ) )
                continue;
            $name = md5( $basename );
            if ( $element->nodeName === 'alias' )
            {
                // By its own file name: the image can have got a new one with another version
                $ending = '_' . $element->getAttribute( 'name' );
                $file = pathinfo( $url, PATHINFO_FILENAME );
                $length = strlen( $file ) - strlen( $ending );
                $name = md5( $length > 0 && substr( $file, $length ) === $ending ? substr( $file, 0, $length ) : $basename ) . $ending;
            }
            $addresses[$url] = $dirpath . '/trashed/' . $name . '.' . $element->getAttribute( 'suffix' );
        }
        return $addresses;
    }

    /** @return DOMDocument|false */
    private static function parseStoredXML( $xml )
    {
        if ( !is_string( $xml ) || $xml === '' )
            return false;
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $useErrors = libxml_use_internal_errors( true );
        $success = $doc->loadXML( $xml );
        libxml_clear_errors();
        libxml_use_internal_errors( $useErrors );
        return $success && $doc->documentElement->nodeName === 'ezimage' ? $doc : false;
    }

    /** @return DOMElement[] the elements that name a file: the image itself and its aliases */
    private static function imageElements( DOMDocument $doc )
    {
        return array_merge( array( $doc->documentElement ), iterator_to_array( $doc->getElementsByTagName( 'alias' ), false ) );
    }

    private static function setElementAddress( DOMElement $element, array $alias )
    {
        foreach ( array( 'url', 'dirpath', 'filename' ) as $name )
            $element->setAttribute( $name, $alias[$name] );
        // an alias entry has no name of its own in the XML
        if ( $element->nodeName !== 'alias' )
            $element->setAttribute( 'basename', $alias['basename'] );
    }

    /**
     * Gives this attribute, just copied from an image attribute of another
     * content object (eZContentObject::copy()), image files of its own.
     *
     * The copied XML still named the source attribute as the owner of the
     * image (<original attribute_id=...>) and the source's file paths. The copy
     * was then never the owner: publishing it linked the files under its node
     * but kept the source's attribute id in the path and the XML, and moving
     * the rows along took the source's ezimagefile rows with them. Removing
     * the copy then left rows behind and could delete the source's files.
     *
     * Now each file of the copy (the original and every valid alias) is linked
     * (hard link, or a copy where links are not possible) into the copy's own
     * versioned directory, the XML names the copy itself as the owner, and the
     * ezimagefile rows of the copy name only its own files. The source's files
     * and rows are never touched. A missing alias file is dropped (it is made
     * again when shown); a missing original keeps its name in the new place.
     *
     * Only for a copy into another content object: new versions and
     * translations of one object keep sharing their files as before.
     *
     * @param array $copiedPaths every path the copied XML named, whose rows of
     *              this attribute the store before this call registered
     * @return bool true if the XML changed and has to be stored
     */
    function ownCopiedImage( array $copiedPaths = array() )
    {
        $attributeID = (int)$this->ContentObjectAttributeData['id'];
        if ( $attributeID <= 0 )
            return false;

        // Rows the first store of the copy made for the source's paths, of
        // this attribute only
        foreach ( array_unique( $copiedPaths ) as $copiedPath )
        {
            eZImageFile::removeFilepath( $attributeID, $copiedPath );
        }

        $aliasList = $this->aliasList();
        $this->setOriginalAttributeDataValues( $attributeID,
                                               $this->ContentObjectAttributeData['version'],
                                               $this->ContentObjectAttributeData['language_code'] );
        if ( !isset( $aliasList['original'] ) || $aliasList['original']['url'] == '' )
        {
            // No image: only the owner in the XML changes
            if ( isset( $aliasList['original'] ) )
                $this->recreateDOMTree();
            return isset( $aliasList['original'] );
        }

        $contentVersion = eZContentObjectVersion::fetchVersion( $this->ContentObjectAttributeData['version'],
                                                                $this->ContentObjectAttributeData['contentobject_id'] );
        $dirpath = $this->imagePath( $this->ContentObjectAttributeData, $contentVersion, true );
        $name = $aliasList['original']['basename'];
        $fileHandler = eZClusterFileHandler::instance();
        $newPaths = array();
        foreach ( $aliasList as $aliasName => $alias )
        {
            $oldURL = $alias['url'];
            $basename = $aliasName == 'original' ? $name : $name . '_' . $aliasName;
            eZMimeType::changeFileData( $alias, $dirpath, $basename );
            $alias['full_path'] = $alias['url'];

            $exists = $oldURL != '' && self::isStorageFilePath( $oldURL ) && eZClusterFileHandler::instance( $oldURL )->exists();
            if ( !$exists && $aliasName != 'original' )
            {
                unset( $aliasList[$aliasName] );
                continue;
            }
            if ( $exists )
            {
                if ( !file_exists( $dirpath ) )
                    eZDir::mkdir( $dirpath, false, true );
                $fileHandler->fileLinkCopy( $oldURL, $alias['url'], false );
            }
            $aliasList[$aliasName] = $alias;
            $newPaths[] = $alias['url'];
        }
        $this->setAliasList( $aliasList );
        $this->recreateDOMTree();

        foreach ( $newPaths as $newPath )
        {
            eZImageFile::appendFilepath( $attributeID, $newPath, true );
        }
        return true;
    }

    /*!
     \private
     Creates XML attributes containing information on the original image attribute.

     The new attributes will be appended to \a $originalNode.
    */
    function createOriginalAttributeXMLData( $originalNode, $originalData )
    {
        $originalNode->setAttribute( 'attribute_id', $originalData['attribute_id'] );
        $originalNode->setAttribute( 'attribute_version', $originalData['attribute_version'] );
        $originalNode->setAttribute( 'attribute_language', $originalData['attribute_language'] );
    }

    /*!
     \private
     Recreates the DOM tree from the internal array structures and stores the DOM tree
     in the 'data_text' field of the attribute.
    */
    function recreateDOMTree()
    {
        $aliasList = $this->aliasList();
        // The focal point and crop rectangle are kept
        $focalData = $this->focalData();
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $imageNode = $doc->createElement( "ezimage" );
        $doc->appendChild( $imageNode );

        $originalNode = $doc->createElement( "original" );
        $imageNode->appendChild( $originalNode );

        $imageManager = eZImageManager::factory();

        $aliasName = 'original';

        $originalData = $this->originalAttributeData();
        $this->createOriginalAttributeXMLData( $originalNode, $originalData );

        $imageNode->setAttribute( 'serial_number', $this->imageSerialNumber() );
        $imageNode->setAttribute( 'is_valid', ( $aliasList[$aliasName]['is_valid'] ?? false ) );
        $imageNode->setAttribute( 'filename', ( $aliasList[$aliasName]['filename'] ?? false ) );
        $imageNode->setAttribute( 'suffix', ( $aliasList[$aliasName]['suffix'] ?? false ) );
        $imageNode->setAttribute( 'basename', ( $aliasList[$aliasName]['basename'] ?? false ) );
        $imageNode->setAttribute( 'dirpath', ( $aliasList[$aliasName]['dirpath'] ?? false ) );
        $imageNode->setAttribute( 'url', ( $aliasList[$aliasName]['url'] ?? false ) );
        $imageNode->setAttribute( 'original_filename', ( $aliasList[$aliasName]['original_filename'] ?? false ) );
        $imageNode->setAttribute( 'mime_type', ( $aliasList[$aliasName]['mime_type'] ?? false ) );
        $imageNode->setAttribute( 'width', ( $aliasList[$aliasName]['width'] ?? false ) );
        $imageNode->setAttribute( 'height', ( $aliasList[$aliasName]['height'] ?? false ) );
        $imageNode->setAttribute( 'alternative_text', ( $aliasList[$aliasName]['alternative_text'] ?? false ) );
        $imageNode->setAttribute( 'alias_key', $imageManager->createImageAliasKey( $imageManager->alias( $aliasName ) ) );
        $imageNode->setAttribute( 'timestamp', ( $aliasList[$aliasName]['timestamp'] ?? false ) );

        $filename = ( $aliasList[$aliasName]['url'] ?? false );
        if ( $filename )
        {
            $imageFile = eZClusterFileHandler::instance( $filename );

            $fetchedFilePath = $imageFile->fetchUnique();

            //(Cluster) Get mime data of real file, and fetch info by image analizer.
            $mimeDataTemp = eZMimeType::findByFileContents( $fetchedFilePath );
            $imageManager->analyzeImage( $mimeDataTemp );

            //(Cluster) Get mime data of a file which does not really exist on file system. We need this to build correct imageInformationNode.
            $mimeData = eZMimeType::findByURL( $filename );
            if ( isset( $mimeDataTemp['info'] ) )
                $mimeData['info'] = $mimeDataTemp['info'];

            $this->createImageInformationNode( $imageNode, $mimeData );
            $imageFile->fileDeleteLocal( $fetchedFilePath );
        }

        foreach ( $aliasList as $aliasName => $alias )
        {
            if ( $aliasName == 'original' )
                continue;
            $this->addImageAliasToXML( $doc, $alias );
        }

        if ( isset( $aliasList['original'] ) )
            expImageFocalPoint::writeToXML( $imageNode, $focalData['focal'], $focalData['crop'] );

        $this->setDOMTree( $doc );
    }

    /**
     * The focal point and crop rectangle of this attribute version, from its XML.
     *
     * @return array focal => array( x, y )|null, crop => array( x, y, width, height )|null (fractions of the original)
     */
    protected function focalData()
    {
        $custom = isset( $this->ContentObjectAttributeData['DataTypeCustom'] ) ? $this->ContentObjectAttributeData['DataTypeCustom'] : array();
        if ( isset( $custom['dom_tree'] ) && $custom['dom_tree'] instanceof DOMDocument )
        {
            return expImageFocalPoint::readFromXML( $custom['dom_tree']->documentElement );
        }
        return expImageFocalPoint::readFromXMLString( isset( $this->ContentObjectAttributeData['data_text'] ) ? $this->ContentObjectAttributeData['data_text'] : '' );
    }

    /**
     * The focal point of the image: array( 'x' => float, 'y' => float ), fractions of the original's
     * width and height, or null when none is set (the alias filters then work as configured).
     *
     * @return array|null
     */
    public function focalPoint()
    {
        $data = $this->focalData();
        return $data['focal'];
    }

    /**
     * The crop rectangle of the image: array( 'x', 'y', 'width', 'height' ), fractions of the original,
     * or null when the aliases are made from the whole original.
     *
     * @return array|null
     */
    public function cropRectangle()
    {
        $data = $this->focalData();
        return $data['crop'];
    }

    /**
     * Whether a focal point and crop rectangle can be set: an image that is stored and is not an SVG.
     *
     * @return bool
     */
    public function supportsFocalPoint()
    {
        $aliasList = $this->aliasList();
        return isset( $aliasList['original'] ) && (string)( $aliasList['original']['url'] ?? '' ) !== '' &&
               !self::isSVGAlias( $aliasList['original'] );
    }

    /**
     * Sets the focal point and the crop rectangle of this attribute version (null removes one), see
     * expImageFocalPoint. The aliases made so far are dropped and made again when they are next shown.
     *
     * When something changes, the original is stored again for this version (as an upload in this
     * version is), under a new serial number: the alias files of other versions (the published one,
     * when this is a draft) are never touched, and the new aliases have new file names, so no cache
     * shows the old ones. The handler then has to be stored: store( $contentObjectAttribute ).
     *
     * @param array|null $focal array( 'x' => fraction, 'y' => fraction ) or null
     * @param array|null $crop array( 'x', 'y', 'width', 'height' ) as fractions, or null
     * @return bool false when the values are not valid or the image does not support it (nothing changed)
     */
    public function setFocalPoint( $focal, $crop = null )
    {
        $newFocal = null;
        if ( $focal !== null )
        {
            $newFocal = is_array( $focal ) ? expImageFocalPoint::normalizePoint( $focal['x'] ?? null, $focal['y'] ?? null ) : null;
            if ( $newFocal === null )
                return false;
        }
        $newCrop = null;
        if ( $crop !== null )
        {
            $newCrop = expImageFocalPoint::normalizeCrop( $crop );
            // The whole image is no crop rectangle; anything else that does not normalize is refused
            if ( $newCrop === null && !self::isWholeImage( $crop ) )
                return false;
        }
        if ( !$this->supportsFocalPoint() )
            return false;

        $current = $this->focalData();
        if ( $current['focal'] == $newFocal && $current['crop'] == $newCrop )
            return true;

        $aliasList = $this->aliasList();
        $original = $aliasList['original'];
        $originalFile = eZClusterFileHandler::instance( $original['url'] );
        // A copy of its own: storing again removes this version's previous file, which on the plain file
        // system is the very path fetchUnique() returns
        $localPath = $originalFile->fetchUnique();
        $copyDir = eZImageManager::factory()->temporaryImageDirPath();
        $copyPath = $copyDir . '/' . md5( uniqid( 'focal', true ) ) . '.' . ( $original['suffix'] ?: 'img' );
        $copied = $localPath && is_file( $localPath ) && ( is_dir( $copyDir ) || eZDir::mkdir( $copyDir, false, true ) ) && copy( $localPath, $copyPath );
        $originalFile->fileDeleteLocal( $localPath );
        if ( !$copied )
        {
            eZDebug::writeError( "The original image {$original['url']} could not be read, the focal point is not set", __METHOD__ );
            return false;
        }
        $alternativeText = $original['alternative_text'];
        $originalFilename = $original['original_filename'];
        $stored = $this->initializeFromFile( $copyPath, $alternativeText, $originalFilename );
        @unlink( $copyPath );
        if ( !$stored )
            return false;

        $domTree = $this->domTree();
        expImageFocalPoint::writeToXML( $domTree->documentElement, $newFocal, $newCrop );
        $this->setDOMTree( $domTree );
        $this->setStorageRequired();
        return true;
    }

    /**
     * @param mixed $crop
     * @return bool whether $crop is the whole image (x = y = 0, width = height = 1)
     */
    protected static function isWholeImage( $crop )
    {
        if ( !is_array( $crop ) )
            return false;
        foreach ( array( 'x' => 0, 'y' => 0, 'width' => 1, 'height' => 1 ) as $key => $value )
        {
            if ( !isset( $crop[$key] ) || !is_numeric( $crop[$key] ) || abs( (float)$crop[$key] - $value ) > 0.0000005 )
                return false;
        }
        return true;
    }

    /*!
     \return the DOM tree for the current content object attribute.
     \note It will cache the result in the DataTypeCustom member variable of the
           content object attribute in the 'dom_tree' key.
    */
    function domTree()
    {
        $contentObjectAttributeData = $this->ContentObjectAttributeData;
        if ( isset( $contentObjectAttributeData['DataTypeCustom']['dom_tree'] ) )
        {
            return $contentObjectAttributeData['DataTypeCustom']['dom_tree'];
        }

        $dom = new DOMDocument( '1.0', 'utf-8' );
        $xmlString = $contentObjectAttributeData['data_text'];
        $useErrors = libxml_use_internal_errors( true );
        $success = ( !is_string( $xmlString ) || $xmlString == '' ) ? false : $dom->loadXML( $xmlString );
        libxml_clear_errors();
        libxml_use_internal_errors( $useErrors );
        if ( !$success )
        {
            $this->generateXMLDataForUnparsedText( $xmlString );
            $xmlString = $this->ContentObjectAttributeData['data_text'];
            $success = $dom->loadXML( $xmlString );
        }

        $contentObjectAttributeData['DataTypeCustom']['dom_tree'] = $dom;

        return $dom;
    }

    /*!
     \private
     Parses the information node and generates the internal information structures.

     The information node contains information from the image itself, for instance
     EXIF data from a JPEG or TIFF image.

     \param $imageInfoNode

     \return $imageInformation array
    */
    function parseInformationNode( $imageInfoNode )
    {
        $imageInformation = array();

        $attributes = $imageInfoNode->attributes;
        foreach ( $attributes as $attribute )
        {
            $imageInformation[$attribute->name] = $attribute->value;
        }

        $children = $imageInfoNode->childNodes;
        foreach ( $children as $child )
        {
            if ( $child->nodeType != XML_ELEMENT_NODE )
            {
                continue;
            }

            $childName = false;
            if ( isset ( $child->localName ) )
            {
                $childName = $child->localName;
            }

            if ( $childName == 'array' )
            {
                $name = $child->getAttribute( 'name' );
                $items = $child->getElementsByTagName( 'item' );
                $array = array();
                foreach ( $items as $item )
                {
                    $itemValue = $item->textContent;
                    if (  $item->getAttribute( 'base64' ) == '1' )
                    {
                        $array[$item->getAttribute( 'key' )] = base64_decode( $itemValue );
                    }
                    else
                    {
                        $array[$item->getAttribute( 'key' )] = $itemValue;
                    }
                }
                ksort( $array );
                $imageInformation[$name] = $array;
            }
            else if ( $childName == 'serialized' )
            {
                $name = $child->getAttribute( 'name' );
                $data = $child->getAttribute( 'data' );
                // Plain values only: stored XML that named a class here would
                // otherwise instantiate it (and run its __wakeup/__destruct)
                $imageInformation[$name] = unserialize( $data, array( 'allowed_classes' => false ) );
            }
        }

        return $imageInformation;
    }

    /*!
     \static
     Normalized the image name \a $imageName by removing all characters that are not considered
     filename or URL friendly.
     The filename will also be in non-capital letters.
    */
    function normalizeImageName( $imageName )
    {
        // Initialize transformation system
        $trans = eZCharTransform::instance();

        $imageName = eZURLAliasML::convertToAlias( $imageName );
        return $imageName;
    }

    /**
     * Sets the uploaded HTTP file object to $httpFile.
     *
     * This object is used to store information about the image file until the
     * content object attribute is to be stored.
     *
     * @param mixed $httpFile
     *
     * @see httpFile
     */
    function setHTTPFile( $httpFile )
    {
        $this->ContentObjectAttributeData['DataTypeCustom']['http_file'] = $httpFile;
    }

    /**
     * Returns the stored HTTP file object or false if no object is stored.
     *
     * @param bool $release Erase the content of the stored HTTP file
     *
     * @see setHTTPFile
     */
    function httpFile( $release = false )
    {
        if ( isset( $this->ContentObjectAttributeData['DataTypeCustom']['http_file'] ) )
        {
            $httpFile = $this->ContentObjectAttributeData['DataTypeCustom']['http_file'];
            if ( $release )
            {
                unset( $this->ContentObjectAttributeData['DataTypeCustom']['http_file'] );
            }
            return $httpFile;
        }

        return false;
    }

    /**
     * Initializes the content object attribute with the uploaded HTTP file
     *
     * @param eZHTTPFile $httpFile
     * @param string $imageAltText Optional image ALT text
     *
     * @return TODO: FIXME
     */
    function initializeFromHTTPFile( $httpFile, $imageAltText = false )
    {
        // An SVG is stored only sanitized, and always as plain .svg: the
        // upload's temporary file is replaced by the sanitizer's output
        $isSVG = expSvgSanitizer::isSVGFile( $httpFile->attribute( 'filename' ) );
        if ( $isSVG && !eZImageType::sanitizeSVGFile( $httpFile->attribute( 'filename' ) ) )
        {
            eZDebug::writeError( 'The SVG image ' . $httpFile->attribute( 'original_filename' ) . ' was refused, it is not stored', __METHOD__ );
            return false;
        }

        $this->increaseImageSerialNumber();

        $mimeData = eZMimeType::findByFileContents( $httpFile->attribute( 'filename' ) );
        if ( !$mimeData['is_valid'] )
        {
            $mimeData = eZMimeType::findByName( $httpFile->attribute( 'mime_type' ) );
            if ( !$mimeData['is_valid'] )
            {
                $mimeData = eZMimeType::findByURL( $httpFile->attribute( 'original_filename' ) );
            }
        }
        $mimeData = self::svgMimeData( $mimeData, $isSVG, $httpFile->attribute( 'original_filename' ) );
        if ( self::isUnsanitizedSVG( $mimeData, $isSVG ) )
        {
            eZDebug::writeError( 'The file ' . $httpFile->attribute( 'original_filename' ) . ' would be stored as SVG without being recognised as one, it is not stored', __METHOD__ );
            return false;
        }
        $this->removeAliases();
        $this->setOriginalAttributeDataValues( $this->ContentObjectAttributeData['id'],
                                               $this->ContentObjectAttributeData['version'],
                                               $this->ContentObjectAttributeData['language_code'] );
        $contentVersion = eZContentObjectVersion::fetchVersion( $this->ContentObjectAttributeData['version'],
                                                                $this->ContentObjectAttributeData['contentobject_id'] );
        $objectName = $this->imageName( $this->ContentObjectAttributeData, $contentVersion );
        $objectPathString = $this->imagePath( $this->ContentObjectAttributeData, $contentVersion, true );

        eZMimeType::changeBaseName( $mimeData, $objectName );
        eZMimeType::changeDirectoryPath( $mimeData, $objectPathString );

        $httpFile->store( false, false, $mimeData );

        $originalFilename = $httpFile->attribute( 'original_filename' );
        return $this->initialize( $mimeData, $originalFilename, $imageAltText );
    }

    /*!
     Initializes the content object attribute \a $contentObjectAttribute with the filename \a $filename.
     Optionally you may also specify the alternative text in the parameter \a $imageAltText.
     \sa initialize
    */
    function initializeFromFile( $filename, $imageAltText = false, $originalFilename = false )
    {
        if ( !file_exists( $filename ) )
        {
            $contentObjectID = isset( $this->ContentObjectAttributeData['contentobject_id'] ) ? $this->ContentObjectAttributeData['contentobject_id'] : 0;
            $contentObjectAttributeID = isset( $this->ContentObjectAttributeData['id'] ) ? $this->ContentObjectAttributeData['id'] : 0;
            $version = isset( $this->ContentObjectAttributeData['version'] ) ? $this->ContentObjectAttributeData['version'] : 0;
            $contentObject = eZContentObject::fetch( $contentObjectID );
            $contentObjectAttribute = eZContentObjectAttribute::fetch( $contentObjectAttributeID, $version );
            $contentObjectAttributeName = '';
            $contentObjectName = '';

            if ( $contentObject instanceof eZContentObject )
                $contentObjectName = $contentObject->attribute('name');

            if ( $contentObjectAttribute instanceof eZContentObjectAttribute )
                $contentObjectAttributeName = $contentObjectAttribute->attribute( 'contentclass_attribute_name' );

            eZDebug::writeError( "The image '$filename' does not exist, cannot initialize image attribute: '$contentObjectAttributeName' (id: $contentObjectAttributeID) for content object: '$contentObjectName' (id: $contentObjectID)", __METHOD__ );
            return false;
        }

        // An SVG is written to the storage only as the sanitizer's output
        $isSVG = expSvgSanitizer::isSVGFile( $filename );
        if ( $isSVG && !eZImageType::svgAccepted() )
        {
            eZDebug::writeError( "The SVG image '$filename' was refused (SVG is not accepted), it is not stored", __METHOD__ );
            return false;
        }

        if ( !$originalFilename )
            $originalFilename = basename( $filename );
        $mimeData = eZMimeType::findByFileContents( $filename );
        if ( !$mimeData['is_valid'] and
             $originalFilename != $filename )
        {
            $mimeData = eZMimeType::findByFileContents( $originalFilename );
        }
        $mimeData = self::svgMimeData( $mimeData, $isSVG, $originalFilename );
        if ( self::isUnsanitizedSVG( $mimeData, $isSVG ) )
        {
            eZDebug::writeError( "The file '$filename' would be stored as SVG without being recognised as one, it is not stored", __METHOD__ );
            return false;
        }

        // The same name and content checks as an upload, before anything is changed.
        if ( !$isSVG )
        {
            if ( !$mimeData['is_valid'] or strpos( (string)$mimeData['name'], 'image/' ) !== 0 )
            {
                eZDebug::writeError( "The file '$filename' would be stored as '" . $mimeData['name'] . "', which is not an image type; it is not stored", __METHOD__ );
                return false;
            }
            $imageError = eZImageType::imageFileError( $filename, $originalFilename );
            if ( $imageError !== false )
            {
                eZDebug::writeError( "The file '$filename' is not an image that can be stored: $imageError", __METHOD__ );
                return false;
            }
        }

        $this->increaseImageSerialNumber();

        $this->removeAliases();
        $this->setOriginalAttributeDataValues( $this->ContentObjectAttributeData['id'],
                                               $this->ContentObjectAttributeData['version'],
                                               $this->ContentObjectAttributeData['language_code'] );
        $contentVersion = eZContentObjectVersion::fetchVersion( $this->ContentObjectAttributeData['version'],
                                                                $this->ContentObjectAttributeData['contentobject_id'] );
        $objectName = $this->imageName( $this->ContentObjectAttributeData, $contentVersion );
        $objectPathString = $this->imagePath( $this->ContentObjectAttributeData, $contentVersion, true );

        eZMimeType::changeBaseName( $mimeData, $objectName );
        eZMimeType::changeDirectoryPath( $mimeData, $objectPathString );
        if ( !file_exists( $mimeData['dirpath'] ) )
        {
            eZDir::mkdir( $mimeData['dirpath'], false, true );
        }

        if ( $isSVG )
        {
            if ( !eZImageType::sanitizeSVGFile( $filename, $mimeData['url'] ) )
            {
                eZDebug::writeError( "The SVG image '$filename' was refused, it is not stored", __METHOD__ );
                return false;
            }
        }
        else
        {
            // Without the file the stored path would point at nothing.
            if ( !eZFileHandler::copy( $filename, $mimeData['url'] ) )
            {
                eZDebug::writeError( "The image '$filename' could not be copied to '{$mimeData['url']}', it is not stored", __METHOD__ );
                return false;
            }
        }

        return $this->initialize( $mimeData, $originalFilename, $imageAltText );
    }

    /**
     * $mimeData for the file to store: an SVG (by content) is image/svg+xml with the suffix svg
     * (a sanitized .svgz is plain SVG, whatever the upload was named).
     *
     * @param array $mimeData
     * @param bool $isSVG
     * @param string $originalFilename
     * @return array
     */
    protected static function svgMimeData( $mimeData, $isSVG, $originalFilename )
    {
        if ( !$isSVG )
            return $mimeData;
        $svgMimeData = eZMimeType::findByURL( 'image.svg' );
        $svgMimeData['name'] = 'image/svg+xml';
        $svgMimeData['suffix'] = 'svg';
        return $svgMimeData;
    }

    /**
     * Whether $mimeData would store a file as SVG (by its name or the type the browser sent) that
     * expSvgSanitizer::isSVGFile() did not recognise, and so would not sanitize. Such a file is not
     * stored: a file served as image/svg+xml is always the sanitizer's output.
     *
     * @param array $mimeData
     * @param bool $isSVG
     * @return bool
     */
    public static function isUnsanitizedSVG( $mimeData, $isSVG )
    {
        if ( $isSVG )
            return false;
        if ( isset( $mimeData['name'] ) && strtolower( (string)$mimeData['name'] ) === 'image/svg+xml' )
            return true;
        return isset( $mimeData['suffix'] ) && in_array( strtolower( (string)$mimeData['suffix'] ), array( 'svg', 'svgz' ), true );
    }

    /**
     * Whether the alias $alias (the original, as aliasList() gives it) is an SVG image.
     *
     * @param array|null $alias
     * @return bool
     */
    public static function isSVGAlias( $alias )
    {
        return is_array( $alias ) && isset( $alias['mime_type'] ) && $alias['mime_type'] === 'image/svg+xml';
    }

    /*!
     Makes sure the attribute contains the image file mentioned in \a $mimeData.
     This involves removing any previous image (and image aliases), increasing
     the image name counter, figuring out the image size and creating
     the internal XML structure.
     \return \c true on success.
    */
    function initialize( $mimeData, $originalFilename, $imageAltText = false )
    {
        $imageManager = eZImageManager::factory();

        $this->setOriginalAttributeDataValues( $this->ContentObjectAttributeData['id'],
                                               $this->ContentObjectAttributeData['version'],
                                               $this->ContentObjectAttributeData['language_code'] );

        $imageAltText = eZImageType::cleanAlternativeText( $imageAltText );
        $aliasList = array( 'original' => $mimeData );
        $aliasList['original']['alternative_text'] = $imageAltText;
        $aliasList['original']['original_filename'] = $originalFilename;

        $fileHandler = eZClusterFileHandler::instance();
        $filePath = $mimeData['url'];
        $fileHandler->fileStore( $filePath, 'image', false, $mimeData['name'] );

        // An SVG is never converted: its original is the sanitized file as stored
        $isSVG = isset( $mimeData['name'] ) && $mimeData['name'] === 'image/svg+xml';
        if ( !$isSVG && $imageManager->createImageAlias( 'original', $aliasList, array( 'basename' => $mimeData['basename'] ) ) )
        {
            $mimeData = $aliasList['original'];
            $mimeData['name'] = $mimeData['mime_type'];
            $aliasList['original']['original_filename'] = $originalFilename;
        }

        if ( $aliasList['original']['url'] )
        {
            $aliasFile = eZClusterFileHandler::instance( $aliasList['original']['url'] );
            if( $aliasFile->exists() )
                $aliasList['original']['filesize'] = $aliasFile->size();
        }

        // refetch the original image
        $fileHandler->fileFetch( $filePath );

        $imageManager->analyzeImage( $mimeData );

        $doc = new DOMDocument( '1.0', 'utf-8' );
        $imageNode = $doc->createElement( "ezimage" );
        $doc->appendChild( $imageNode );

        $width = false;
        $height = false;
        // An SVG's size comes from its width and height attributes or its viewBox
        $info = $isSVG ? expSvgSanitizer::dimensions( $mimeData['url'] ) : @getimagesize( $mimeData['url'] );
        if ( $info )
        {
            $width = $info[0];
            $height = $info[1];
        }
        if ( $isSVG )
        {
            $aliasList['original']['mime_type'] = 'image/svg+xml';
            $aliasList['original']['width'] = $width;
            $aliasList['original']['height'] = $height;
        }

        $originalNode = $doc->createElement( "original" );
        $imageNode->appendChild( $originalNode );
        $attributeData = $this->originalAttributeData();
        $this->createOriginalAttributeXMLData( $originalNode, $attributeData );

        $imageNode->setAttribute( 'serial_number', $this->imageSerialNumber() );
        $imageNode->setAttribute( 'is_valid', true );
        $imageNode->setAttribute( 'filename', $mimeData['filename'] );
        $imageNode->setAttribute( 'suffix', $mimeData['suffix'] );
        $imageNode->setAttribute( 'basename', $mimeData['basename'] );
        $imageNode->setAttribute( 'dirpath', $mimeData['dirpath'] );
        $imageNode->setAttribute( 'url', $mimeData['url'] );
        $imageNode->setAttribute( 'original_filename', $originalFilename );
        $imageNode->setAttribute( 'mime_type', $mimeData['name'] );
        $imageNode->setAttribute( 'width', $width );
        $imageNode->setAttribute( 'height', $height );
        $imageNode->setAttribute( 'alternative_text', $imageAltText );
        $imageNode->setAttribute( 'alias_key', $imageManager->createImageAliasKey( $imageManager->alias( 'original' ) ) );
        $imageNode->setAttribute( 'timestamp', time() );

        $this->createImageInformationNode( $imageNode, $mimeData );

        $this->setDOMTree( $doc );

        $this->setAliasList( $aliasList );

        eZImageFile::appendFilepath( $this->ContentObjectAttributeData['id'], $mimeData['url'] );

        $fileHandler->fileDeleteLocal( $filePath );

        return true;
    }

    function createImageInformationNode( $imageNode, $mimeData )
    {
        $dom = $imageNode->ownerDocument;
        if ( isset( $mimeData['info'] ) and
             $mimeData['info'] )
        {
            $imageInfoNode = $dom->createElement( 'information' );
            $info = $mimeData['info'];
            foreach ( $info as $infoItemName => $infoItem )
            {
                if ( is_array( $infoItem ) )
                {
                    $hasScalarValues = true;
                    foreach ( $infoItem as $infoArrayItem )
                    {
                        if ( is_array( $infoArrayItem ) )
                        {
                            $hasScalarValues = false;
                            break;
                        }
                    }
                    if ( !$hasScalarValues )
                    {
                        $toRemove = array();
                        foreach ( $infoItem as $key => $value )
                        {
                            if ( is_string( $value ) && !ctype_print( $value ) )
                            {
                                $toRemove[] = $key;
                            }
                        }

                        if ( count( $toRemove ) > 0 )
                        {
                            eZDebug::writeDebug( 'removing image information items containing non-printable characters: ' . implode( ', ', $toRemove ) );

                            foreach ( $toRemove as $remove )
                            {
                                unset( $infoItem[$remove] );
                            }
                        }

                        unset( $serializedNode );
                        $serializedNode = $dom->createElement( 'serialized' );
                        $serializedNode->setAttribute( 'name', $infoItemName );
                        $serializedNode->setAttribute( 'data', serialize( $infoItem ) );

                        $imageInfoNode->appendChild( $serializedNode );
                    }
                    else
                    {
                        unset( $arrayNode );
                        $arrayNode = $dom->createElement( 'array' );
                        $arrayNode->setAttribute( 'name', $infoItemName );

                        $imageInfoNode->appendChild( $arrayNode );
                        foreach ( $infoItem as $infoArrayKey => $infoArrayItem )
                        {
                            unset( $arrayItemNode );
                            $arrayItemNode = $dom->createElement( 'item' );
                            $arrayItemNode->appendChild( $dom->createTextNode( base64_encode( $infoArrayItem ) ) );
                            $arrayItemNode->setAttribute( 'key', $infoArrayKey );
                            $arrayItemNode->setAttribute( 'base64', 1 );

                            $arrayNode->appendChild( $arrayItemNode );
                        }
                    }
                }
                else
                {
                    $infoItem = iconv( mb_detect_encoding( $infoItem ), 'UTF-8//IGNORE', $infoItem );
                    $imageInfoNode->setAttribute( $infoItemName, $infoItem );
                }
            }
            $imageNode->appendChild( $imageInfoNode );
        }
    }

    /*!
     Adds all the new image alias structures in \a $imageAliasList to the content object attribute.
    */
    function addImageAliases( $imageAliasList )
    {
        $domTree = $this->domTree();
        foreach ( $imageAliasList as $imageAliasName => $imageAlias )
        {
            if ( $imageAlias['is_new'] )
            {
                $this->addImageAliasToXML( $domTree, $imageAlias );
                $this->setAliasAttribute( $imageAliasName, 'is_new', false );
            }
        }

        // Lazy alias generation runs during arbitrary page renders and writes
        // the WHOLE in-memory XML back, so it must not clobber a row another
        // process rewrote meanwhile (publishing resets the serial number and
        // moves every dirpath out of images-versioned/). Skip the write when
        // the stored row no longer matches; the alias files stay on disk and
        // regenerate from the fresh XML on the next render.
        $attr = false;
        $attributeID = isset( $this->ContentObjectAttributeData['id'] ) ? $this->ContentObjectAttributeData['id'] : null;
        $attributeVersion = isset( $this->ContentObjectAttributeData['version'] ) ? $this->ContentObjectAttributeData['version'] : null;
        if ( $attributeID && $attributeVersion )
        {
            $attr = eZContentObjectAttribute::fetch( $attributeID, $attributeVersion );
            if ( !is_object( $attr ) )
            {
                $attr = false;
            }
            else if ( self::storedXMLSupersedesDOMTree( (string)$attr->attribute( 'data_text' ), $domTree ) )
            {
                eZDebug::writeError( "Skipped stale image alias write-back for attribute id=$attributeID version=$attributeVersion: " .
                                     "the stored XML changed concurrently (e.g. published meanwhile); " .
                                     "aliases regenerate from the fresh XML on the next render",
                                     __METHOD__ );
                return;
            }
            else
            {
                // Aliases of the same image made by other processes since this one read the row (parallel requests for
                // the aliases of one image, a queue worker) are kept: writing the in-memory document alone would drop them
                self::mergeStoredAliases( (string)$attr->attribute( 'data_text' ), $domTree );
            }
        }
        $this->storeDOMTree( $domTree, true, $attr );
    }

    /**
     * Copies into $domTree the <alias> entries of the stored XML that it has no entry of the same name for (aliases
     * another process made and stored after this document was read). Entries it has are left as they are.
     *
     * @param string $storedXML current data_text as stored in the database
     * @param DOMDocument $domTree in-memory document about to be written back
     * @return int how many entries were copied
     */
    public static function mergeStoredAliases( $storedXML, $domTree )
    {
        if ( (string)$storedXML === '' || !$domTree instanceof DOMDocument || !$domTree->documentElement instanceof DOMElement )
            return 0;
        $storedDocument = new DOMDocument( '1.0', 'utf-8' );
        $previousErrorMode = libxml_use_internal_errors( true );
        $loaded = $storedDocument->loadXML( (string)$storedXML );
        libxml_clear_errors();
        libxml_use_internal_errors( $previousErrorMode );
        if ( !$loaded || !$storedDocument->documentElement instanceof DOMElement || $storedDocument->documentElement->tagName !== 'ezimage' )
            return 0;
        $known = array();
        foreach ( $domTree->getElementsByTagName( 'alias' ) as $aliasNode )
            $known[$aliasNode->getAttribute( 'name' )] = true;
        $copied = 0;
        foreach ( iterator_to_array( $storedDocument->getElementsByTagName( 'alias' ) ) as $aliasNode )
        {
            $name = $aliasNode->getAttribute( 'name' );
            if ( $name === '' || isset( $known[$name] ) )
                continue;
            $domTree->documentElement->appendChild( $domTree->importNode( $aliasNode, true ) );
            $known[$name] = true;
            $copied++;
        }
        return $copied;
    }

    /**
     * Tells whether the stored attribute XML supersedes the in-memory DOM.
     *
     * The lazy alias write-back serializes the complete in-memory document.
     * When another process rewrote the row after this handler loaded it,
     * publishing resets the <ezimage> serial_number and moves the dirpath
     * out of images-versioned/, so writing the in-memory state back would
     * revert the row to stale draft paths. The two publish-sensitive root
     * attributes identify that situation.
     *
     * An empty, unparseable or foreign-rooted stored value never supersedes
     * the DOM: initial population and pre-3.3 legacy migration must keep
     * writing.
     *
     *
     * @param string $storedXML current data_text as stored in the database
     * @param DOMDocument $domTree in-memory document about to be written back
     * @return bool true when the stored XML wins and the write-back must be skipped
     */
    public static function storedXMLSupersedesDOMTree( $storedXML, $domTree )
    {
        $storedXML = (string)$storedXML;
        if ( $storedXML === '' || !$domTree instanceof DOMDocument )
        {
            return false;
        }
        $memoryRoot = $domTree->documentElement;
        if ( !$memoryRoot instanceof DOMElement || $memoryRoot->tagName !== 'ezimage' )
        {
            return false;
        }

        $storedDocument = new DOMDocument( '1.0', 'utf-8' );
        $previousErrorMode = libxml_use_internal_errors( true );
        $loaded = $storedDocument->loadXML( $storedXML );
        libxml_clear_errors();
        libxml_use_internal_errors( $previousErrorMode );
        if ( !$loaded )
        {
            return false;
        }
        $storedRoot = $storedDocument->documentElement;
        if ( !$storedRoot instanceof DOMElement || $storedRoot->tagName !== 'ezimage' )
        {
            return false;
        }

        return $storedRoot->getAttribute( 'serial_number' ) !== $memoryRoot->getAttribute( 'serial_number' )
            || $storedRoot->getAttribute( 'dirpath' ) !== $memoryRoot->getAttribute( 'dirpath' );
    }

    /*!
     Adds the image alias structure \a $imageAlias to the content object attribute.
    */
    function addImageAlias( $imageAlias )
    {
        $domTree = $this->domTree();
        $this->addImageAliasToXML( $domTree, $imageAlias );
        $attr = false;
        $this->storeDOMTree( $domTree, true, $attr );

    }

    /*!
     Adds the image alias structure \a $imageAlias to the XML DOM document \a $domTree.
    */
    function addImageAliasToXML( $domTree, $imageAlias )
    {
        $imageVariationNodeArray = $domTree->getElementsByTagName( 'alias' );
        $imageNode = false;
        foreach ( $imageVariationNodeArray as $imageVariation )
        {
            $aliasEntryName = $imageVariation->getAttribute( 'name' );
            if ( $aliasEntryName == $imageAlias['name'] )
            {
                $imageNode = $imageVariation;
                break;
            }
        }
        if ( !$imageNode )
        {
            $rootNode = $domTree->documentElement;

            $imageNode = $domTree->createElement( "alias" );
            $rootNode->appendChild( $imageNode );
        }
        else
        {
            $imageNode->removeAttribute( 'name' );
            $imageNode->removeAttribute( 'filename' );
            $imageNode->removeAttribute( 'suffix' );
            $imageNode->removeAttribute( 'dirpath' );
            $imageNode->removeAttribute( 'url' );
            $imageNode->removeAttribute( 'mime_type' );
            $imageNode->removeAttribute( 'width' );
            $imageNode->removeAttribute( 'height' );
            $imageNode->removeAttribute( 'alias_key' );
            $imageNode->removeAttribute( 'timestamp' );
            $imageNode->removeAttribute( 'is_valid' );
        }
        $imageNode->setAttribute( 'name', $imageAlias['name'] );
        $imageNode->setAttribute( 'filename', $imageAlias['filename'] );
        $imageNode->setAttribute( 'suffix', $imageAlias['suffix'] );
        $imageNode->setAttribute( 'dirpath', $imageAlias['dirpath'] );
        $imageNode->setAttribute( 'url', $imageAlias['url'] );
        $imageNode->setAttribute( 'mime_type', $imageAlias['mime_type'] );
        $imageNode->setAttribute( 'width', $imageAlias['width'] );
        $imageNode->setAttribute( 'height', $imageAlias['height'] );
        $imageNode->setAttribute( 'alias_key', $imageAlias['alias_key'] );
        $imageNode->setAttribute( 'timestamp', $imageAlias['timestamp'] );
        $imageNode->setAttribute( 'is_valid', $imageAlias['is_valid'] );
    }

    /*!
     Sets the XML DOM document \a $domTree as the current DOM document.
    */
    function setDOMTree( $domTree )
    {
        $this->ContentObjectAttributeData['DataTypeCustom']['dom_tree'] = $domTree;
        $this->ContentObjectAttributeData['DataTypeCustom']['is_storage_required'] = true;
    }

    /*!
     Stores the XML DOM document \a $domTree to the content object attribute.
    */
    function storeDOMTree( $domTree, $storeAttribute, $contentObjectAttributeRef )
    {
        if ( !$domTree )
            return false;
        $this->ContentObjectAttributeData['DataTypeCustom']['dom_tree'] = $domTree;
        $this->ContentObjectAttributeData['DataTypeCustom']['is_storage_required'] = false;
        $xmlString = $domTree->saveXML();
        $this->ContentObjectAttributeData['data_text'] = $xmlString;

        if ( $storeAttribute )
        {
            if ( is_object( $contentObjectAttributeRef )  )
            {
                $contentObjectAttribute = $contentObjectAttributeRef;
            }
            else
            {
                $contentObjectAttribute = eZContentObjectAttribute::fetch( $this->ContentObjectAttributeData['id'],
                                                                           $this->ContentObjectAttributeData['version'] );
            }

            if ( is_object( $contentObjectAttribute )  )
            {
                $contentObjectAttribute->setAttribute( 'data_text', $xmlString );
                $contentObjectAttribute->storeData();
            }
            else
            {
                eZDebug::writeError( "Invalid objectAttribute: id = " . $this->ContentObjectAttributeData['id'] .
                                    " version = " . $this->ContentObjectAttributeData['version'] ,
                                    __METHOD__ );
            }
        }

        return true;
    }

    /*!
     Stores the data in the image alias handler to the content object attribute.
     \sa isStorageRequired, setStorageRequired
    */
    function store( $contentObjectAttribute )
    {
        $domTree = $this->domTree();
        if ( $domTree )
        {
            if ( is_object( $contentObjectAttribute ) )
            {
                $this->storeDOMTree( $domTree, false, $contentObjectAttribute );

                $contentObjectAttribute->setAttribute( 'data_text', $this->ContentObjectAttributeData['data_text'] );
                $contentObjectAttribute->storeData();
            }
            else
            {
                $this->storeDOMTree( $domTree, true, $contentObjectAttribute );

            }
        }

        $this->setStorageRequired( false );
    }

    /*!
     \return \c true if the image alias handler is required to store it's contents.
     \sa setStorageRequired, store
    */
    function isStorageRequired()
    {
        return isset( $this->ContentObjectAttributeData['DataTypeCustom']['is_storage_required'] ) ?
            $this->ContentObjectAttributeData['DataTypeCustom']['is_storage_required'] :
            false;
    }

    /*!
     Sets whether storage of the image alias data is required or not.
     \sa isStorageRequired, store
    */
    function setStorageRequired( $require = true )
    {
        $this->ContentObjectAttributeData['DataTypeCustom']['is_storage_required'] = $require;
    }

    /*!
     \return An array structure with information on which attribute
             originally created the current data.

     This will only contain data if the attribute is a copy of
     another attribute, e.g in the case of a new version without an new image upload.
    */
    function originalAttributeData()
    {
        $contentObjectAttributeData = $this->ContentObjectAttributeData;
        if ( isset( $contentObjectAttributeData['DataTypeCustom']['original_data'] ) )
            return $contentObjectAttributeData['DataTypeCustom']['original_data'];

        $originalData = array( 'attribute_id' => $contentObjectAttributeData['id'],
                               'attribute_version' => $contentObjectAttributeData['version'],
                               'attribute_language' => $contentObjectAttributeData['language_code'] );
        $this->setOriginalAttributeData( $originalData );
        return $originalData;
    }

    /*!
     Sets the information on which attribute the data was fetched from.
     See eZImageAliasHandler::originalAttributeData() for more information.
    */
    function setOriginalAttributeData( $originalData )
    {
        $this->ContentObjectAttributeData['DataTypeCustom']['original_data'] = $originalData;

        $domTree = $this->domTree();
        $imageOriginalArray = $domTree->getElementsByTagName( "original" );
        if ( $imageOriginalArray->length > 0 )
        {
            $imageOriginalNode = $imageOriginalArray->item( 0 );
            $this->createOriginalAttributeXMLData( $imageOriginalNode, $originalData );
        }
    }

    /*!
     Sets the information on which attribute the data was fetched from.

     Fetches data from the contentobject attribute \a $contentObjectAttribute and
     sets it using setOriginalAttributeData().
    */
    function setOriginalAttributeDataFromAttribute( $contentObjectAttribute )
    {
        $originalImageHandler = $contentObjectAttribute->attribute( 'content' );
        $originalAttributeData = $originalImageHandler->originalAttributeData();
        $domTree = $originalImageHandler->domTree();
        $this->setDOMTree( $domTree );
        if ( $originalAttributeData['attribute_id'] )
        {
            $this->setOriginalAttributeData( $originalAttributeData );
        }
        else
        {
            $this->setOriginalAttributeDataValues( $contentObjectAttribute->attribute( 'id' ),
                                                   $contentObjectAttribute->attribute( 'version' ),
                                                   $contentObjectAttribute->attribute( 'language_code' ) );
        }
    }

    /*!
     Sets the information on which attribute the data was fetched from.

     Fetches data from the parameters and sets it using setOriginalAttributeData().
    */
    function setOriginalAttributeDataValues( $attributeID, $attributeVersion, $attributeLanguage )
    {
        $this->setOriginalAttributeData( array( 'attribute_id' => $attributeID,
                                                'attribute_version' => $attributeVersion,
                                                'attribute_language' => $attributeLanguage ) );
    }

    /*!
     Set internal serial number

     \param val value
    */
    function setImageSerialNumber( $val )
    {
        $this->ContentObjectAttributeData['DataTypeCustom']['serial_number'] = $val;
    }

    /*!
     \private
     \return The internal serial number.

     It will check if a serial number exists and return that, if not a new one will be created and returned.
    */
    private function imageSerialNumberRaw()
    {
        return isset( $this->ContentObjectAttributeData['DataTypeCustom']['serial_number'] ) ?
            $this->ContentObjectAttributeData['DataTypeCustom']['serial_number'] :
            0;
    }

    /**
     * Creates the XML of an attribute without an image.
     *
     * @param bool $storeAttribute also write it to the attribute's row; false keeps
     *                             it in this handler only
     */
    function generateXMLData( $storeAttribute = true )
    {
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $imageNode = $doc->createElement( "ezimage" );
        $doc->appendChild( $imageNode );

        $fileName = false;

        $imageManager = eZImageManager::factory();

        $mimeData = eZMimeType::findByFileContents( $fileName );
        $imageManager->analyzeImage( $mimeData );

        $imageNode->setAttribute( 'serial_number', false );
        $imageNode->setAttribute( 'is_valid', false );
        $imageNode->setAttribute( 'filename', $fileName );
        $imageNode->setAttribute( 'suffix', false );
        $imageNode->setAttribute( 'basename', false );
        $imageNode->setAttribute( 'dirpath', false );
        $imageNode->setAttribute( 'url', false );
        $imageNode->setAttribute( 'original_filename', false );
        $imageNode->setAttribute( 'mime_type', false );
        $imageNode->setAttribute( 'width', false );
        $imageNode->setAttribute( 'height', false );
        $imageNode->setAttribute( 'alternative_text', false );
        $imageNode->setAttribute( 'alias_key', $imageManager->createImageAliasKey( $imageManager->alias( 'original' ) ) );
        $imageNode->setAttribute( 'timestamp', time() );

        $this->createImageInformationNode( $imageNode, $mimeData );

        $this->storeDOMTree( $doc, $storeAttribute, false );
    }

    /**
     * The XML to use when the stored text of the attribute is not XML that parses:
     * the XML of no image. It is only written to the attribute when nothing was
     * stored. Stored text that does not parse is left in the database: it may have
     * been read incomplete (a database driver that returned a long text cut short),
     * and overwriting it would lose an image that is still stored intact.
     *
     * @param mixed $xmlString the stored text that did not parse
     */
    private function generateXMLDataForUnparsedText( $xmlString )
    {
        $stored = is_string( $xmlString ) && $xmlString !== '';
        if ( $stored )
        {
            eZDebug::writeWarning( 'The image XML of attribute ' . $this->ContentObjectAttributeData['id'] . ' version ' .
                                   $this->ContentObjectAttributeData['version'] . ' (' . strlen( $xmlString ) .
                                   ' bytes) does not parse; it is read as no image and left as it is stored', __METHOD__ );
        }
        $this->generateXMLData( !$stored && !$this->ValueIsHidden );
    }

    /**
     * What "Choose an existing image" of the edit form shows for this field in this request: the
     * search text, whether a search was made, the objects found (expImageCopy::search()), the
     * reason a copy was refused and the name of the object a copy was taken from.
     *
     * @return array
     */
    function existingImagePick()
    {
        $pick = is_array( $this->ExistingImagePick ) ? $this->ExistingImagePick : array();
        return $pick + array( 'text' => '', 'searched' => false, 'results' => array(), 'error' => '', 'copied_from' => '' );
    }

    /**
     * Sets entries of existingImagePick(), for this request only: the state lives on this handler,
     * never in a static, so it is never seen by another request or user.
     *
     * @param array $pick
     */
    function setExistingImagePick( array $pick )
    {
        $this->ExistingImagePick = array_merge( $this->existingImagePick(), $pick );
    }

    /// \privatesection
    /// What "Choose an existing image" shows in this request, see existingImagePick().
    public $ExistingImagePick = null;
    /// The attribute holds an encrypted value the current user may not see: nothing is written in its place.
    private $ValueIsHidden = false;
    /// Contains a some eZContentObjectAttribute's attributes.
    public $ContentObjectAttributeData;
    /// Deprecated. Contains a reference to the object attribute
    public $ContentObjectAttribute;

}
?>
