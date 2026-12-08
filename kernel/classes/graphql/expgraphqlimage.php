<?php
/**
 * The value of an image field (the type Image): the image in an alias of image.ini, made by the kernel's image
 * system when it is first asked for, as on the site.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLImage
{
    /** @var eZContentObjectAttribute */
    protected $attribute;

    /** @var expGraphQLContext */
    protected $context;

    /** @var array alias => array|null, the aliases read for this value */
    protected $aliases = array();

    /**
     * @param eZContentObjectAttribute $attribute
     * @param expGraphQLContext $context
     */
    public function __construct( eZContentObjectAttribute $attribute, expGraphQLContext $context )
    {
        $this->attribute = $attribute;
        $this->context = $context;
    }

    /**
     * @param string $alias
     * @return array|null url, width, height, mimeType of the image in the alias; null when it cannot be made
     */
    public function alias( $alias )
    {
        $alias = (string)$alias;
        if ( !array_key_exists( $alias, $this->aliases ) )
        {
            if ( !eZImageManager::factory()->hasAlias( $alias ) )
                throw new expGraphQLError( expGraphQLMessage::tr( 'There is no image alias %alias (image.ini [AliasSettings] AliasList[]).', array( '%alias' => $alias ) ),
                                           expGraphQLError::BAD_USER_INPUT );
            $handler = $this->attribute->content();
            $data = is_object( $handler ) ? $handler->imageAlias( $alias ) : null;
            $this->aliases[$alias] = is_array( $data ) && !empty( $data['url'] )
                ? array( 'alias' => $alias,
                         'url' => $this->context->absoluteUrl( eZSys::wwwDir() . '/' . ltrim( (string)$data['url'], '/' ) ),
                         'width' => isset( $data['width'] ) ? (int)$data['width'] : null,
                         'height' => isset( $data['height'] ) ? (int)$data['height'] : null,
                         'mimeType' => isset( $data['mime_type'] ) ? (string)$data['mime_type'] : null )
                : null;
        }
        return $this->aliases[$alias];
    }

    /**
     * @param string $alias
     * @param string $key url, width, height or mimeType
     * @return mixed
     */
    public function value( $alias, $key )
    {
        $data = $this->alias( $alias );
        return $data === null ? null : $data[$key];
    }

    /** @return string|null */
    public function alternativeText()
    {
        $handler = $this->attribute->content();
        return is_object( $handler ) ? (string)$handler->attribute( 'alternative_text' ) : null;
    }

    /**
     * The editor's focal point in whole percent of what an alias shows, as the media design writes it into
     * data-focal-x and data-focal-y: of the crop rectangle for an alias, of the whole image for original.
     *
     * @param string $alias
     * @return array|null x, y; null without a focal point
     */
    public function focalPoint( $alias = 'original' )
    {
        $handler = $this->attribute->content();
        if ( !is_object( $handler ) || !method_exists( $handler, 'focalPoint' ) )
            return null;
        $crop = method_exists( $handler, 'cropRectangle' ) ? $handler->cropRectangle() : null;
        return self::focalPercent( $handler->focalPoint(), $crop, (string)$alias );
    }

    /**
     * @param array|null $focal x, y: fractions of the original
     * @param array|null $crop x, y, width, height: fractions of the original, or null (the whole image)
     * @param string $alias
     * @return array|null x, y in whole percent, within 0 to 100
     */
    public static function focalPercent( $focal, $crop, $alias )
    {
        if ( !is_array( $focal ) || !isset( $focal['x'], $focal['y'] ) )
            return null;
        $x = (float)$focal['x'];
        $y = (float)$focal['y'];
        if ( ( $alias !== '' ? $alias : 'original' ) !== 'original' && is_array( $crop ) && isset( $crop['x'], $crop['y'], $crop['width'], $crop['height'] )
             && $crop['width'] > 0 && $crop['height'] > 0 )
        {
            $x = ( $x - (float)$crop['x'] ) / (float)$crop['width'];
            $y = ( $y - (float)$crop['y'] ) / (float)$crop['height'];
        }
        return array( 'x' => (int)round( max( 0.0, min( 1.0, $x ) ) * 100 ), 'y' => (int)round( max( 0.0, min( 1.0, $y ) ) * 100 ) );
    }

    /**
     * @param string[] $aliases
     * @return array[] the image in each alias that can be made
     */
    public function variations( array $aliases )
    {
        $variations = array();
        foreach ( array_unique( $aliases ) as $alias )
        {
            $data = $this->alias( $alias );
            if ( $data !== null )
                $variations[] = $data;
        }
        return $variations;
    }
}

?>
