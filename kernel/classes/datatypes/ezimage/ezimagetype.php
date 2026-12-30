<?php
/**
 * File containing the eZImageType class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit c8e45fced7), Copyright (C) Mugo Web, GPL v2
 */

/*!
  \class eZImageType ezimagetype.php
  \ingroup eZDatatype
  \brief The class eZImageType handles image accounts and association with content objects

  \note The method initializeObjectAttribute was removed in 3.8, the new
        storage technique removes the need to have it.

  The class attribute option "Alternative text is required" (ALT_TEXT_REQUIRED_FIELD):
  Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit a28863d9c0), Copyright (C) Mugo Web, GPL v2
*/

class eZImageType extends eZDataType implements expApiFormFieldState
{
    const FILESIZE_FIELD = 'data_int1';
    const FILESIZE_VARIABLE = '_ezimage_max_filesize_';
    /// 1 when the alternative text of an image is required (off, 0, by default)
    const ALT_TEXT_REQUIRED_FIELD = 'data_int2';
    const ALT_TEXT_REQUIRED_VARIABLE = '_ezimage_alt_text_required_';
    const DATA_TYPE_STRING = "ezimage";

    public function __construct()
    {
        parent::__construct( self::DATA_TYPE_STRING, ezpI18n::tr( 'kernel/classes/datatypes', "Image", 'Datatype name' ),
                           array( 'serialize_supported' => true ) );
        $this->FileExtensionBlackListValidator = new eZFileExtensionBlackListValidator();
    }

    function initializeObjectAttribute( $contentObjectAttribute, $currentVersion, $originalContentObjectAttribute )
    {
        if ( $currentVersion != false )
        {
            $dataText = $originalContentObjectAttribute->attribute( "data_text" );
            $contentObjectAttribute->setAttribute( "data_text", $dataText );

            // A copy into another content object (eZContentObject::copy()) gets
            // image files, XML and ezimagefile rows of its own, see
            // eZImageAliasHandler::ownCopiedImage(). A new version or a
            // translation of the same object keeps sharing the image.
            if ( $contentObjectAttribute->attribute( 'id' ) &&
                 $originalContentObjectAttribute->attribute( 'contentobject_id' ) != $contentObjectAttribute->attribute( 'contentobject_id' ) )
            {
                // The clone carries the source's handler and DOM: start from the copied XML alone
                $contentObjectAttribute->DataTypeCustom = array();
                $imageHandler = new eZImageAliasHandler( $contentObjectAttribute );
                if ( $imageHandler->ownCopiedImage( self::filePathsInXML( $dataText ) ) )
                {
                    $imageHandler->store( $contentObjectAttribute );
                }
                $contentObjectAttribute->setContent( $imageHandler );
            }
        }
    }

    /**
     * Every url="" the image XML $dataText names (the original and its aliases).
     *
     * @param string $dataText
     * @return string[]
     */
    static function filePathsInXML( $dataText )
    {
        if ( !is_string( $dataText ) || trim( $dataText ) === '' )
            return array();
        $useErrors = libxml_use_internal_errors( true );
        $doc = simplexml_load_string( $dataText );
        libxml_clear_errors();
        libxml_use_internal_errors( $useErrors );
        if ( $doc === false )
            return array();
        $paths = array();
        foreach ( $doc->xpath( "//*/@url" ) as $url )
        {
            if ( (string)$url !== '' )
                $paths[] = (string)$url;
        }
        return array_values( array_unique( $paths ) );
    }

    /*!
     The object is being moved to trash, do any necessary changes to the attribute.
     Rename file and update db row with new name, so that access to the file using old links no longer works.
    */
    function trashStoredObjectAttribute( $contentObjectAttribute, $version = null )
    {
        self::readStoredImage( $contentObjectAttribute );
        $imageHandler = $contentObjectAttribute->attribute( "content" );
        $originalAlias = $imageHandler->imageAlias( "original" );

        // check if there is an actual image, 'is_valid' says if there is an image or not
        // (no original at all: XML without an <ezimage> element)
        if ( !is_array( $originalAlias ) || ( $originalAlias['is_valid'] != '1' && empty( $originalAlias['filename'] ) ) )
        {
            return;
        }

        // The file went to the trash with another version that names it: only aliases of this version can be left
        $isTrashed = eZImageAliasHandler::isTrashDirectory( $originalAlias["dirpath"] );
        $basenameHashed = $isTrashed ? $originalAlias["basename"] : md5( $originalAlias["basename"] );
        $trashedFolder = $isTrashed ? $originalAlias["dirpath"] : "{$originalAlias["dirpath"]}/trashed";
        $imageHandler->moveStoredFiles( $trashedFolder, $basenameHashed );
        if ( $imageHandler->isStorageRequired() )
        {
            $imageHandler->store( $contentObjectAttribute );
            $contentObjectAttribute->store();
        }

        // The original was moved before, or it could not be moved and keeps its address
        if ( $isTrashed || $imageHandler->directoryPath() !== $trashedFolder )
            return;

        // Now clean all other aliases, not cleanly registered within the attribute content
        // First get all remaining aliases full path to then safely move them to the trashed folder
        ezpEvent::getInstance()->notify( 'image/trashAliases', array( $originalAlias['url'] ) );
        $aliasNames = array_keys( $imageHandler->aliasList() );
        $aliasesPath = array();
        foreach ( $aliasNames as $aliasName )
        {
            if ( $aliasName === "original" )
            {
                continue;
            }

            $aliasesPath[] = "{$originalAlias["dirpath"]}/{$originalAlias["basename"]}_{$aliasName}.{$originalAlias["suffix"]}";
        }

        if( empty( $aliasesPath ) )
        {
            return;
        }
        $conds = array(
            "contentobject_attribute_id" => $contentObjectAttribute->attribute( "id" ),
            "filepath"                   => array( $aliasesPath )
        );
        $remainingAliases = eZPersistentObject::fetchObjectList(
            eZImageFile::definition(), null,
            $conds
        );
        unset( $conds, $remainingAliasesPath );

        if ( !empty( $remainingAliases ) )
        {
            foreach ( $remainingAliases as $remainingAlias )
            {
                $filename = basename( $remainingAlias->attribute( "filepath" ) );
                $newFilePath = $trashedFolder . "/" . $basenameHashed . substr( $filename, strrpos( $filename, '_' ) );
                eZClusterFileHandler::instance( $remainingAlias->attribute( "filepath" ) )->move( $newFilePath );

                // $newFilePath might have already been processed in eZImageFile
                // If so, $remainingAlias is a duplicate. We can then remove it safely
                $imageFile = eZImageFile::fetchByFilepath( false, $newFilePath, false );
                if ( empty( $imageFile ) )
                {
                    $remainingAlias->setAttribute( "filepath", $newFilePath );
                    $remainingAlias->store();
                }
                else
                {
                    $remainingAlias->remove();
                }
            }
        }
    }

    /**
     * Reads the image XML of $contentObjectAttribute again. When an object goes to the trash or comes back, its
     * attributes are fetched first and handled one after the other, and the first version that names a file writes
     * the new address into the others (eZImageAliasHandler::moveStoredFiles()).
     */
    private static function readStoredImage( $contentObjectAttribute )
    {
        $stored = eZContentObjectAttribute::fetch( $contentObjectAttribute->attribute( 'id' ), $contentObjectAttribute->attribute( 'version' ) );
        if ( !$stored instanceof eZContentObjectAttribute ||
             $stored->attribute( 'data_text' ) === $contentObjectAttribute->attribute( 'data_text' ) )
            return;
        $contentObjectAttribute->setAttribute( 'data_text', $stored->attribute( 'data_text' ) );
        $contentObjectAttribute->DataTypeCustom = null;
        $contentObjectAttribute->setContent( null );
    }

    public function restoreTrashedObjectAttribute( $contentObjectAttribute )
    {
        self::readStoredImage( $contentObjectAttribute );
        $imageHandler = $contentObjectAttribute->attribute( "content" );
        $imageHandler->findTrashedFiles();
        $originalAlias = $imageHandler->imageAlias( "original" );
        if ( !is_array( $originalAlias ) )
            return;
        if ( !eZImageAliasHandler::isTrashDirectory( $originalAlias["dirpath"] ) )
        {
            // It came back with another version that names it, or it never got to the trash: only aliases of this
            // version can be left there
            if ( $imageHandler->hasTrashedAliases() )
            {
                $imageHandler->moveStoredFiles( $originalAlias["dirpath"], $originalAlias["basename"] );
                $imageHandler->store( $contentObjectAttribute );
                $contentObjectAttribute->store();
            }
            return;
        }
        $originalPath = substr( $originalAlias["dirpath"], 0, -strlen( '/trashed' ) );
        $originalName = $imageHandler->imageName( $contentObjectAttribute, $contentObjectAttribute->objectVersion() );
        $imageHandler->moveStoredFiles( $originalPath, $originalName );

        if ( $imageHandler->isStorageRequired() )
        {
            $imageHandler->store( $contentObjectAttribute );
            $contentObjectAttribute->store();
        }

        // Now clean all other aliases, not cleanly registered within the attribute content
        // First get all remaining aliases full path to then safely remove them
        $aliasNames = array_keys( $imageHandler->aliasList() );
        $aliasesPath = array();
        foreach ( $aliasNames as $aliasName )
        {
            if ( $aliasName === "original" )
            {
                continue;
            }

            $aliasesPath[] = "{$originalAlias["dirpath"]}/{$originalAlias["basename"]}_{$aliasName}.{$originalAlias["suffix"]}";
        }

        if( empty( $aliasesPath ) )
        {
            return;
        }
        $conds = array(
        	"contentobject_attribute_id" => $contentObjectAttribute->attribute( "id" ),
            "filepath"                   => array( $aliasesPath )
        );
        $remainingAliases = eZPersistentObject::fetchObjectList(
            eZImageFile::definition(), null,
            $conds
        );
        unset( $conds, $remainingAliasesPath );

        if ( !empty( $remainingAliases ) )
        {
            foreach ( $remainingAliases as $remainingAlias )
            {
                $filename = basename( $remainingAlias->attribute( "filepath" ) );
                $newFilePath = $originalPath . "/" . $originalName . substr( $filename, strrpos( $filename, '_' ) );
                eZClusterFileHandler::instance( $remainingAlias->attribute( "filepath" ) )->move( $newFilePath );

                // $newFilePath might have already been processed in eZImageFile
                // If so, $remainingAlias is a duplicate. We can then remove it safely
                $imageFile = eZImageFile::fetchByFilepath( false, $newFilePath, false );
                if ( empty( $imageFile ) )
                {
                    $remainingAlias->setAttribute( "filepath", $newFilePath );
                    $remainingAlias->store();
                }
                else
                {
                    $remainingAlias->remove();
                }
            }
        }
    }

    function deleteStoredObjectAttribute( $contentObjectAttribute, $version = null )
    {
        /** @var eZImageAliasHandler $imageHandler */
        $imageHandler = $contentObjectAttribute->attribute( 'content' );
        if ( $imageHandler )
        {
            $imageHandler->setAttribute( 'alternative_text', false );
            $imageHandler->removeAliases();
            $imageHandler->store( $contentObjectAttribute );
            $contentObjectAttribute->setContent( null );
        }
    }

    /**
     * An image XML that names no file, also with an alternative text.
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
        return $success && $doc->documentElement && $doc->documentElement->getAttribute( 'url' ) === '';
    }

    /**
     * The files of a removed translation go with it, unless something else names them.
     *
     * @see eZDataType::deleteStoredTranslation()
     */
    function deleteStoredTranslation( $contentObjectAttribute )
    {
        $this->deleteStoredObjectAttribute( $contentObjectAttribute, $contentObjectAttribute->attribute( 'version' ) );
    }

    /**
     * Validate the object attribute input in http. If there is validation failure, there failure message will be put into $contentObjectAttribute->ValidationError
     * @param $http: http object
     * @param $base:
     * @param $contentObjectAttribute: content object attribute being validated
     * @return validation result- eZInputValidator::STATE_INVALID or eZInputValidator::STATE_ACCEPTED
     *
     * @see kernel/classes/eZDataType#validateObjectAttributeHTTPInput($http, $base, $objectAttribute)
     */
    function validateObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        $classAttribute = $contentObjectAttribute->contentClassAttribute();
        $httpFileName = $base . "_data_imagename_" . $contentObjectAttribute->attribute( "id" );
        $maxSize = 1024 * 1024 * $classAttribute->attribute( self::FILESIZE_FIELD );
        $mustUpload = false;

        $tmpImgObj = $contentObjectAttribute->attribute( 'content' );
        $original = $tmpImgObj->attribute( 'original' );
        if( $contentObjectAttribute->validateIsRequired() )
        {
            if ( !$original['is_valid'] )
            {
                $mustUpload = true;
            }
        }

        $extensionsBlackList = implode(', ', $this->FileExtensionBlackListValidator->extensionsBlackList() );
        $state = $this->FileExtensionBlackListValidator->validate( $original['filename'] );
        if ( $state === eZInputValidator::STATE_INVALID || $state === eZInputValidator::STATE_INTERMEDIATE )
        {
            $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                "A valid file is required. The following file extensions are blacklisted: $extensionsBlackList" ) );
            return eZInputValidator::STATE_INVALID;
        }

        // A file field posted as name[] (or a forged request) gives arrays in
        // $_FILES: that is no image upload, and every check below expects strings
        if ( isset( $_FILES[$httpFileName] ) &&
             ( !is_array( $_FILES[$httpFileName] ) || !isset( $_FILES[$httpFileName]['tmp_name'], $_FILES[$httpFileName]['name'] ) ||
               !is_string( $_FILES[$httpFileName]['tmp_name'] ) || !is_string( $_FILES[$httpFileName]['name'] ) ||
               ( isset( $_FILES[$httpFileName]['error'] ) && !is_scalar( $_FILES[$httpFileName]['error'] ) ) ||
               ( isset( $_FILES[$httpFileName]['size'] ) && !is_scalar( $_FILES[$httpFileName]['size'] ) ) ) )
        {
            $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                'A valid image file is required.' ) );
            return eZInputValidator::STATE_INVALID;
        }

        $canFetchResult = eZHTTPFile::canFetch( $httpFileName, $maxSize );
        // A partial upload, a missing temporary directory or a failed write is
        // an upload that did not work, not "no file"
        if ( in_array( $canFetchResult, array( eZHTTPFile::UPLOADEDFILE_UNKNOWN_ERROR, eZHTTPFile::UPLOADEDFILE_MISSING_TMP_DIR, eZHTTPFile::UPLOADEDFILE_CANT_WRITE ), true ) )
        {
            $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                'The image could not be uploaded. Please try again or contact the site administrator.' ) );
            return eZInputValidator::STATE_INVALID;
        }
        if ( isset( $_FILES[$httpFileName] ) and  $_FILES[$httpFileName]["tmp_name"] != "" )
        {
             $imagefile = $_FILES[$httpFileName]['tmp_name'];
             if ( !$_FILES[$httpFileName]["size"] )
             {
                $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                                                                     'The image file must have non-zero size.' ) );
                return eZInputValidator::STATE_INVALID;
             }

             $state = $this->FileExtensionBlackListValidator->validate( $_FILES[$httpFileName]['name'] );
             if ( $state === eZInputValidator::STATE_INVALID || $state === eZInputValidator::STATE_INTERMEDIATE )
             {
                 $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                     "A valid file is required. The following file extensions are on the blacklist: $extensionsBlackList" ) );
                 return eZInputValidator::STATE_INVALID;
             }

             if ( !self::validateImageFileExtension( $_FILES[$httpFileName]['name'] ) )
             {
                 $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                                                                           'A valid image file is required.' ) );
                 return eZInputValidator::STATE_INVALID;
             }

             // The name says image; the content must say so as well
             $imageError = self::imageFileError( $imagefile, $_FILES[$httpFileName]['name'] );
             if ( $imageError !== false )
             {
                 $contentObjectAttribute->setValidationError( $imageError );
                 return eZInputValidator::STATE_INVALID;
             }
        }
        if ( $mustUpload && $canFetchResult == eZHTTPFile::UPLOADEDFILE_DOES_NOT_EXIST )
        {
            $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                'A valid image file is required.' ) );
            return eZInputValidator::STATE_INVALID;
        }
        if ( $canFetchResult == eZHTTPFile::UPLOADEDFILE_EXCEEDS_PHP_LIMIT )
        {
            $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                'The size of the uploaded image exceeds limit set by upload_max_filesize directive in php.ini. Please contact the site administrator.' ) );
            return eZInputValidator::STATE_INVALID;
        }
        if ( $canFetchResult == eZHTTPFile::UPLOADEDFILE_EXCEEDS_MAX_SIZE )
        {
            $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                'The size of the uploaded file exceeds the limit set for this site: %1 bytes.' ), $maxSize );
            return eZInputValidator::STATE_INVALID;
        }

        // The class attribute can require an alternative text: checked when the field keeps or gets an image
        if ( self::isAltTextRequired( $classAttribute ) &&
             ( $canFetchResult == eZHTTPFile::UPLOADEDFILE_OK || !empty( $original['is_valid'] ) ) )
        {
            $altTextName = $base . "_data_imagealttext_" . $contentObjectAttribute->attribute( "id" );
            // A form without the field keeps the stored text, which then counts
            $altText = $http->hasPostVariable( $altTextName ) ?
                       $http->postVariable( $altTextName ) :
                       $tmpImgObj->attribute( 'alternative_text' );
            if ( !self::validateImageAltText( $altText ) )
            {
                $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                    'An alternative text is required for this image.' ) );
                return eZInputValidator::STATE_INVALID;
            }
        }
        return eZInputValidator::STATE_ACCEPTED;
    }

    /**
     * Whether the class attribute (or the class attribute of the content object attribute) requires an
     * alternative text for its image: the class attribute option "Alternative text is required", off by default.
     *
     * @param eZContentClassAttribute|eZContentObjectAttribute|null $attribute
     * @return bool
     */
    public static function isAltTextRequired( $attribute )
    {
        if ( $attribute instanceof eZContentObjectAttribute )
            $attribute = $attribute->contentClassAttribute();
        if ( !$attribute instanceof eZContentClassAttribute )
            return false;
        return (int)$attribute->attribute( self::ALT_TEXT_REQUIRED_FIELD ) === 1;
    }

    /**
     * Whether $altText counts as an alternative text: a string with more than white space.
     *
     * @param mixed $altText
     * @return bool
     */
    public static function validateImageAltText( $altText )
    {
        if ( !is_scalar( $altText ) )
            return false;
        return trim( (string)self::cleanAlternativeText( (string)$altText ) ) !== '';
    }

    /**
     * What the image attributes of $class say about alternative text, for the upload dialogs: null when the
     * class has no image (ezimage) attribute, true when one of them requires an alternative text, false otherwise.
     * With $attributeIdentifier only that attribute is looked at.
     *
     * @param eZContentClass|string|int|null $class a class, its identifier or its id
     * @param string|false $attributeIdentifier
     * @return bool|null
     */
    public static function classAltTextRequired( $class, $attributeIdentifier = false )
    {
        if ( is_numeric( $class ) )
            $class = eZContentClass::fetch( (int)$class );
        else if ( is_string( $class ) && $class !== '' )
            $class = eZContentClass::fetchByIdentifier( $class );
        if ( !$class instanceof eZContentClass )
            return null;
        $required = null;
        foreach ( $class->dataMap() as $identifier => $classAttribute )
        {
            if ( $classAttribute->attribute( 'data_type_string' ) !== self::DATA_TYPE_STRING )
                continue;
            if ( $attributeIdentifier !== false && $identifier !== $attributeIdentifier )
                continue;
            $required = $required || self::isAltTextRequired( $classAttribute );
        }
        return $required;
    }

    /**
     * Whether $filename is the name of an image file the site accepts (by its name; SVG only when
     * svgAccepted()). The check an upload's name must pass, for other ways a file comes in.
     *
     * @param string $filename
     * @return bool
     */
    public static function isAcceptedImageFileName( $filename )
    {
        return self::validateImageFileExtension( $filename );
    }

    private static function validateImageFileExtension($filename)
    {
        if ( !is_string( $filename ) || $filename === '' )
            return false;
        $mimeType = eZMimeType::findByURL( $filename );
        $nameMimeType = isset( $mimeType['name'] ) ? (string)$mimeType['name'] : '';
        $nameMimeTypes = explode('/', $nameMimeType);

        // SVG is an image by name, but a document a browser can run script
        // from: taken only when it is sanitized on upload (see svgAccepted())
        return $nameMimeTypes[0] === 'image' && ( $nameMimeType !== 'image/svg+xml' || self::svgAccepted() );
    }

    /**
     * Whether SVG images are accepted: image/svg+xml is on image.ini [ImageUploadSettings]
     * AllowedMIMETypes[] and SanitizeSVG is not disabled. An SVG is then stored only as the
     * output of expSvgSanitizer; with SanitizeSVG=disabled it is refused, so an SVG is never
     * stored unsanitized.
     *
     * @return bool
     */
    public static function svgAccepted()
    {
        $ini = eZINI::instance( 'image.ini' );
        if ( $ini->hasVariable( 'ImageUploadSettings', 'SanitizeSVG' ) &&
             $ini->variable( 'ImageUploadSettings', 'SanitizeSVG' ) === 'disabled' )
        {
            return false;
        }
        return in_array( 'image/svg+xml', expImageUploadValidator::allowedMIMETypes(), true );
    }

    /**
     * Sanitizes the SVG file at $path into $targetPath ($path itself when null), when SVG images
     * are accepted (svgAccepted()).
     *
     * @param string $path
     * @param string|null $targetPath
     * @return bool false when SVG is not accepted or the file is refused by the sanitizer
     */
    public static function sanitizeSVGFile( $path, $targetPath = null )
    {
        if ( !self::svgAccepted() )
            return false;
        if ( !expSvgSanitizer::sanitizeFile( $path, $targetPath ) )
        {
            eZDebug::writeNotice( 'SVG image refused: ' . expSvgSanitizer::lastError(), __METHOD__ );
            return false;
        }
        return true;
    }

    /**
     * Why the SVG file at $filePath is not stored, as a translated validation message, or false
     * when it is accepted: SVG must be accepted (svgAccepted()) and the sanitizer must leave a
     * well-formed SVG with something to show.
     *
     * @param string $filePath
     * @return string|false
     */
    static function svgFileError( $filePath )
    {
        if ( !self::svgAccepted() )
        {
            return ezpI18n::tr( 'kernel/classes/datatypes', 'Images of the type %1 are not accepted.', null,
                                array( '%1' => 'image/svg+xml' ) );
        }
        $markup = expSvgSanitizer::readFile( $filePath );
        if ( $markup === false || expSvgSanitizer::sanitize( $markup ) === false )
        {
            return ezpI18n::tr( 'kernel/classes/datatypes',
                'The SVG image could not be read, or nothing in it can be shown safely.' );
        }
        return false;
    }

    /**
     * Why the file at $filePath is not an image this datatype stores, as a
     * translated validation message, or false when it is one.
     *
     * The content decides, not the name: its type read by content (finfo) must
     * be on image.ini [ImageUploadSettings] AllowedMIMETypes[] (see
     * expImageUploadValidator), it must be a raster image PHP can read
     * the size of (so no HTML, script or archive named .jpg), must not
     * start with markup a browser could sniff as HTML, and must not have more
     * pixels than [ImageSettings] MaxImagePixels in image.ini (default 100
     * million), which the image converters would need all at once in memory.
     *
     * An SVG (by content, .svgz included) is checked by svgFileError()
     * instead: accepted when SVG is on the list and SanitizeSVG is enabled,
     * and stored sanitized (eZImageAliasHandler). $allowSVG false refuses it
     * (the package thumbnails stay raster images).
     *
     * @param string $filePath
     * @param string|null $originalName the uploaded file's name, used only when PHP can read the type neither by content nor by getimagesize()
     * @param bool $allowSVG
     * @return string|false
     */
    static function imageFileError( $filePath, $originalName = null, $allowSVG = true )
    {
        $invalid = ezpI18n::tr( 'kernel/classes/datatypes', 'A valid image file is required.' );
        if ( !is_string( $filePath ) || $filePath === '' || strpos( $filePath, "\0" ) !== false || !is_file( $filePath ) || !filesize( $filePath ) )
            return $invalid;

        if ( expSvgSanitizer::isSVGFile( $filePath ) )
        {
            if ( !$allowSVG )
            {
                return ezpI18n::tr( 'kernel/classes/datatypes', 'Images of the type %1 are not accepted.', null,
                                    array( '%1' => 'image/svg+xml' ) );
            }
            return self::svgFileError( $filePath );
        }

        $check = expImageUploadValidator::validate( $filePath, $originalName );
        if ( !$check['valid'] )
        {
            if ( $check['mime'] !== '' && strpos( $check['mime'], 'image/' ) === 0 )
            {
                return ezpI18n::tr( 'kernel/classes/datatypes', 'Images of the type %1 are not accepted.', null,
                                    array( '%1' => $check['mime'] ) );
            }
            return $invalid;
        }

        $info = @getimagesize( $filePath );
        if ( !is_array( $info ) || empty( $info[0] ) || empty( $info[1] ) || !isset( $info['mime'] ) ||
             strpos( $info['mime'], 'image/' ) !== 0 || $info['mime'] === 'image/svg+xml' )
            return $invalid;

        $head = (string)@file_get_contents( $filePath, false, null, 0, 256 );
        if ( preg_match( '/<(?:!doctype|html|head|body|script|svg|iframe|\?php)/i', $head ) )
            return $invalid;

        $maxPixels = 100000000;
        $ini = eZINI::instance( 'image.ini' );
        if ( $ini->hasVariable( 'ImageSettings', 'MaxImagePixels' ) && (int)$ini->variable( 'ImageSettings', 'MaxImagePixels' ) > 0 )
            $maxPixels = (int)$ini->variable( 'ImageSettings', 'MaxImagePixels' );
        if ( (float)$info[0] * (float)$info[1] > $maxPixels )
        {
            return ezpI18n::tr( 'kernel/classes/datatypes', 'The image is too large: %1 x %2 pixels.', null,
                                array( '%1' => $info[0], '%2' => $info[1] ) );
        }
        return false;
    }

    /**
     * True if $filePath, a path given to fromString() (package or CSV import),
     * is a file inside the installation, its var directory or the temporary
     * directory. A path through "..", an absolute path elsewhere, a URL or a
     * stream wrapper is not read.
     */
    static function isImportablePath( $filePath )
    {
        if ( !is_string( $filePath ) || $filePath === '' || strpos( $filePath, "\0" ) !== false || preg_match( '#^[a-z][a-z0-9+.-]*://#i', $filePath ) )
            return false;
        $real = realpath( $filePath );
        if ( $real === false || !is_file( $real ) )
            return false;
        foreach ( self::importDirectories( eZSys::rootDir(), eZSys::varDirectory() ) as $dir )
        {
            $dir = $dir ? realpath( $dir ) : false;
            if ( $dir && $real !== $dir && eZDir::isInside( $real, $dir ) )
                return true;
        }
        return false;
    }

    /**
     * The directories an image may be imported from. The var directory of the
     * installation is named on its own: it can be a link to a place outside the
     * installation, and the packages lie in var/storage, not in the var
     * directory of the siteaccess.
     *
     * @return string[]
     */
    static function importDirectories( $rootDir, $varDir )
    {
        return array( $rootDir, $rootDir . '/var', $varDir, sys_get_temp_dir() );
    }

    /**
     * $text as alternative text the XML storage can hold: a string, without
     * the control characters XML 1.0 does not allow (they were written as
     * character references, and the stored image XML then no longer parsed).
     */
    static function cleanAlternativeText( $text )
    {
        if ( $text === false || $text === null )
            return $text;
        if ( !is_scalar( $text ) )
            return '';
        return preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$text );
    }

    /**
     * Fetch object attribute http input, override the ezDataType method
     * This method is triggered when submiting a http form which includes Image class
     * Image is stored into file system every time there is a file input and validation result is valid.
     * @param $http http object
     * @param $base
     * @param $contentObjectAttribute : the content object attribute being handled
     * @return true if content object is not null, false if content object is null
     */
    function fetchObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        $result = false;
        $imageAltText = false;
        $hasImageAltText = false;
        if ( $http->hasPostVariable( $base . "_data_imagealttext_" . $contentObjectAttribute->attribute( "id" ) ) )
        {
            // Text only: an array became "Array" or a TypeError in the XML
            $imageAltText = self::cleanAlternativeText( $http->postVariable( $base . "_data_imagealttext_" . $contentObjectAttribute->attribute( "id" ) ) );
            $hasImageAltText = true;
        }

        $content = $contentObjectAttribute->attribute( 'content' );
        $httpFileName = $base . "_data_imagename_" . $contentObjectAttribute->attribute( "id" );

        if ( eZHTTPFile::canFetch( $httpFileName ) )
        {
            $httpFile = eZHTTPFile::fetch( $httpFileName );
            if ( $httpFile )
            {
                if ( $content )
                {
                    $content->setHTTPFile( $httpFile );
                    $result = true;
                }
            }

        }

        if ( $content )
        {
            if ( $hasImageAltText )
                $content->setAttribute( 'alternative_text', $imageAltText );
            $result = true;
        }

        return $result;
    }

    function storeObjectAttribute( $contentObjectAttribute )
    {
        $imageHandler = $contentObjectAttribute->attribute( 'content' );
        if ( $imageHandler )
        {
            $httpFile = $imageHandler->httpFile( true );
            // Validation checked the upload; checked again here for callers that
            // store without validating, since this is where the file is kept
            if ( $httpFile && self::validateImageFileExtension( $httpFile->attribute( 'original_filename' ) ) &&
                 self::imageFileError( $httpFile->attribute( 'filename' ), $httpFile->attribute( 'original_filename' ) ) === false )
            {
                $imageAltText = $imageHandler->attribute( 'alternative_text' );

                $imageHandler->initializeFromHTTPFile( $httpFile, $imageAltText );
            }
            if ( $imageHandler->isStorageRequired() )
            {
                $imageHandler->store( $contentObjectAttribute );
            }
        }
    }

    /*!
     HTTP file insertion is supported.
    */
    function isHTTPFileInsertionSupported()
    {
        return true;
    }

    /*!
     Regular file insertion is supported.
    */
    function isRegularFileInsertionSupported()
    {
        return true;
    }

    /*!
     Inserts the file using the Image Handler eZImageAliasHandler.
    */
    function insertHTTPFile( $object, $objectVersion, $objectLanguage,
                             $objectAttribute, $httpFile, $mimeData,
                             &$result )
    {
        $result = array( 'errors' => array(),
                         'require_storage' => false );

        $handler = $objectAttribute->content();
        if ( !$handler )
        {
            $result['errors'][] = array( 'description' => ezpI18n::tr( 'kernel/classes/datatypes/ezimage',
                                                                  'Failed to fetch Image Handler. Please contact the site administrator.' ) );
            return false;
        }

        // The upload module and the WebDAV/REST inserts skip the edit form's
        // validation: the same content check applies here
        $imageError = self::validateImageFileExtension( $httpFile->attribute( 'original_filename' ) ) ?
                      self::imageFileError( $httpFile->attribute( 'filename' ), $httpFile->attribute( 'original_filename' ) ) :
                      ezpI18n::tr( 'kernel/classes/datatypes', 'A valid image file is required.' );
        if ( $imageError !== false )
        {
            $result['errors'][] = array( 'description' => $imageError );
            return false;
        }

        $status = $handler->initializeFromHTTPFile( $httpFile );
        $result['require_storage'] = $handler->isStorageRequired();
        return $status;
    }

    /*!
     Inserts the file using the Image Handler eZImageAliasHandler.
    */
    function insertRegularFile( $object, $objectVersion, $objectLanguage,
                                $objectAttribute, $filePath,
                                &$result )
    {
        $result = array( 'errors' => array(),
                         'require_storage' => false );

        $handler = $objectAttribute->content();
        if ( !$handler )
        {
            $result['errors'][] = array( 'description' => ezpI18n::tr( 'kernel/classes/datatypes/ezimage',
                                                                  'Failed to fetch Image Handler. Please contact the site administrator.' ) );
            return false;
        }

        $imageError = self::imageFileError( $filePath );
        if ( $imageError !== false )
        {
            $result['errors'][] = array( 'description' => $imageError );
            return false;
        }

        $status = $handler->initializeFromFile( $filePath, false, basename( $filePath ) );
        $result['require_storage'] = $handler->isStorageRequired();
        return $status;
    }

    /*!
      We support file information
    */
    function hasStoredFileInformation( $object, $objectVersion, $objectLanguage,
                                       $objectAttribute )
    {
        return true;
    }

    /*!
      Extracts file information for the image entry.
    */
    function storedFileInformation( $object, $objectVersion, $objectLanguage,
                                    $objectAttribute )
    {
        $content = $objectAttribute->content();
        if ( $content )
        {
            $original = $content->attribute( 'original' );
            $fileName = $original['filename'];
            $filePath = $original['full_path'];
            $mimeType = $original['mime_type'];
            $originalFileName = $original['original_filename'];

            return array( 'filename' => $fileName,
                          'original_filename' => $originalFileName,
                          'filepath' => $filePath,
                          'mime_type' => $mimeType );
        }
        return false;
    }

    function onPublish( $contentObjectAttribute, $contentObject, $publishedNodes )
    {
        // The attribute was fetched before another translation of the version moved the file they share
        $handler = $contentObjectAttribute->attribute( 'content' );
        $original = $handler instanceof eZImageAliasHandler ? $handler->imageAlias( 'original' ) : false;
        if ( is_array( $original ) && (string)$original['url'] !== '' && !eZClusterFileHandler::instance( $original['url'] )->exists() )
            self::readStoredImage( $contentObjectAttribute );

        $hasContent = $contentObjectAttribute->hasContent();
        if ( $hasContent )
        {
            /** @var eZImageAliasHandler $imageHandler */
            $imageHandler = $contentObjectAttribute->attribute( 'content' );
            $mainNode = false;
            foreach ( array_keys( $publishedNodes ) as $publishedNodeKey )
            {
                $publishedNode = $publishedNodes[$publishedNodeKey];
                if ( $publishedNode->attribute( 'is_main' ) )
                {
                    $mainNode = $publishedNode;
                    break;
                }
            }
            if ( $mainNode )
            {
                $dirpath = $imageHandler->imagePathByNode( $contentObjectAttribute, $mainNode );
                $oldDirpath = $imageHandler->directoryPath();
                if ( $oldDirpath != $dirpath )
                {
                    $name = $imageHandler->imageNameByNode( $contentObjectAttribute, $mainNode );
                    $imageHandler->updateAliasPath( $dirpath, $name );
                }
            }
            if ( $imageHandler->isStorageRequired() )
            {
                $imageHandler->store( $contentObjectAttribute );
                $contentObjectAttribute->store();
            }
        }
    }

    function fetchClassAttributeHTTPInput( $http, $base, $classAttribute )
    {
        // "Alternative text is required": a checkbox, read only when the form says it shows it (a form
        // without the option, such as another design's, leaves the setting as it is)
        $altTextChanged = false;
        $altTextRequiredName = $base . self::ALT_TEXT_REQUIRED_VARIABLE . $classAttribute->attribute( 'id' );
        if ( $http->hasPostVariable( $altTextRequiredName . '_posted' ) )
        {
            $classAttribute->setAttribute( self::ALT_TEXT_REQUIRED_FIELD, $http->hasPostVariable( $altTextRequiredName ) ? 1 : 0 );
            $altTextChanged = true;
        }

        $filesizeName = $base . self::FILESIZE_VARIABLE . $classAttribute->attribute( 'id' );
        if ( $http->hasPostVariable( $filesizeName ) )
        {
            // Megabytes, a whole number that is not negative (0 is no limit)
            $filesizeValue = $http->postVariable( $filesizeName );
            $filesizeValue = is_scalar( $filesizeValue ) && is_numeric( $filesizeValue ) ? max( 0, (int)$filesizeValue ) : 0;
            $classAttribute->setAttribute( self::FILESIZE_FIELD, $filesizeValue );
            return true;
        }
        return $altTextChanged;
    }

    function customObjectAttributeHTTPAction( $http, $action, $contentObjectAttribute, $parameters )
    {
        $attributeID = $contentObjectAttribute->attribute( 'id' );
        switch ( $action )
        {
            case 'delete_image':
            {
                $this->deleteStoredObjectAttribute( $contentObjectAttribute );
            } break;

            // "Choose an existing image": browse the content tree for an object with an image
            case 'browse_for_image':
            {
                if ( !isset( $parameters['module'] ) || !$parameters['module'] instanceof eZModule )
                    break;
                $browseParameters = array( 'action_name' => 'ExpImageFromObject_' . $attributeID,
                                           'type' => 'ExpImageFromObjectToDataType',
                                           'browse_custom_action' => array( 'name' => 'CustomActionButton[' . $attributeID . '_set_image_from_browse]',
                                                                            'value' => $attributeID ),
                                           'persistent_data' => array( 'HasObjectInput' => 0 ),
                                           'from_page' => $parameters['current-redirection-uri'] );
                $classIdentifiers = expImageCopy::imageClassIdentifiers();
                if ( !empty( $classIdentifiers ) )
                    $browseParameters['class_array'] = $classIdentifiers;
                eZContentBrowse::browse( $browseParameters, $parameters['module'] );
            } break;

            // The object chosen in the browse: its image is copied into this field
            case 'set_image_from_browse':
            {
                if ( $http->hasPostVariable( 'BrowseCancelButton' ) ||
                     !$http->hasPostVariable( 'BrowseActionName' ) ||
                     $http->postVariable( 'BrowseActionName' ) !== 'ExpImageFromObject_' . $attributeID ||
                     !$http->hasPostVariable( 'SelectedObjectIDArray' ) )
                    break;
                $this->copyImageFromObject( $contentObjectAttribute, $http->postVariable( 'SelectedObjectIDArray' ) );
            } break;

            // An object found by the search of the edit form: the button's value is its id
            case 'use_existing_image':
            {
                $buttons = $http->hasPostVariable( 'CustomActionButton' ) ? $http->postVariable( 'CustomActionButton' ) : array();
                $key = $attributeID . '_use_existing_image';
                $this->copyImageFromObject( $contentObjectAttribute, is_array( $buttons ) && isset( $buttons[$key] ) ? $buttons[$key] : false );
            } break;

            // The search of the edit form: the objects with an image whose name has the text
            case 'search_existing_image':
            {
                $base = isset( $parameters['base_name'] ) ? $parameters['base_name'] : 'ContentObjectAttribute';
                $textName = $base . '_data_imagesearch_' . $attributeID;
                $text = $http->hasPostVariable( $textName ) ? $http->postVariable( $textName ) : '';
                $text = is_scalar( $text ) ? trim( (string)$text ) : '';
                $handler = $contentObjectAttribute->attribute( 'content' );
                if ( $handler instanceof eZImageAliasHandler )
                {
                    $handler->setExistingImagePick( array( 'text' => $text,
                                                           'searched' => true,
                                                           'results' => expImageCopy::search( $text ) ) );
                }
            } break;
        }
    }

    /**
     * Copies the image of the object $sourceObjectID into $contentObjectAttribute (expImageCopy) and
     * tells the edit form how it went: the field shows the reason when the copy is refused.
     *
     * @param eZContentObjectAttribute $contentObjectAttribute
     * @param mixed $sourceObjectID as posted
     * @return bool
     */
    protected function copyImageFromObject( $contentObjectAttribute, $sourceObjectID )
    {
        $result = expImageCopy::copyFromObject( $contentObjectAttribute, $sourceObjectID );
        $handler = $contentObjectAttribute->attribute( 'content' );
        if ( $result === true )
        {
            $source = eZContentObject::fetch( (int)expImageCopy::objectIDFromInput( $sourceObjectID ) );
            if ( $handler instanceof eZImageAliasHandler )
                $handler->setExistingImagePick( array( 'copied_from' => $source instanceof eZContentObject ? (string)$source->attribute( 'name' ) : '' ) );
            return true;
        }
        $contentObjectAttribute->setValidationError( $result );
        if ( $handler instanceof eZImageAliasHandler )
            $handler->setExistingImagePick( array( 'error' => $result ) );
        return false;
    }

    /*!
     Will return one of the following items from the original alias.
     - alternative_text - If it's not empty
     - Default paramater in \a $name if it exists
     - original_filename, this is the default fallback.
    */
    function title( $contentObjectAttribute, $name = 'original_filename' )
    {
        $content = $contentObjectAttribute->content();
        // XML without an <ezimage> element has no original alias
        $original = $content ? $content->attribute( 'original' ) : null;
        if ( !is_array( $original ) )
            return '';
        $value = $original['alternative_text'];
        if ( trim( (string)$value ) == '' )
        {
            if ( array_key_exists( $name, $original ) )
                $value = $original[$name];
            else
                $value = $original['original_filename'];
        }

        return $value;
    }

    function hasObjectAttributeContent( $contentObjectAttribute )
    {
        $handler = $contentObjectAttribute->content();
        if ( !$handler )
            return false;
        return $handler->attribute( 'is_valid' );
    }

    /**
     * The edit form's state (expApiFormFieldState): the original image, the alias content.ini [ImageSettings]
     * DefaultEditAlias shows, and the "choose an existing image" pick (its search text, error and source).
     */
    public function apiFormFieldState( eZContentObjectAttribute $attribute )
    {
        $content = $attribute->content();
        $original = $content ? $content->attribute( 'original' ) : null;
        $valid = is_array( $original ) && !empty( $original['is_valid'] );
        $aliasName = (string)eZINI::instance( 'content.ini' )->variable( 'ImageSettings', 'DefaultEditAlias' );
        $alias = null;
        if ( $valid && $content->hasAttribute( $aliasName ) )
        {
            $a = $content->attribute( $aliasName );
            if ( is_array( $a ) && !empty( $a['url'] ) )
                $alias = array( 'name' => $aliasName, 'url' => (string)$a['url'], 'width' => (int)$a['width'], 'height' => (int)$a['height'] );
        }
        $pick = $content && $content->hasAttribute( 'existing_image_pick' ) ? (array)$content->attribute( 'existing_image_pick' ) : array();
        return array( 'isValid' => $valid,
                      'originalFilename' => $valid ? (string)$original['original_filename'] : '',
                      'mimeType' => $valid ? (string)$original['mime_type'] : '',
                      'filesize' => $valid ? (int)$original['filesize'] : 0,
                      'alternativeText' => $content ? (string)$content->attribute( 'alternative_text' ) : '',
                      'editAlias' => $alias,
                      'pick' => array( 'text' => isset( $pick['text'] ) ? (string)$pick['text'] : '',
                                       'error' => isset( $pick['error'] ) ? (string)$pick['error'] : '',
                                       'copiedFrom' => isset( $pick['copied_from'] ) ? (string)$pick['copied_from'] : '' ) );
    }

    function objectAttributeContent( $contentObjectAttribute )
    {
        $imageHandler = new eZImageAliasHandler( $contentObjectAttribute );

        return $imageHandler;
    }

    function metaData( $contentObjectAttribute )
    {
        $content = $contentObjectAttribute->content();
        $original = $content ? $content->attribute( 'original' ) : null;
        $value = is_array( $original ) ? $original['alternative_text'] : '';
        return $value;
    }

    function serializeContentClassAttribute( $classAttribute, $attributeNode, $attributeParametersNode )
    {
        $maxSize = $classAttribute->attribute( self::FILESIZE_FIELD );
        $dom = $attributeParametersNode->ownerDocument;

        $maxSizeNode = $dom->createElement( 'max-size' );
        $maxSizeNode->appendChild( $dom->createTextNode( $maxSize ) );
        $maxSizeNode->setAttribute( 'unit-size', 'mega' );
        $attributeParametersNode->appendChild( $maxSizeNode );
        // Only when on, so a package of a class without the option reads as before
        if ( self::isAltTextRequired( $classAttribute ) )
        {
            $altTextNode = $dom->createElement( 'alternative-text-required' );
            $altTextNode->appendChild( $dom->createTextNode( '1' ) );
            $attributeParametersNode->appendChild( $altTextNode );
        }
    }

    function unserializeContentClassAttribute( $classAttribute, $attributeNode, $attributeParametersNode )
    {
        // A package without <max-size> gets no limit (0), as a new class attribute has
        $sizeNode = $attributeParametersNode->getElementsByTagName( 'max-size' )->item( 0 );
        $maxSize = $sizeNode ? $sizeNode->textContent : 0;
        $classAttribute->setAttribute( self::FILESIZE_FIELD, $maxSize );
        $altTextNode = $attributeParametersNode->getElementsByTagName( 'alternative-text-required' )->item( 0 );
        $classAttribute->setAttribute( self::ALT_TEXT_REQUIRED_FIELD, $altTextNode && trim( $altTextNode->textContent ) === '1' ? 1 : 0 );
    }


    /*!
     \return a DOM representation of the content object attribute
    */
    function serializeContentObjectAttribute( $package, $objectAttribute )
    {
        $node = $this->createContentObjectAttributeDOMNode( $objectAttribute );

        $content = $objectAttribute->content();
        $original = $content ? $content->attribute( 'original' ) : null;
        if ( !is_array( $original ) )
            $original = array( 'url' => false, 'alternative_text' => '' );

        if ( $original['url'] )
        {
            $imageKey = md5( mt_rand() );

            $package->appendSimpleFile( $imageKey, $original['url'] );
            $node->setAttribute( 'image-file-key', $imageKey );
        }

        $node->setAttribute( 'alternative-text', $original['alternative_text'] );

        // The focal point and crop rectangle, only when set (a package without them reads as before)
        if ( $content && $original['url'] )
        {
            $focal = $content->focalPoint();
            if ( $focal !== null )
            {
                $node->setAttribute( 'focal-x', $focal['x'] );
                $node->setAttribute( 'focal-y', $focal['y'] );
            }
            $crop = $content->cropRectangle();
            if ( $crop !== null )
            {
                foreach ( $crop as $key => $value )
                    $node->setAttribute( 'crop-' . $key, $value );
            }
        }

        return $node;
    }

    function unserializeContentObjectAttribute( $package, $objectAttribute, $attributeNode )
    {
        // Remove all existing image data for the case this is a translated attribute,
        // so initial language's image alias will not be removed in 'initializeFromFile'
        $objectAttribute->setAttribute( 'data_text', '' );

        $alternativeText = $attributeNode->getAttribute( 'alternative-text' );
        // Backwards compatibility with older node name
        if ( $alternativeText === false )
            $alternativeText = $attributeNode->getAttribute( 'alternativ-text' );
        $content = $objectAttribute->attribute( 'content' );
        $imageFileKey = $attributeNode->getAttribute( 'image-file-key' );
        if ( $imageFileKey )
        {
            $content->initializeFromFile( $package->simpleFilePath( $imageFileKey ), $alternativeText );
            $focal = $attributeNode->hasAttribute( 'focal-x' ) ?
                array( 'x' => $attributeNode->getAttribute( 'focal-x' ), 'y' => $attributeNode->getAttribute( 'focal-y' ) ) : null;
            $crop = $attributeNode->hasAttribute( 'crop-width' ) ?
                array( 'x' => $attributeNode->getAttribute( 'crop-x' ), 'y' => $attributeNode->getAttribute( 'crop-y' ),
                       'width' => $attributeNode->getAttribute( 'crop-width' ), 'height' => $attributeNode->getAttribute( 'crop-height' ) ) : null;
            if ( $focal !== null || $crop !== null )
            {
                $content->setFocalPoint( $focal, $crop );
            }
        }
        else
        {
            $content->setAttribute( 'alternative_text', $alternativeText );
        }
        $content->store( $objectAttribute );
    }

    /*!
     \return string representation of an contentobjectattribute data for simplified export

    */
    function toString( $objectAttribute )
    {
        $content = $objectAttribute->content();
        $original = $content ? $content->attribute( 'original' ) : null;
        $alternativeText = $content ? $content->attribute( 'alternative_text' ) : '';
        return ( is_array( $original ) ? $original['url'] : '' ) . '|' . $alternativeText;
    }

    /**
     * "path|alternative text" or just "path", as toString() gives it. The path
     * must be a file inside the installation, its var directory or the
     * temporary directory (no "..", other absolute paths, URLs or stream
     * wrappers) and an image by its content; otherwise nothing changes and
     * false is returned. An empty path keeps the image and sets the text only.
     */
    function fromString( $objectAttribute, $string )
    {
        $string = is_scalar( $string ) ? (string)$string : '';
        $delimiterPos = strpos( $string, '|' );
        $path = $delimiterPos === false ? $string : substr( $string, 0, $delimiterPos );
        $alternativeText = $delimiterPos === false ? null : substr( $string, $delimiterPos + 1 );

        if ( $path !== '' )
        {
            if ( !self::isImportablePath( $path ) )
            {
                eZDebug::writeError( "The image file is not a file inside the installation, its var or temporary directory: $path", __METHOD__ );
                return false;
            }
            $imageError = self::imageFileError( $path );
            if ( $imageError !== false )
            {
                eZDebug::writeError( "The file is not an image that can be stored: $path", __METHOD__ );
                return false;
            }
        }

        /** @var eZImageAliasHandler $content */
        $content = $objectAttribute->attribute( 'content' );
        if ( $path !== '' )
        {
            $content->initializeFromFile( $path, '' );
        }
        if ( $alternativeText !== null )
        {
            $content->setAttribute( 'alternative_text', $alternativeText );
        }
        $content->store( $objectAttribute );
        return true;
    }

    function supportsBatchInitializeObjectAttribute()
    {
        return true;
    }

    /**
     * Iterates over images referenced in data_text, and adds eZImageFile references
     * @param eZContentObjectAttribute $objectAttribute
     */
    function postStore( $objectAttribute )
    {
        $objectAttributeId = $objectAttribute->attribute( "id" );

        // Empty or broken XML references no files, and is no warning
        $dataText = $objectAttribute->attribute( "data_text" );
        if ( !is_string( $dataText ) || trim( $dataText ) === '' )
            return;
        $useErrors = libxml_use_internal_errors( true );
        $doc = simplexml_load_string( $dataText );
        libxml_clear_errors();
        libxml_use_internal_errors( $useErrors );
        if ( $doc === false )
            return;

        // Creates ezimagefile entries
        foreach ( $doc->xpath( "//*/@url" ) as $url )
        {
            $url = (string)$url;

            if ( $url === "" )
                continue;

            eZImageFile::appendFilepath( $objectAttributeId, $url, true );
        }
    }

    /// \privatesection
    /// The file extension blacklist validator
    private $FileExtensionBlackListValidator;
}

eZDataType::register( eZImageType::DATA_TYPE_STRING, "eZImageType" );

?>
