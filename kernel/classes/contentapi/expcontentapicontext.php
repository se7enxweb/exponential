<?php
/**
 * One request of the content REST API: the data layer it reads through (expGraphQLRepository, with the user's
 * policies), the address of the site, the image aliases asked for, and the cache tags of what the answer showed.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApiContext
{
    /** @var expGraphQLRepository */
    public $repository;

    /** @var string scheme and host, '' on the console */
    public $baseUrl;

    /** @var string the address of the API (base URL + /api/content/v1) */
    public $apiUrl;

    /** @var string[] the image aliases an image field lists */
    public $imageAliases;

    /** @var bool the request is signed in (not anonymous, not a public read key): it reads e-mail addresses */
    public $signedIn = true;

    /** @var array tag => true: the cache tags of what the answer showed */
    protected $tags = array();

    /**
     * @param expGraphQLRepository $repository
     * @param string $baseUrl
     * @param string[] $imageAliases
     * @param string $apiPrefix rest.ini [System] ApiPrefix
     */
    public function __construct( expGraphQLRepository $repository, $baseUrl = '', array $imageAliases = array( 'original' ), $apiPrefix = '/api' )
    {
        $this->repository = $repository;
        $this->baseUrl = rtrim( (string)$baseUrl, '/' );
        $this->apiUrl = $this->baseUrl . rtrim( (string)$apiPrefix, '/' ) . expContentApi::PATH;
        $this->imageAliases = $imageAliases ? array_values( array_unique( $imageAliases ) ) : array( 'original' );
    }

    /**
     * @param string[] $tags
     */
    public function addTags( array $tags )
    {
        foreach ( $tags as $tag )
            $this->tags[(string)$tag] = true;
    }

    /**
     * @return string[]
     */
    public function cacheTags()
    {
        return array_keys( $this->tags );
    }

    /**
     * @param string $url a path of the site (content/download/...)
     * @return string its address in this siteaccess
     */
    public function siteUrl( $url )
    {
        $url = '/' . ltrim( (string)$url, '/' );
        eZURI::transformURI( $url, false, 'relative' );
        return $this->absoluteUrl( $url );
    }

    /**
     * @param string $path
     * @return string
     */
    public function absoluteUrl( $path )
    {
        $path = (string)$path;
        if ( preg_match( '#^[a-z][a-z0-9+.-]*://#i', $path ) )
            return $path;
        return $this->baseUrl . '/' . ltrim( $path, '/' );
    }

    /**
     * @param string $path an API path (/content/57)
     * @return string its address
     */
    public function href( $path )
    {
        return $this->apiUrl . '/' . ltrim( (string)$path, '/' );
    }

    /**
     * @param eZContentObjectAttribute $field an image field with content
     * @return array|null an Image value
     */
    public function image( eZContentObjectAttribute $field )
    {
        $handler = $field->content();
        if ( !is_object( $handler ) )
            return null;
        $manager = eZImageManager::factory();
        $variation = function ( $alias ) use ( $handler, $manager, $field ) {
            if ( !$manager->hasAlias( $alias ) )
                return null;
            try
            {
                $data = $handler->imageAlias( $alias );
            }
            catch ( Throwable $e )
            {
                // a broken original (no size, a file the converter cannot read) has no alias: the field stays readable
                eZDebug::writeWarning( 'Image alias ' . $alias . ' of attribute ' . (int)$field->attribute( 'id' ) . ': ' . $e->getMessage(), __METHOD__ );
                return null;
            }
            if ( !is_array( $data ) || empty( $data['url'] ) )
                return null;
            return array( 'alias' => (string)$alias,
                          'url' => $this->absoluteUrl( eZSys::wwwDir() . '/' . ltrim( (string)$data['url'], '/' ) ),
                          'width' => isset( $data['width'] ) ? (int)$data['width'] : null,
                          'height' => isset( $data['height'] ) ? (int)$data['height'] : null,
                          'mimeType' => isset( $data['mime_type'] ) ? (string)$data['mime_type'] : null );
        };
        $original = $variation( 'original' );
        $variations = array();
        foreach ( $this->imageAliases as $alias )
        {
            $one = $alias === 'original' ? $original : $variation( $alias );
            if ( $one !== null )
                $variations[] = $one;
        }
        return array( 'alt' => (string)$handler->attribute( 'alternative_text' ) !== '' ? (string)$handler->attribute( 'alternative_text' ) : null,
                      'url' => $original !== null ? $original['url'] : null,
                      'width' => $original !== null ? $original['width'] : null,
                      'height' => $original !== null ? $original['height'] : null,
                      'mimeType' => $original !== null ? $original['mimeType'] : null,
                      'focalPoint' => method_exists( $handler, 'focalPoint' )
                          ? expGraphQLImage::focalPercent( $handler->focalPoint(), method_exists( $handler, 'cropRectangle' ) ? $handler->cropRectangle() : null, 'original' ) : null,
                      'variations' => $variations );
    }

    /**
     * @param int[] $ids content object ids
     * @param string|false $language
     * @return array[] ContentReference values of those the user may read, in the order asked
     */
    public function references( array $ids, $language )
    {
        $ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
        if ( !$ids )
            return array();
        $found = $this->repository->relatedList( $ids, $language );
        $references = array();
        foreach ( $ids as $id )
        {
            $content = isset( $found[$id] ) ? $found[$id] : null;
            if ( !$content instanceof expGraphQLContent )
                continue;
            $location = $content->mainLocation();
            $this->addTags( array( 'c' . (int)$content->id() ) );
            $references[] = array( 'id' => (int)$content->id(), 'remoteId' => (string)$content->remoteId(),
                                   'classIdentifier' => (string)$content->classIdentifier(), 'name' => (string)$content->name(),
                                   'mainLocationId' => $location ? (int)$location->id() : null,
                                   'url' => $location ? $this->siteUrl( (string)$location->urlAlias() ) : null,
                                   'href' => $this->href( 'content/' . (int)$content->id() ) );
        }
        return $references;
    }
}

?>
