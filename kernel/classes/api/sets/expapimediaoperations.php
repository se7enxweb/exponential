<?php
/**
 * The set media (doc/eng-us/headless/media.md): images and files for front ends, on the contract.
 *
 *   GET /api/content/v1/media/aliases                          mediaAliases    the image aliases: sizes, filters, formats
 *   GET /api/content/v1/media/images/{contentId}/{attribute}   mediaImage      an image field: aliases, srcset, focal point
 *   GET /api/content/v1/media/files/{contentId}/{attribute}    mediaMetadata   an image or file field: size, type, EXIF
 *                                                                              without position, PDF pages
 *   POST /api/content/v1/media/images/{contentId}/{attribute}/focal-point            mediaFocalPointSet  (a draft of the requester)
 *   POST /api/content/v1/media/uploads                          mediaUploadSign    a signed upload address for a file field of
 *                                                                              a draft of the requester
 *   PUT  /api/content/v1/media/uploads/{uploadId}/file?expires=&signature=        the file itself (no key: the signature)
 *   GET  /api/content/v1/media/uploads/{uploadId}               mediaUploadStatus  received, refused (with the reason) ...
 *   POST /api/content/v1/media/uploads/{uploadId}/commit        mediaUploadCommit  the checked file into the draft's field
 *
 * Alias addresses are the ones the site itself links (signed on-demand addresses where image.ini [AliasSettings]
 * AliasGeneration=on-demand); WebP and AVIF are negotiated on the same address by the browser's Accept header where
 * [AliasSettings] Negotiate=enabled, so a srcset needs no address per format. A field is answered only when the
 * requester may read its content and the contract shows its class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiMediaOperations implements expApiOperationProvider
{
    /** The EXIF tags media.metadata gives: never a position (GPS*), a serial number or the owner. */
    const EXIF_TAGS = array( 'Make', 'Model', 'LensModel', 'DateTimeOriginal', 'ExposureTime', 'FNumber', 'ISOSpeedRatings', 'FocalLength', 'Orientation', 'Software' );

    /** The datatypes of a file field media.metadata reads. */
    const FILE_TYPES = array( 'ezimage', 'ezbinaryfile', 'ezmedia' );

    public function set()
    {
        return 'media';
    }

    public function description()
    {
        return 'Images and files for front ends: the alias catalogue, srcset and focal point of an image, file metadata.';
    }

    public function version()
    {
        return '2';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $point = array( 'type' => 'number', 'minimum' => 0, 'maximum' => 1 );
        return array(
            'MediaAlias' => array( 'type' => 'object', 'required' => array( 'name', 'maxWidth', 'maxHeight', 'filters' ),
                                   'properties' => array( 'name' => $string,
                                                          'maxWidth' => $nullableInt + array( 'description' => 'From the geometry filter; null when the alias has none.' ),
                                                          'maxHeight' => $nullableInt,
                                                          'filters' => array( 'type' => 'array', 'items' => $string ) ) ),
            'MediaAliases' => array( 'type' => 'object', 'required' => array( 'generation', 'negotiate', 'formats', 'aliases' ),
                                     'properties' => array(
                                         'generation' => array( 'type' => 'string', 'enum' => array( 'render', 'on-demand' ) ),
                                         'negotiate' => array( 'type' => 'boolean', 'description' => 'WebP/AVIF are answered on the same address by Accept.' ),
                                         'formats' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => array( 'webp', 'avif' ) ),
                                                             'description' => 'The formats the server can write here.' ),
                                         'aliases' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/MediaAlias' ) ),
                                     ) ),
            'MediaVariation' => array( 'type' => 'object', 'required' => array( 'alias', 'url', 'width', 'height', 'mimeType' ),
                                       'properties' => array( 'alias' => $string, 'url' => $string, 'width' => $nullableInt, 'height' => $nullableInt,
                                                              'mimeType' => $nullableString ) ),
            'MediaFocalPoint' => array( 'type' => 'object', 'required' => array( 'x', 'y' ), 'description' => 'Fractions of the original, from the top left.',
                                        'properties' => array( 'x' => $point, 'y' => $point ) ),
            'MediaCrop' => array( 'type' => 'object', 'required' => array( 'x', 'y', 'width', 'height' ),
                                  'properties' => array( 'x' => $point, 'y' => $point, 'width' => $point, 'height' => $point ) ),
            'MediaFocalPointResult' => array( 'type' => 'object', 'required' => array( 'contentId', 'attribute', 'version', 'focalPoint', 'crop' ),
                                              'properties' => array( 'contentId' => array( 'type' => 'integer' ), 'attribute' => $string, 'version' => array( 'type' => 'integer' ),
                                                                     'focalPoint' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MediaFocalPoint' ), array( 'type' => 'null' ) ) ),
                                                                     'crop' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MediaCrop' ), array( 'type' => 'null' ) ) ) ) ),
            'MediaImage' => array( 'type' => 'object',
                                   'required' => array( 'contentId', 'attribute', 'alternativeText', 'original', 'variations', 'srcset', 'focalPoint', 'crop', 'formats' ),
                                   'properties' => array(
                                       'contentId' => array( 'type' => 'integer' ), 'attribute' => $string,
                                       'alternativeText' => $string,
                                       'original' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MediaVariation' ), array( 'type' => 'null' ) ) ),
                                       'variations' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/MediaVariation' ) ),
                                       'srcset' => array( 'type' => 'string', 'description' => 'The variations as an HTML srcset with width descriptors, narrowest first.' ),
                                       'focalPoint' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MediaFocalPoint' ), array( 'type' => 'null' ) ) ),
                                       'crop' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MediaCrop' ), array( 'type' => 'null' ) ) ),
                                       'formats' => array( 'type' => 'array', 'items' => $string, 'description' => 'Formats negotiated on these addresses (Accept).' ),
                                   ) ),
            'MediaExifEntry' => array( 'type' => 'object', 'required' => array( 'tag', 'value' ),
                                       'properties' => array( 'tag' => $string, 'value' => $string ) ),
            'MediaMetadata' => array( 'type' => 'object', 'required' => array( 'contentId', 'attribute', 'datatype', 'fileName', 'mimeType', 'size', 'width', 'height', 'pageCount', 'exif' ),
                                      'properties' => array(
                                          'contentId' => array( 'type' => 'integer' ), 'attribute' => $string, 'datatype' => $string,
                                          'fileName' => $nullableString, 'mimeType' => $nullableString,
                                          'size' => $nullableInt + array( 'description' => 'Bytes.' ),
                                          'width' => $nullableInt, 'height' => $nullableInt,
                                          'pageCount' => $nullableInt + array( 'description' => 'Pages of a PDF; null otherwise or when unknown.' ),
                                          'exif' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/MediaExifEntry' ),
                                                           'description' => 'A fixed subset of EXIF (camera, exposure, date); never a position or serial number.' ),
                                      ) ),
            'MediaUploadSigned' => array( 'type' => 'object', 'required' => array( 'upload', 'url', 'method', 'headers', 'maxBytes' ),
                                          'properties' => array(
                                              'upload' => array( '$ref' => '#/components/schemas/MediaUpload' ),
                                              'url' => array( 'type' => 'string', 'description' => 'Send the file as the body of a PUT to this address, without a key, before upload.expires.' ),
                                              'method' => array( 'type' => 'string', 'enum' => array( 'PUT' ) ),
                                              'headers' => array( 'type' => 'object', 'additionalProperties' => array( 'type' => 'string' ),
                                                                  'description' => 'The headers to send with the file.' ),
                                              'maxBytes' => array( 'type' => 'integer', 'description' => 'The most bytes the address takes.' ) ) ),
            'MediaUpload' => array( 'type' => 'object',
                                    'required' => array( 'uploadId', 'state', 'contentId', 'version', 'attribute', 'language', 'name', 'type', 'size', 'bytes', 'sha256', 'reason', 'expires' ),
                                    'properties' => array(
                                        'uploadId' => $string,
                                        'state' => array( 'type' => 'string', 'enum' => array( 'signed', 'received', 'refused', 'committed' ) ),
                                        'contentId' => array( 'type' => 'integer' ), 'version' => array( 'type' => 'integer' ),
                                        'attribute' => $string, 'language' => $string,
                                        'name' => array( 'type' => 'string', 'description' => 'The file name, without a path.' ),
                                        'type' => array( 'type' => 'string', 'description' => 'The MIME type the client named.' ),
                                        'size' => array( 'type' => 'integer', 'description' => 'The most bytes the upload was signed for.' ),
                                        'bytes' => $nullableInt + array( 'description' => 'The bytes received; null before.' ),
                                        'sha256' => $nullableString,
                                        'reason' => $nullableString + array( 'description' => 'Why the file was refused (UploadCheckList[], MaxUploadSize).' ),
                                        'expires' => $string ) ),
        );
    }

    public function operations()
    {
        $field = array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'contentId', 'attribute' ), 'properties' => array(
            'contentId' => array( 'type' => 'integer', 'minimum' => 1 ),
            'attribute' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]+$' ),
            'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$' ),
        ) );
        $image = $field;
        $image['properties']['aliases'] = array( 'type' => 'array', 'items' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]+$' ),
                                                 'description' => 'The aliases to answer (default: every alias of AliasList[]).' );
        return array(
            array( 'id' => 'media.aliases', 'http' => array( 'GET', '/aliases' ), 'summary' => 'The image aliases of the site: sizes, filters and the formats it negotiates.',
                   'input' => array( 'type' => 'object', 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/MediaAliases' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'aliases' ) ),
            array( 'id' => 'media.image', 'http' => array( 'GET', '/images/{contentId}/{attribute}' ),
                   'summary' => 'An image field: its variations, a srcset, the focal point and crop, the alternative text.',
                   'input' => $image, 'output' => array( '$ref' => '#/components/schemas/MediaImage' ), 'policy' => 'public',
                   'handler' => array( __CLASS__, 'image' ) ),
            array( 'id' => 'media.metadata', 'http' => array( 'GET', '/files/{contentId}/{attribute}' ),
                   'summary' => 'An image or file field: name, type, size, dimensions, PDF pages and EXIF without position.',
                   'input' => $field, 'output' => array( '$ref' => '#/components/schemas/MediaMetadata' ), 'policy' => 'public',
                   'handler' => array( __CLASS__, 'metadata' ) ),
            array( 'id' => 'media.focalPoint.set', 'kind' => 'mutation', 'http' => array( 'POST', '/images/{contentId}/{attribute}/focal-point' ),
                   'summary' => 'Sets (or removes, with null) the focal point and the crop rectangle of an image field in a draft of the requester.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'contentId', 'attribute', 'version', 'focalPoint' ), 'properties' => array(
                       'contentId' => array( 'type' => 'integer', 'minimum' => 1 ),
                       'attribute' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]{1,50}$' ),
                       'version' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'A draft (editorialDraftsCreate); publishing it publishes the focal point.' ),
                       'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$', 'description' => 'Default: the draft\'s initial language.' ),
                       'focalPoint' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MediaFocalPoint' ), array( 'type' => 'null' ) ) ),
                       'crop' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/MediaCrop' ), array( 'type' => 'null' ) ) ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/MediaFocalPointResult' ), 'policy' => array( 'content', 'edit' ), 'internal' => true,
                   'handler' => array( __CLASS__, 'setFocalPoint' ) ),
            array( 'id' => 'media.upload.sign', 'kind' => 'mutation', 'http' => array( 'POST', '/uploads' ),
                   'summary' => 'A short-lived signed address to send one file to, for a file field of a draft of the requester.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'contentId', 'version', 'attribute', 'name', 'size' ), 'properties' => array(
                       'contentId' => array( 'type' => 'integer', 'minimum' => 1 ),
                       'version' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'A draft of the requester (editorialDraftsCreate).' ),
                       'attribute' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]{1,50}$', 'description' => 'An image, file or media field.' ),
                       'language' => array( 'type' => 'string', 'pattern' => '^[a-z]{3}-[A-Z]{2}$', 'description' => 'Default: the draft\'s initial language.' ),
                       'name' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 255, 'description' => 'The file name (no path is kept).' ),
                       'type' => array( 'type' => 'string', 'maxLength' => 100, 'pattern' => '^[a-zA-Z0-9.+-]+/[a-zA-Z0-9.+-]+$' ),
                       'size' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'The size of the file in bytes: the address takes no more.' ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/MediaUploadSigned' ), 'policy' => array( 'content', 'edit' ), 'internal' => true,
                   'handler' => array( __CLASS__, 'signUpload' ) ),
            array( 'id' => 'media.upload.status', 'http' => array( 'GET', '/uploads/{uploadId}' ), 'summary' => 'An upload of the requester: received, refused with the reason, committed.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'uploadId' ),
                                     'properties' => array( 'uploadId' => array( 'type' => 'string', 'pattern' => '^[0-9a-f]{32}$' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/MediaUpload' ), 'policy' => array( 'content', 'edit' ), 'internal' => true,
                   'handler' => array( __CLASS__, 'uploadStatus' ) ),
            array( 'id' => 'media.upload.commit', 'kind' => 'mutation', 'http' => array( 'POST', '/uploads/{uploadId}/commit' ),
                   'summary' => 'Writes a received and checked upload into its field of the draft (the draft is not published).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'uploadId' ), 'properties' => array(
                       'uploadId' => array( 'type' => 'string', 'pattern' => '^[0-9a-f]{32}$' ),
                       'text' => array( 'type' => 'string', 'maxLength' => 255, 'description' => 'The alternative text (image) or the file name shown (file).' ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/MediaUpload' ), 'policy' => array( 'content', 'edit' ), 'internal' => true,
                   'handler' => array( __CLASS__, 'commitUpload' ) ),
        );
    }

    // ------------------------------------------------------------------ media.aliases

    public static function aliases( array $input, expApiOperationCall $call )
    {
        $ini = eZINI::instance( 'image.ini' );
        $definitions = array();
        foreach ( (array)$ini->variable( 'AliasSettings', 'AliasList' ) as $name )
        {
            $name = trim( (string)$name );
            if ( $name === '' )
                continue;
            $definitions[$name] = $ini->hasVariable( $name, 'Filters' ) ? (array)$ini->variable( $name, 'Filters' ) : array();
        }
        $generation = $ini->hasVariable( 'AliasSettings', 'AliasGeneration' ) ? (string)$ini->variable( 'AliasSettings', 'AliasGeneration' ) : 'render';
        $negotiate = $ini->hasVariable( 'AliasSettings', 'Negotiate' ) && $ini->variable( 'AliasSettings', 'Negotiate' ) === 'enabled';
        $call->addTags( array( 'exp-image-aliases' ) );
        return array( 'generation' => $generation === 'on-demand' ? 'on-demand' : 'render', 'negotiate' => $negotiate,
                      'formats' => self::formats(), 'aliases' => self::aliasCatalogue( $definitions ) );
    }

    /**
     * @return string[] the formats a converter here can write (webp, avif)
     */
    public static function formats()
    {
        $formats = array();
        foreach ( array_keys( expImageFormatConverter::FORMATS ) as $format )
        {
            if ( expImageFormatConverter::canWrite( $format ) )
                $formats[] = $format;
        }
        return $formats;
    }

    /**
     * @param array $definitions alias name => its Filters[]
     * @return array[] MediaAlias, in AliasList order; the largest box of the geometry filters as maxWidth/maxHeight
     */
    public static function aliasCatalogue( array $definitions )
    {
        $out = array();
        foreach ( $definitions as $name => $filters )
        {
            $filters = array_values( array_filter( array_map( 'strval', (array)$filters ), 'strlen' ) );
            $width = null;
            $height = null;
            foreach ( $filters as $filter )
            {
                if ( preg_match( '/^geometry\/[a-z]+=(\d*)\s*;?\s*(\d*)/i', $filter, $match ) )
                {
                    if ( $match[1] !== '' )
                        $width = max( (int)$width, (int)$match[1] );
                    if ( $match[2] !== '' )
                        $height = max( (int)$height, (int)$match[2] );
                }
            }
            $out[] = array( 'name' => (string)$name, 'maxWidth' => $width, 'maxHeight' => $height, 'filters' => $filters );
        }
        return $out;
    }

    // ------------------------------------------------------------------ media.image

    public static function image( array $input, expApiOperationCall $call )
    {
        $attribute = self::field( $input, $call, array( 'ezimage' ) );
        $handler = $attribute->content();
        $manager = eZImageManager::factory();
        $names = !empty( $input['aliases'] ) ? array_values( array_unique( (array)$input['aliases'] ) )
                                             : array_values( array_filter( array_map( 'trim', (array)eZINI::instance( 'image.ini' )->variable( 'AliasSettings', 'AliasList' ) ), 'strlen' ) );
        $variations = array();
        foreach ( $names as $name )
        {
            if ( !$manager->hasAlias( $name ) )
                throw new expApiProblem( 400, "There is no image alias $name (image.ini [AliasSettings] AliasList[]).", 'bad_request' );
            $variation = self::variation( $handler, $name, $call );
            if ( $variation !== null )
                $variations[] = $variation;
        }
        $focal = is_object( $handler ) && method_exists( $handler, 'focalPoint' ) ? $handler->focalPoint() : null;
        $crop = is_object( $handler ) && method_exists( $handler, 'cropRectangle' ) ? $handler->cropRectangle() : null;
        $ini = eZINI::instance( 'image.ini' );
        $negotiate = $ini->hasVariable( 'AliasSettings', 'Negotiate' ) && $ini->variable( 'AliasSettings', 'Negotiate' ) === 'enabled';
        $call->addTags( array( 'exp-content-' . (int)$attribute->attribute( 'contentobject_id' ) ) );
        return array(
            'contentId' => (int)$attribute->attribute( 'contentobject_id' ),
            'attribute' => (string)$attribute->attribute( 'contentclass_attribute_identifier' ),
            'alternativeText' => is_object( $handler ) ? (string)$handler->attribute( 'alternative_text' ) : '',
            'original' => self::variation( $handler, 'original', $call ),
            'variations' => $variations,
            'srcset' => self::srcset( $variations ),
            'focalPoint' => is_array( $focal ) && isset( $focal['x'], $focal['y'] ) ? array( 'x' => (float)$focal['x'], 'y' => (float)$focal['y'] ) : null,
            'crop' => is_array( $crop ) && isset( $crop['x'], $crop['y'], $crop['width'], $crop['height'] )
                ? array( 'x' => (float)$crop['x'], 'y' => (float)$crop['y'], 'width' => (float)$crop['width'], 'height' => (float)$crop['height'] ) : null,
            'formats' => $negotiate ? self::formats() : array(),
        );
    }

    /**
     * @param object|null $handler eZImageAliasHandler
     * @param string $alias
     * @param expApiOperationCall $call
     * @return array|null MediaVariation; null when the alias cannot be made
     */
    protected static function variation( $handler, $alias, expApiOperationCall $call )
    {
        $data = is_object( $handler ) ? $handler->imageAlias( $alias ) : null;
        if ( !is_array( $data ) || empty( $data['url'] ) )
            return null;
        return array( 'alias' => $alias, 'url' => self::absoluteUrl( (string)$data['url'], $call->baseUrl ),
                      'width' => isset( $data['width'] ) && $data['width'] !== '' ? (int)$data['width'] : null,
                      'height' => isset( $data['height'] ) && $data['height'] !== '' ? (int)$data['height'] : null,
                      'mimeType' => isset( $data['mime_type'] ) && $data['mime_type'] !== '' ? (string)$data['mime_type'] : null );
    }

    /**
     * @param string $url a path of the site (var/storage/..., or an on-demand address)
     * @param string $baseUrl scheme and host of the request ('' leaves the path)
     * @return string
     */
    public static function absoluteUrl( $url, $baseUrl )
    {
        if ( preg_match( '#^https?://#i', $url ) )
            return $url;
        $path = rtrim( (string)eZSys::wwwDir(), '/' ) . '/' . ltrim( $url, '/' );
        return rtrim( (string)$baseUrl, '/' ) . $path;
    }

    /**
     * @param array[] $variations MediaVariation
     * @return string "url 300w, url 600w": one address per width, narrowest first; variations without a width left out
     */
    public static function srcset( array $variations )
    {
        $byWidth = array();
        foreach ( $variations as $variation )
        {
            if ( !empty( $variation['width'] ) && !isset( $byWidth[(int)$variation['width']] ) )
                $byWidth[(int)$variation['width']] = str_replace( array( ' ', ',' ), array( '%20', '%2C' ), $variation['url'] ) . ' ' . (int)$variation['width'] . 'w';
        }
        ksort( $byWidth );
        return implode( ', ', $byWidth );
    }

    // ------------------------------------------------------------------ media.metadata

    public static function metadata( array $input, expApiOperationCall $call )
    {
        $attribute = self::field( $input, $call, self::FILE_TYPES );
        $type = (string)$attribute->attribute( 'data_type_string' );
        $answer = array( 'contentId' => (int)$attribute->attribute( 'contentobject_id' ),
                         'attribute' => (string)$attribute->attribute( 'contentclass_attribute_identifier' ),
                         'datatype' => $type, 'fileName' => null, 'mimeType' => null, 'size' => null, 'width' => null, 'height' => null,
                         'pageCount' => null, 'exif' => array() );
        $content = $attribute->content();
        $path = null;
        if ( $type === 'ezimage' )
        {
            $original = is_object( $content ) ? $content->imageAlias( 'original' ) : null;
            if ( is_array( $original ) )
            {
                $answer['fileName'] = isset( $original['original_filename'] ) ? (string)$original['original_filename'] : null;
                $answer['mimeType'] = isset( $original['mime_type'] ) ? (string)$original['mime_type'] : null;
                $answer['size'] = isset( $original['filesize'] ) ? (int)$original['filesize'] : null;
                $answer['width'] = isset( $original['width'] ) ? (int)$original['width'] : null;
                $answer['height'] = isset( $original['height'] ) ? (int)$original['height'] : null;
                $path = isset( $original['full_path'] ) ? (string)$original['full_path'] : ( isset( $original['url'] ) ? (string)$original['url'] : null );
            }
        }
        else if ( is_object( $content ) )
        {
            $answer['fileName'] = (string)$content->attribute( 'original_filename' );
            $answer['mimeType'] = (string)$content->attribute( 'mime_type' );
            $answer['size'] = $content->hasAttribute( 'filesize' ) ? (int)$content->attribute( 'filesize' ) : null;
            $path = $content->hasAttribute( 'filepath' ) ? (string)$content->attribute( 'filepath' ) : null;
            if ( $type === 'ezmedia' )
            {
                $answer['width'] = (int)$content->attribute( 'width' ) ?: null;
                $answer['height'] = (int)$content->attribute( 'height' ) ?: null;
            }
        }
        if ( $path !== null && $path !== '' )
        {
            $file = eZClusterFileHandler::instance( $path );
            if ( $file->exists() )
            {
                if ( empty( $answer['size'] ) )
                    $answer['size'] = (int)$file->size();
                $local = $file->fetchUnique();
                if ( $answer['mimeType'] === 'application/pdf' )
                    $answer['pageCount'] = self::pdfPageCount( (string)@file_get_contents( $local, false, null, 0, 20 * 1024 * 1024 ) );
                if ( in_array( $answer['mimeType'], array( 'image/jpeg', 'image/tiff' ), true ) && function_exists( 'exif_read_data' ) )
                {
                    $exif = @exif_read_data( $local, 'IFD0,EXIF', false );
                    $answer['exif'] = self::exifSubset( is_array( $exif ) ? $exif : array() );
                }
                $file->fileDeleteLocal( $local );
            }
        }
        $call->addTags( array( 'exp-content-' . $answer['contentId'] ) );
        return $answer;
    }

    /**
     * @param array $exif exif_read_data() of IFD0 and EXIF
     * @return array[] MediaExifEntry of EXIF_TAGS only, in that order, values as text
     */
    public static function exifSubset( array $exif )
    {
        $out = array();
        foreach ( self::EXIF_TAGS as $tag )
        {
            if ( !isset( $exif[$tag] ) || is_array( $exif[$tag] ) )
                continue;
            $value = trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string)$exif[$tag] ) );
            if ( $value !== '' && mb_check_encoding( $value, 'UTF-8' ) )
                $out[] = array( 'tag' => $tag, 'value' => mb_substr( $value, 0, 200, 'UTF-8' ) );
        }
        return $out;
    }

    /**
     * @param string $bytes the PDF (or its first 20 MB)
     * @return int|null the pages (/Type /Page objects); null when it is no PDF or none are found
     */
    public static function pdfPageCount( $bytes )
    {
        if ( strncmp( $bytes, '%PDF-', 5 ) !== 0 )
            return null;
        $count = preg_match_all( '#/Type\s*/Page(?![a-zA-Z])#', $bytes );
        return $count > 0 ? $count : null;
    }

    // ------------------------------------------------------------------ the field

    /**
     * @param array $input contentId, attribute, language
     * @param expApiOperationCall $call
     * @param string[] $types the datatypes allowed
     * @return eZContentObjectAttribute
     * @throws expApiProblem 404 when the content, its class or the field is not there for the requester; 400 for a field
     *                       of another datatype
     */
    /**
     * Sets the focal point and crop of an image field in a draft (eZImageAliasHandler::setFocalPoint(): the original is
     * stored again for the draft, the aliases of other versions are never touched).
     */
    public static function setFocalPoint( array $input, expApiOperationCall $call )
    {
        $object = eZContentObject::fetch( (int)$input['contentId'] );
        if ( !$object instanceof eZContentObject || !$object->canRead() )
            throw new expApiProblem( 404, 'There is no content ' . (int)$input['contentId'] . ' this request may read.' );
        $version = $object->version( (int)$input['version'] );
        if ( !$version instanceof eZContentObjectVersion || !$version->canVersionRead() )
            throw new expApiProblem( 404, 'There is no version ' . (int)$input['version'] . ' you may read.' );
        if ( (int)$version->attribute( 'status' ) !== eZContentObjectVersion::STATUS_DRAFT )
            throw new expApiProblem( 409, 'The focal point is set in a draft; version ' . (int)$input['version'] . ' is no draft.', 'not_a_draft' );
        if ( !$object->canEdit() || (int)$version->attribute( 'creator_id' ) !== (int)$call->user->attribute( 'contentobject_id' ) )
            throw new expApiProblem( 403, 'Only the author of the draft who may edit the content sets its focal point.' );
        $language = isset( $input['language'] ) ? (string)$input['language'] : (string)$version->initialLanguageCode();
        $dataMap = $object->fetchDataMap( (int)$input['version'], $language );
        $identifier = (string)$input['attribute'];
        if ( !is_array( $dataMap ) || !isset( $dataMap[$identifier] ) || $dataMap[$identifier]->attribute( 'data_type_string' ) !== 'ezimage' )
            throw new expApiProblem( 404, "The draft has no image field $identifier." );
        $attribute = $dataMap[$identifier];
        $handler = $attribute->content();
        if ( !is_object( $handler ) || !method_exists( $handler, 'setFocalPoint' ) || !$handler->supportsFocalPoint() )
            throw new expApiProblem( 409, 'This image has no stored original, or is an SVG: it takes no focal point.', 'unsupported' );
        $focal = isset( $input['focalPoint'] ) ? $input['focalPoint'] : null;
        $crop = isset( $input['crop'] ) ? $input['crop'] : null;
        $db = eZDB::instance();
        $db->begin();
        if ( !$handler->setFocalPoint( $focal, $crop ) )
        {
            $db->rollback();
            throw new expApiProblem( 422, 'The focal point or the crop rectangle is not valid.', 'invalid' );
        }
        $handler->store( $attribute );
        $attribute->store();
        $db->commit();
        $fresh = $object->fetchDataMap( (int)$input['version'], $language );
        $handler = $fresh[$identifier]->content();
        $focal = $handler->focalPoint();
        $crop = $handler->cropRectangle();
        return array( 'contentId' => (int)$object->attribute( 'id' ), 'attribute' => $identifier, 'version' => (int)$input['version'],
                      'focalPoint' => is_array( $focal ) ? array( 'x' => (float)$focal['x'], 'y' => (float)$focal['y'] ) : null,
                      'crop' => is_array( $crop ) ? array( 'x' => (float)$crop['x'], 'y' => (float)$crop['y'], 'width' => (float)$crop['width'], 'height' => (float)$crop['height'] ) : null );
    }

    // ------------------------------------------------------------------ signed uploads

    /**
     * A file field of a draft of the requester, which the contract shows (the field privacy rule).
     *
     * @return array( eZContentObject, eZContentObjectVersion, string language, eZContentObjectAttribute )
     */
    protected static function draftFileField( $contentId, $versionNumber, $identifier, $language, expApiOperationCall $call )
    {
        $object = eZContentObject::fetch( (int)$contentId );
        if ( !$object instanceof eZContentObject || !$object->canRead() )
            throw new expApiProblem( 404, 'There is no content ' . (int)$contentId . ' this request may read.' );
        $version = $object->version( (int)$versionNumber );
        if ( !$version instanceof eZContentObjectVersion || !$version->canVersionRead() )
            throw new expApiProblem( 404, 'There is no version ' . (int)$versionNumber . ' you may read.' );
        if ( !in_array( (int)$version->attribute( 'status' ), array( eZContentObjectVersion::STATUS_DRAFT, eZContentObjectVersion::STATUS_INTERNAL_DRAFT ), true ) )
            throw new expApiProblem( 409, 'A file is uploaded into a draft; version ' . (int)$versionNumber . ' is no draft.', 'not_a_draft' );
        $language = $language !== null && $language !== '' ? (string)$language : (string)$version->initialLanguageCode();
        if ( (int)$version->attribute( 'creator_id' ) !== (int)$call->user->attribute( 'contentobject_id' ) || !$object->canEdit( false, false, false, $language ) )
            throw new expApiProblem( 403, 'Only the author of the draft who may edit the content uploads into it.' );
        $attribute = null;
        foreach ( (array)$version->contentObjectAttributes( $language ) as $candidate )
        {
            if ( (string)$candidate->attribute( 'contentclass_attribute_identifier' ) === (string)$identifier )
                $attribute = $candidate;
        }
        if ( !$attribute instanceof eZContentObjectAttribute || !$call->showsField( $attribute, (string)$object->attribute( 'class_identifier' ) ) )
            throw new expApiProblem( 404, "The draft has no field $identifier in $language." );
        if ( !in_array( (string)$attribute->attribute( 'data_type_string' ), expGraphQLFieldInput::fileDatatypes(), true ) )
            throw new expApiProblem( 400, "The field $identifier takes no file.", 'bad_request' );
        return array( $object, $version, $language, $attribute );
    }

    /** An upload of the requester, or 404. */
    protected static function ownUpload( $id, expApiOperationCall $call )
    {
        $record = expApiMediaUploads::fetch( (string)$id );
        if ( $record === null || (int)$record['userId'] !== (int)$call->user->attribute( 'contentobject_id' ) || (int)$record['expires'] < time() )
            throw new expApiProblem( 404, 'There is no upload ' . (string)$id . ' of yours.' );
        return $record;
    }

    public static function signUpload( array $input, expApiOperationCall $call )
    {
        list( $object, $version, $language, $attribute ) = self::draftFileField( $input['contentId'], $input['version'], $input['attribute'],
                                                                                 $input['language'] ?? null, $call );
        $max = expGraphQLUpload::maxBytes();
        if ( (int)$input['size'] > $max )
            throw new expApiProblem( 422, 'The file is larger than ' . $max . ' bytes (graphql.ini MaxUploadSize).', 'too_large' );
        expApiMediaUploads::sweep();
        $expires = time() + expApiMediaUploads::ttl();
        $record = array( 'id' => expApiMediaUploads::newId(), 'userId' => (int)$call->user->attribute( 'contentobject_id' ),
                         'objectId' => (int)$object->attribute( 'id' ), 'version' => (int)$version->attribute( 'version' ), 'language' => $language,
                         'attribute' => (string)$input['attribute'], 'name' => expApiMediaUploads::safeName( $input['name'] ),
                         'type' => isset( $input['type'] ) ? strtolower( (string)$input['type'] ) : 'application/octet-stream',
                         'size' => (int)$input['size'], 'state' => expApiMediaUploads::SIGNED, 'expires' => $expires, 'created' => time() );
        if ( !expApiMediaUploads::store( $record ) )
            throw new expApiProblem( 500, 'The upload could not be prepared.' );
        $prefix = rtrim( (string)eZINI::instance( 'rest.ini' )->variable( 'System', 'ApiPrefix' ), '/' );
        return array( 'upload' => expApiMediaUploads::answer( $record ),
                      'url' => $call->baseUrl . $prefix . expContentApi::PATH . '/media/uploads/' . $record['id'] . '/file?expires=' . $expires
                               . '&signature=' . expApiMediaUploads::signature( $record['id'], $expires ),
                      'method' => 'PUT', 'headers' => array( 'Content-Type' => $record['type'] ), 'maxBytes' => (int)$record['size'] );
    }

    public static function uploadStatus( array $input, expApiOperationCall $call )
    {
        return expApiMediaUploads::answer( self::ownUpload( $input['uploadId'], $call ) );
    }

    public static function commitUpload( array $input, expApiOperationCall $call )
    {
        $record = self::ownUpload( $input['uploadId'], $call );
        if ( $record['state'] !== expApiMediaUploads::RECEIVED )
            throw new expApiProblem( 409, 'The upload is ' . $record['state'] . ( $record['state'] === expApiMediaUploads::REFUSED ? ': ' . ( $record['reason'] ?? '' ) : '' )
                                          . '; only a received and checked file is committed.', 'not_received' );
        // the draft and the rights again: they may have changed since the upload was signed
        list( $object, $version, $language, $attribute ) = self::draftFileField( $record['objectId'], $record['version'], $record['attribute'], $record['language'], $call );
        $file = expApiMediaUploads::filePath( $record['id'] );
        if ( !is_file( $file ) || (string)hash_file( 'sha256', $file ) !== (string)$record['sha256'] )
            throw new expApiProblem( 409, 'The file of the upload is gone or changed; sign a new upload.', 'not_received' );
        $dir = eZSys::cacheDirectory() . '/api/uploads/' . bin2hex( random_bytes( 8 ) );
        if ( !is_dir( $dir ) && !@mkdir( $dir, eZDir::dirMode( 0770 ), true ) )
            throw new expApiProblem( 500, 'The upload could not be written.' );
        $path = $dir . '/' . $record['name'];
        try
        {
            if ( !@copy( $file, $path ) )
                throw new expApiProblem( 500, 'The upload could not be written.' );
            $text = isset( $input['text'] ) ? str_replace( '|', ' ', (string)$input['text'] ) : '';
            if ( $text === '' && (string)$attribute->attribute( 'data_type_string' ) === 'ezbinaryfile' )
                $text = (string)$record['name'];
            $db = eZDB::instance();
            $db->begin();
            if ( $attribute->fromString( $path . ( $text !== '' ? '|' . $text : '' ) ) === false )
            {
                $db->rollback();
                throw new expApiProblem( 422, 'The file could not be stored in the field ' . $record['attribute'] . '.', 'invalid' );
            }
            $attribute->store();
            $version->setAttribute( 'modified', time() );
            $version->store();
            $db->commit();
        }
        finally
        {
            @unlink( $path );
            @rmdir( $dir );
        }
        @unlink( $file );
        $record['state'] = expApiMediaUploads::COMMITTED;
        $record['committed'] = time();
        expApiMediaUploads::store( $record );
        $call->addTags( array( 'o' . (int)$record['objectId'] ) );
        return expApiMediaUploads::answer( $record );
    }

    protected static function field( array $input, expApiOperationCall $call, array $types )
    {
        $object = eZContentObject::fetch( (int)$input['contentId'] );
        $catalogue = expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public );
        $class = $object instanceof eZContentObject ? $catalogue->classByIdentifier( (string)$object->attribute( 'class_identifier' ) ) : null;
        if ( $class === null || !$object->attribute( 'status' ) || !$object->canRead() )
            throw new expApiProblem( 404, 'There is no content ' . (int)$input['contentId'] . ' this request may read.' );
        $identifier = (string)$input['attribute'];
        // the fields the contract shows (graphql.ini HiddenFieldList[] and HiddenDatatypeList[] applied)
        $shown = array();
        foreach ( (array)$class['attributes'] as $classAttribute )
            $shown[(string)$classAttribute['identifier']] = true;
        $dataMap = isset( $input['language'] ) ? $object->fetchDataMap( false, (string)$input['language'] ) : $object->dataMap();
        if ( !isset( $shown[$identifier] ) || !is_array( $dataMap ) || !isset( $dataMap[$identifier] ) || !$dataMap[$identifier] instanceof eZContentObjectAttribute )
            throw new expApiProblem( 404, "The content has no field $identifier." );
        $attribute = $dataMap[$identifier];
        if ( !in_array( (string)$attribute->attribute( 'data_type_string' ), $types, true ) )
            throw new expApiProblem( 400, "The field $identifier is no " . implode( ' or ', $types ) . ' field.', 'bad_request' );
        return $attribute;
    }
}

?>
