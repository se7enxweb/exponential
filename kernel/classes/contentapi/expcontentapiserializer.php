<?php
/**
 * Writes content, locations and pages of the content REST API as plain arrays, in the shapes the OpenAPI document
 * (expContentApiOpenApi) describes: ContentBase fields, the class's fields under "fields" (keyed by attribute
 * identifier), Location, and a page with total, cursor and links.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApiSerializer
{
    /** @var expContentApiContext */
    protected $context;

    /** @var expContentApiFieldMapper */
    protected $mapper;

    /**
     * @param expContentApiContext $context
     */
    public function __construct( expContentApiContext $context )
    {
        $this->context = $context;
        $this->mapper = new expContentApiFieldMapper( $context );
    }

    /**
     * @param expGraphQLContent $content
     * @return array a Content value (one of the class schemas)
     */
    public function content( expGraphQLContent $content )
    {
        $this->context->addTags( $content->cacheTags() );
        $content->primeUrl();
        $location = $content->location();
        $main = $content->mainLocation();
        $class = $this->context->repository->catalogue()->classByIdentifier( (string)$content->classIdentifier() );
        $fields = array();
        $identifiers = array();
        foreach ( $class !== null ? $class['attributes'] : array() as $attribute )
            $identifiers[] = (string)$attribute['identifier'];
        foreach ( $class !== null ? $class['attributes'] : array() as $attribute )
        {
            // graphql.ini AnonymousHiddenDatatypeList[] (an e-mail address by default): null for an anonymous request
            // a retired field (removed from the class, expContentApiRetiredFields) reads null, or the empty value of a type
            // without null, until it leaves the contract
            $fields[(string)$attribute['identifier']] = !empty( $attribute['retired'] )
                ? expContentApiRetiredFields::emptySchemaValue( $this->mapper->schema( $attribute ) )
                : ( !$this->context->signedIn && !expGraphQLClassCatalogue::isAnonymousReadable( $attribute )
                ? null : $this->mapper->value( $attribute, $content->attribute( $attribute['identifier'] ) ) );
            // the structured form beside it (eztags: field_tags, the list of tags)
            if ( empty( $attribute['retired'] ) && expContentApiFieldMapper::companions( $attribute, $identifiers ) )
            {
                $hidden = !$this->context->signedIn && !expGraphQLClassCatalogue::isAnonymousReadable( $attribute );
                foreach ( $this->mapper->companionValues( $attribute, $hidden ? null : $content->attribute( $attribute['identifier'] ), $identifiers ) as $name => $value )
                    $fields[$name] = $value;
            }
        }
        $owner = $content->ownerId();
        $section = $content->sectionId();
        return array( 'id' => (int)$content->id(),
                      'remoteId' => (string)$content->remoteId(),
                      'classIdentifier' => (string)$content->classIdentifier(),
                      'className' => (string)$content->className(),
                      'name' => (string)$content->name(),
                      'language' => (string)$content->language(),
                      'languages' => array_values( array_map( 'strval', (array)$content->languages() ) ),
                      'mainLanguage' => (string)$content->mainLanguage(),
                      'published' => expGraphQLTypes::isoDate( $content->published() ),
                      'modified' => expGraphQLTypes::isoDate( $content->modified() ),
                      'ownerId' => $owner !== null ? (int)$owner : null,
                      'sectionId' => $section !== null ? (int)$section : null,
                      'mainLocationId' => $main ? (int)$main->id() : null,
                      'url' => $location ? $this->context->siteUrl( (string)$location->urlAlias() ) : null,
                      'location' => $location ? $this->location( $location ) : null,
                      'href' => $this->context->href( 'content/' . (int)$content->id() ),
                      'fields' => (object)$fields );
    }

    /**
     * @param expGraphQLLocation $location
     * @return array a Location value
     */
    public function location( expGraphQLLocation $location )
    {
        $this->context->addTags( $location->cacheTags() );
        $id = (int)$location->id();
        return array( 'id' => $id,
                      'remoteId' => $location->remoteId() !== null ? (string)$location->remoteId() : null,
                      'parentId' => $location->parentId() !== null ? (int)$location->parentId() : null,
                      'contentId' => (int)$location->contentId(),
                      'depth' => (int)$location->depth(),
                      'pathString' => (string)$location->pathString(),
                      'priority' => (int)$location->priority(),
                      'hidden' => (bool)$location->hidden(),
                      'invisible' => (bool)$location->invisible(),
                      'urlAlias' => $location->urlAlias() !== null ? (string)$location->urlAlias() : null,
                      'href' => $this->context->href( 'locations/' . $id ),
                      'childrenHref' => $this->context->href( 'locations/' . $id . '/children' ) );
    }

    /**
     * @param array $items the values of the page
     * @param int $total how many there are
     * @param int $limit
     * @param int $offset
     * @param string $path the API path of the list (locations/2/children)
     * @param array $query the other query parameters of the list, kept in the links
     * @return array a page
     */
    public function page( array $items, $total, $limit, $offset, $path, array $query = array() )
    {
        unset( $query['offset'], $query['cursor'], $query['limit'] );
        $link = function ( $offset ) use ( $path, $query, $limit ) {
            return $this->context->href( $path ) . '?' . http_build_query( $query + array( 'limit' => $limit, 'offset' => $offset ), '', '&', PHP_QUERY_RFC3986 );
        };
        $more = $offset + count( $items ) < $total;
        $last = $offset + count( $items ) - 1;
        return array( 'items' => array_values( $items ),
                      'total' => (int)$total,
                      'limit' => (int)$limit,
                      'offset' => (int)$offset,
                      'nextCursor' => $more && $items ? expGraphQLConnection::encodeCursor( $last ) : null,
                      'links' => array( 'self' => $link( $offset ),
                                        'next' => $more ? $link( $offset + count( $items ) ) : null,
                                        'prev' => $offset > 0 ? $link( max( 0, $offset - $limit ) ) : null ) );
    }
}

?>
