<?php
/**
 * File containing the eZURL class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZURL ezurl.php
  \ingroup eZDatatype
  \brief A class which handles central storage of urls

  URLs can be stored using eZURL. When registering URL's
  to eZURL you will get a URL ID which is used to identify
  URLs.

*/

class eZURL extends eZPersistentObject
{
    public $URL;
    public $IsValid;
    public $OriginalURLMD5;
    public $LastChecked;

    static function definition()
    {
        static $definition = array( 'fields' => array( 'id' => array( 'name' => 'ID',
                                                        'datatype' => 'integer',
                                                        'default' => 0,
                                                        'required' => true ),
                                         'url' => array( 'name' => 'URL',
                                                         'datatype' => 'string',
                                                         'default' => '',
                                                         'required' => true ),
                                         'original_url_md5' => array( 'name' => 'OriginalURLMD5',
                                                                      'datatype' => 'string',
                                                                      'default' => '',
                                                                      'required' => true ),
                                         'is_valid' => array( 'name' => 'IsValid',
                                                              'datatype' => 'integer',
                                                              'default' => 0,
                                                              'required' => true ),
                                         'last_checked' => array( 'name' => 'LastChecked',
                                                                  'datatype' => 'integer',
                                                                  'default' => 0,
                                                                  'required' => true ),
                                         'created' => array( 'name' => 'Created',
                                                             'datatype' => 'integer',
                                                             'default' => 0,
                                                             'required' => true ),
                                         'modified' => array( 'name' => 'Modified',
                                                              'datatype' => 'integer',
                                                              'default' => 0,
                                                              'required' => true ) ),
                      'keys' => array( 'id' ),
                      'increment_key' => 'id',
                      'class_name' => 'eZURL',
                      'name' => 'ezurl' );
        return $definition;
    }

    static function create( $url )
    {
        $dateTime = time();
        $row = array(
            'id' => null,
            'url' => $url,
            'original_url_md5' => md5( $url ),
            'is_valid' => true,
            'last_checked' => 0,
            'created' => $dateTime,
            'modified' => $dateTime );
        return new eZURL( $row );
    }

    /*!
     \static
     Removes the URL with ID \a $urlID.
    */
    static function removeByID( $urlID )
    {
        eZPersistentObject::removeObject( eZURL::definition(),
                                          array( 'id' => $urlID ) );
        expRequestObjectCache::clear();
    }

    /**
     * Removes those of the given addresses that no link row names any more.
     *
     * Not transaction safe: call it inside the transaction that removed the link rows.
     *
     * @param int[] $urlIDList ids of the addresses to examine
     * @return void
     */
    static function removeUnlinked( array $urlIDList )
    {
        $ids = array();
        foreach ( $urlIDList as $urlID )
        {
            if ( (int)$urlID > 0 )
            {
                $ids[(int)$urlID] = (int)$urlID;
            }
        }

        foreach ( array_chunk( array_values( $ids ), 500 ) as $chunk )
        {
            $rows = eZPersistentObject::rowsOrFalse( function () use ( $chunk )
            {
                return eZPersistentObject::fetchObjectList( eZURLObjectLink::definition(),
                                                            array( 'url_id' ),
                                                            array( 'url_id' => array( $chunk ) ),
                                                            null, null, false );
            } );
            // not read: any of them may be in use
            if ( $rows === false )
                continue;
            $linked = array();
            foreach ( $rows as $row )
            {
                $linked[(int)$row['url_id']] = true;
            }
            foreach ( $chunk as $urlID )
            {
                if ( !isset( $linked[$urlID] ) )
                {
                    self::removeByID( $urlID );
                }
            }
        }
    }

    /**
     * Registers an URL to the URL database and returns the URL id.
     * If URL is already present, the method will check the checksum and update the URL if needed
     * @param string $url
     * @return int
     */
    static function registerURL( $url )
    {
        $urlID = null;
        // Exact match only. fetchByUrl() compares with the collation of the column (utf8mb4_general_ci:
        // case and accents are ignored, ß equals s), and the branch below then overwrote the row it found with the new
        // spelling, re-pointing every other link stored with that url_id. Measured on a real site: the
        // ezoe round trip saved lessons linking .../wiki/Present_perfect, and the link .../wiki/Present_Perfect
        // (another wiki page) of 26 lessons pointed there afterwards. A different spelling now gets its own row,
        // so the branch below that updates a mismatch no longer runs.
        $urlObject = self::fetchExactByUrl( $url );

        if ( !$urlObject instanceof eZURL )
        {
            // store URL
            $urlObject = self::create( $url );
            $urlObject->store();
            $urlID = $urlObject->attribute( 'id' );
        }
        else
        {
            // fetchExactByUrl() returns only a byte-identical row, so this no longer runs; kept so a
            // merge with upstream stays small (upstream updated a row found with another spelling here)
            if ( $urlObject->attribute( 'url' ) !== $url )
            {
                $urlObject->setAttribute( 'url', $url );
                $urlObject->setAttribute( 'original_url_md5', md5( $url ) );
                $urlObject->setAttribute( 'modified', time() );
                $urlObject->store( array( 'url', 'original_url_md5', 'modified' ) );
            }

            $urlID = $urlObject->attribute( 'id' );
        }

        return $urlID;
    }

    /*!
     \static
     Registers an array of URLs to the URL database. A hash of array( url -> id )
     is returned.
    */
    static function registerURLArray( $urlArray )
    {
        $db = eZDB::instance();

        foreach( $urlArray as $key => $url )
        {
            $urlArrayTmp[$key] = $db->escapeString( $url );
        }
        // Fetch the already existing URL's
        $inURLSQL = implode( '\', \'', $urlArrayTmp );
        $checkURLQuery = "SELECT id, url FROM ezurl WHERE url IN ( '$inURLSQL' )";
        $urlRowArray = $db->arrayQuery( $checkURLQuery );

        $registeredURLArray = array();
        foreach ( $urlRowArray as $urlRow )
        {
            $registeredURLArray[$urlRow['url']] = $urlRow['id'];
        }

        // Check for URL's which are not registered, and register them
        foreach ( $urlArray as $url )
        {
            if ( !isset( $registeredURLArray[$url] ) )
            {
                $url = eZURL::create( $url );
                $url->store();
                $urlID = $url->attribute( 'id' );
                $urlText = $url->attribute('url' );
                $registeredURLArray[$urlText] = $urlID;
            }
        }

        return $registeredURLArray;
    }

    /*!
     \static
     Updates the is_valid field of urls passed in \a $id.
     \param $id Can either be an array with ids or just one id value.
    */
    static function setIsValid( $id, $isValid )
    {
        $dateTime = time();
        $isValid = (int) $isValid;
        eZPersistentObject::updateObjectList( array( 'definition' => eZURL::definition(),
                                                     'update_fields' => array( 'is_valid' => $isValid,
                                                                               'modified' => $dateTime ),
                                                     'conditions' => array( 'id' => $id ) ) );
        expRequestObjectCache::clear();
    }

    /*!
     Sets the modification date to \a $dateTime or the current
     date if it's \c false.
    */
    function setModified( $dateTime = false )
    {
        if ( $dateTime === false )
        {
            $dateTime = time();
        }
        $this->Modified = $dateTime;
    }

    /*!
     Sets the last checked date to \a $dateTime or the current
     date if it's \c false.
    */
    static function setLastChecked( $id, $dateTime = false )
    {
        if ( $dateTime === false )
        {
            $dateTime = time();
        }
        eZPersistentObject::updateObjectList( array( 'definition' => eZURL::definition(),
                                                     'update_fields' => array( 'last_checked' => $dateTime ),
                                                     'conditions' => array( 'id' => $id ) ) );
    }

    /*!
     \return the url object for id \a $id.
    */
    static function fetch( $id, $asObject = true )
    {
        if ( !is_numeric( $id ) )
            return eZPersistentObject::fetchObject( eZURL::definition(),
                                                    null, array( 'id' => $id ),
                                                    $asObject );
        $rows = self::fetchRowsByIDList( array( (int)$id ) );
        if ( !isset( $rows[(int)$id] ) )
            return null;
        return $asObject ? new eZURL( $rows[(int)$id] ) : $rows[(int)$id];
    }

    /**
     * The rows of ezurl with the given ids, id => row, read once per request (expRequestObjectCache): a page with
     * the same links in several places, or one link checked as an object, a URL and an XML text link, reads each row
     * once. Ids without a row are missing from the result.
     *
     * @param int[] $idList
     * @return array
     */
    static function fetchRowsByIDList( array $idList )
    {
        $result = array();
        $missing = array();
        $cache = expRequestObjectCache::enabledFor( eZURL::definition() );
        foreach ( $idList as $id )
        {
            $id = (int)$id;
            if ( $id <= 0 || isset( $result[$id] ) || isset( $missing[$id] ) )
                continue;
            $row = $cache ? expRequestObjectCache::get( 'url', $id, $found ) : null;
            if ( !$cache )
                $found = false;
            if ( $found )
            {
                if ( is_array( $row ) )
                    $result[$id] = $row;
            }
            else
                $missing[$id] = $id;
        }
        if ( $missing )
        {
            $read = array();
            foreach ( array_chunk( array_values( $missing ), 500 ) as $chunk )
            {
                $rows = eZPersistentObject::fetchObjectList( eZURL::definition(), null,
                                                             array( 'id' => count( $chunk ) === 1 ? $chunk[0] : array( $chunk ) ),
                                                             null, null, false );
                if ( !is_array( $rows ) )
                    return $result + $read;
                foreach ( $rows as $row )
                    $read[(int)$row['id']] = $row;
            }
            foreach ( $missing as $id )
            {
                // an id without a row is kept as null: it is not asked for again either
                if ( $cache )
                    expRequestObjectCache::set( 'url', $id, isset( $read[$id] ) ? $read[$id] : null );
                if ( isset( $read[$id] ) )
                    $result[$id] = $read[$id];
            }
        }
        return $result;
    }

    /*!
     \return the number of registered URLs.
    */
    static function fetchListCount( $parameters = array() )
    {
        return eZURL::handleList( $parameters, true );
    }

    /*!
     \return all registered URLs.
    */
    static function fetchList( $parameters = array() )
    {
        return eZURL::handleList( $parameters, false );
    }

    /**
     * The row whose url is exactly $url (byte for byte, whatever the collation of the column), or null.
     *
     * Looked up through the indexed url column, which compares with its collation (utf8mb4_general_ci: case and
     * accents are ignored, ß equals s), so it returns every spelling the collation holds equal; pickExact() keeps
     * the byte-identical one. original_url_md5 is not used: it has no index, and it goes stale when an address is
     * edited in the URL admin or comes from a package.
     *
     * @param string $url
     * @return eZURL|null
     */
    public static function fetchExactByUrl( $url )
    {
        $rows = parent::fetchObjectList( self::definition(), null, array( 'url' => $url ), array( 'id' => 'asc' ), null, true );
        $row = self::pickExact( is_array( $rows ) ? $rows : array(), $url );
        return $row instanceof eZURL ? $row : null;
    }

    /**
     * The first of $rows whose url is byte-identical to $url. $rows are eZURL objects or rows as arrays
     * with an 'url' key, in the order they should be preferred (lowest id first). No database: the guard of
     * fetchExactByUrl() and registerURL() without a test database (eZURLExactPickTest).
     *
     * @param array $rows
     * @param string $url
     * @return eZURL|array|null
     */
    public static function pickExact( array $rows, $url )
    {
        foreach ( $rows as $row )
        {
            $candidate = $row instanceof eZURL ? $row->attribute( 'url' ) : ( is_array( $row ) && isset( $row['url'] ) ? $row['url'] : null );
            if ( $candidate !== null && (string)$candidate === (string)$url )
                return $row;
        }
        return null;
    }

    /**
     * Fetches an URL object from an url string
     * @param string $url
     * @param bool $asObject
     * @return eZURL|null
     */
    public static function fetchByUrl( $url, $asObject = true )
    {
        return parent::fetchObject( self::definition(),
                                    null, array( 'url' => $url ),
                                    $asObject );
    }

    /**
     * The LIKE pattern of an address search: the text between two %, its own %, _ and the escape character !
     * escaped with !, so they match only themselves. Used with ESCAPE '!', which every SQL engine takes.
     *
     * @param string $search
     * @return string
     */
    static function searchLikePattern( $search )
    {
        return '%' . strtr( (string)$search, array( '!' => '!!', '%' => '!%', '_' => '!_' ) ) . '%';
    }

    /**
     * The ORDER BY of a listing, from the 'sort' parameter of fetchList(): 'address' (A to Z), 'checked' (most
     * recently checked first, never checked last), 'modified' (most recently changed first) or 'id' (oldest
     * first). Anything else gives '', the order the database chooses, which is what a listing has always had.
     * Every order ends with the id, so a page boundary never splits rows that compare equal.
     *
     * @param string|null $sort
     * @return string
     */
    static function listOrderSQL( $sort )
    {
        switch ( $sort )
        {
            case 'address':  return ' ORDER BY ezurl.url ASC, ezurl.id ASC';
            case 'checked':  return ' ORDER BY ezurl.last_checked DESC, ezurl.id ASC';
            case 'modified': return ' ORDER BY ezurl.modified DESC, ezurl.id ASC';
            case 'id':       return ' ORDER BY ezurl.id ASC';
        }
        return '';
    }

    /*!
     \return all registered URLs.

     Parameters: as_object, is_valid (null, true or false), offset, limit, only_published, and since 6.0.15:
     - last_checked: null (any), 'never' (never checked by the link check) or 'checked';
     - search: text the address contains, without regard to case (only with only_published);
     - sort: see listOrderSQL(); null keeps the order the database chooses.
    */
    static function handleList( $parameters = array(), $asCount = false )
    {
        $parameters = array_merge( array( 'as_object' => true,
                                          'is_valid' => null,
                                          'offset' => false,
                                          'limit' => false,
                                          'only_published' => false,
                                          'last_checked' => null,
                                          'search' => null,
                                          'sort' => null ),
                                   $parameters );
        $asObject = $parameters['as_object'];
        $isValid = $parameters['is_valid'];
        $offset = $parameters['offset'];
        $limit = $parameters['limit'];
        $onlyPublished = $parameters['only_published'];
        $lastChecked = in_array( $parameters['last_checked'], array( 'never', 'checked' ), true ) ? $parameters['last_checked'] : null;
        $search = is_string( $parameters['search'] ) && trim( $parameters['search'] ) !== '' ? trim( $parameters['search'] ) : null;
        $sort = $parameters['sort'];
        $limitArray = null;
        if ( !$asCount and $offset !== false and $limit !== false )
            $limitArray = array( 'offset' => $offset,
                                 'length' => $limit );
        $conditions = array();
        if( $isValid === false ) $isValid = 0;
        if ( $isValid !== null )
        {
            $conditions['is_valid'] = $isValid;
        }
        if ( $lastChecked === 'never' )
            $conditions['last_checked'] = 0;
        else if ( $lastChecked === 'checked' )
            $conditions['last_checked'] = array( '>', 0 );
        if ( count( $conditions ) == 0 )
            $conditions = null;

        if ( $onlyPublished )  // Only fetch published urls
        {
            $db = eZDB::instance();
            $conditionQuery = "";
            if ( $isValid !== null )
            {
                $isValid = (int) $isValid;
                $conditionQuery = " AND ezurl.is_valid=$isValid ";
            }
            if ( $lastChecked === 'never' )
                $conditionQuery .= " AND ezurl.last_checked = 0 ";
            else if ( $lastChecked === 'checked' )
                $conditionQuery .= " AND ezurl.last_checked > 0 ";
            if ( $search !== null && $db->databaseName() !== 'mongo' )
                $conditionQuery .= " AND LOWER( ezurl.url ) LIKE LOWER( '" . $db->escapeString( self::searchLikePattern( $search ) ) . "' ) ESCAPE '!' ";
            $cObjAttrVersionColumn = eZPersistentObject::getShortAttributeName( $db, eZURLObjectLink::definition(), 'contentobject_attribute_version' );

            if ( $db->databaseName() === 'mongo' )
            {
                $isValidFilter = ( $isValid !== null ) ? [ 'is_valid' => (int) $isValid ] : [];
                if ( $lastChecked === 'never' )
                    $isValidFilter['last_checked'] = 0;
                else if ( $lastChecked === 'checked' )
                    $isValidFilter['last_checked'] = [ '$gt' => 0 ];
                if ( $search !== null )
                    $isValidFilter['url'] = [ '$regex' => preg_quote( $search ), '$options' => 'i' ];
                $pipeline = [
                    // an object even when empty: an empty PHP array is a BSON array, which $match refuses ("the match
                    // filter must be an expression in an object"), and the list of all links came back empty
                    [ '$match' => (object) $isValidFilter ],
                    [ '$lookup' => [
                        'from'         => 'ezurl_object_link',
                        'localField'   => 'id',
                        'foreignField' => 'url_id',
                        'as'           => '_link',
                    ]],
                    [ '$unwind' => '$_link' ],
                    [ '$lookup' => [
                        'from'         => 'ezcontentobject_attribute',
                        'let'          => [ 'attr_id' => '$_link.contentobject_attribute_id', 'attr_ver' => '$_link.contentobject_attribute_version' ],
                        'pipeline'     => [ [ '$match' => [ '$expr' => [ '$and' => [
                            [ '$eq' => [ '$id', '$$attr_id' ] ],
                            [ '$eq' => [ '$version', '$$attr_ver' ] ],
                        ] ] ] ] ],
                        'as'           => '_attr',
                    ]],
                    [ '$unwind' => '$_attr' ],
                    [ '$lookup' => [
                        'from'         => 'ezcontentobject_version',
                        'let'          => [ 'obj_id' => '$_attr.contentobject_id', 'ver' => '$_attr.version' ],
                        'pipeline'     => [ [ '$match' => [ '$expr' => [ '$and' => [
                            [ '$eq' => [ '$contentobject_id', '$$obj_id' ] ],
                            [ '$eq' => [ '$version', '$$ver' ] ],
                            [ '$eq' => [ '$status', eZContentObjectVersion::STATUS_PUBLISHED ] ],
                        ] ] ] ] ],
                        'as'           => '_ver',
                    ]],
                    [ '$unwind' => '$_ver' ],
                    [ '$group'  => [ '_id' => '$id',
                        'url'           => [ '$first' => '$url' ],
                        'original_url_md5' => [ '$first' => '$original_url_md5' ],
                        'is_valid'      => [ '$first' => '$is_valid' ],
                        'last_checked'  => [ '$first' => '$last_checked' ],
                        'last_modified' => [ '$first' => '$last_modified' ],
                        'created'       => [ '$first' => '$created' ],
                        'modified'      => [ '$first' => '$modified' ],
                    ]],
                    [ '$project' => [ '_id' => 0, 'id' => '$_id',
                        'url' => 1, 'original_url_md5' => 1, 'is_valid' => 1,
                        'last_checked' => 1, 'last_modified' => 1, 'created' => 1, 'modified' => 1,
                    ]],
                ];
                $mongoSorts = array( 'address'  => [ 'url' => 1, 'id' => 1 ],
                                     'checked'  => [ 'last_checked' => -1, 'id' => 1 ],
                                     'modified' => [ 'modified' => -1, 'id' => 1 ],
                                     'id'       => [ 'id' => 1 ] );
                if ( !$asCount && is_string( $sort ) && isset( $mongoSorts[$sort] ) )
                    $pipeline[] = [ '$sort' => $mongoSorts[$sort] ];
                if ( $asCount )
                {
                    $countPipeline = $pipeline;
                    $countPipeline[] = [ '$count' => 'count' ];
                    $rows = $db->aggregate( 'ezurl', $countPipeline );
                    return !empty( $rows ) ? (int) $rows[0]['count'] : 0;
                }
                else
                {
                    if ( $offset ) $pipeline[] = [ '$skip'  => (int) $offset ];
                    if ( $limit  ) $pipeline[] = [ '$limit' => (int) $limit  ];
                    $urlArray = $db->aggregate( 'ezurl', $pipeline );
                    if ( $asObject )
                    {
                        $urls = array();
                        foreach ( $urlArray as $url ) { $urls[] = new eZURL( $url ); }
                        return $urls;
                    }
                    return $urlArray;
                }
            }
            if ( $asCount )
            {
                // A URL is listed when a published version links to it. The test is an EXISTS subquery driven from ezurl: the
                // same rows as a join of the four tables with DISTINCT, which some databases (SQLite) plan so badly that
                // counting 4 600 URLs took over two minutes.
                $urls = $db->arrayQuery( "SELECT count(*) AS count
                                            FROM ezurl
                                           WHERE EXISTS ( SELECT 1
                                                        FROM ezurl_object_link, ezcontentobject_attribute, ezcontentobject_version
                                                       WHERE ezurl_object_link.url_id                 = ezurl.id
                                                         AND ezcontentobject_attribute.id             = ezurl_object_link.contentobject_attribute_id
                                                         AND ezcontentobject_attribute.version        = ezurl_object_link.$cObjAttrVersionColumn
                                                         AND ezcontentobject_version.contentobject_id = ezcontentobject_attribute.contentobject_id
                                                         AND ezcontentobject_version.version          = ezcontentobject_attribute.version
                                                         AND ezcontentobject_version.status           = " . eZContentObjectVersion::STATUS_PUBLISHED . " )
                                                 $conditionQuery" );
                return $urls[0]['count'];
            }
            else
            {
                $query = "SELECT ezurl.*
                            FROM ezurl
                           WHERE EXISTS ( SELECT 1
                                                        FROM ezurl_object_link, ezcontentobject_attribute, ezcontentobject_version
                                                       WHERE ezurl_object_link.url_id                 = ezurl.id
                                                         AND ezcontentobject_attribute.id             = ezurl_object_link.contentobject_attribute_id
                                                         AND ezcontentobject_attribute.version        = ezurl_object_link.$cObjAttrVersionColumn
                                                         AND ezcontentobject_version.contentobject_id = ezcontentobject_attribute.contentobject_id
                                                         AND ezcontentobject_version.version          = ezcontentobject_attribute.version
                                                         AND ezcontentobject_version.status           = " . eZContentObjectVersion::STATUS_PUBLISHED . " )
                             $conditionQuery" . self::listOrderSQL( $sort );

                if ( !$offset && !$limit )
                {
                    $urlArray = $db->arrayQuery( $query );
                }
                else
                {
                    $urlArray = $db->arrayQuery( $query, array( 'offset' => $offset,
                                                                 'limit'  => $limit ) );
                }
                if ( $asObject )
                {
                    $urls = array();
                    foreach ( $urlArray as $url )
                    {
                        $urls[] = new eZURL( $url );
                    }
                    return $urls;
                }
                else
                    $urls = $urlArray;
                return $urls;
            }
        }
        else
        {
            if ( $asCount )
            {
                $urls = eZPersistentObject::fetchObjectList( eZURL::definition(),
                                                             array(),
                                                             $conditions,
                                                             false,
                                                             null,
                                                             false,
                                                             false,
                                                             array( array( 'operation' => 'count( id )',
                                                                           'name' => 'count' ) ) );
                return $urls[0]['count'];
            }
            else
            {
                $plainSorts = array( 'address'  => array( 'url' => 'asc', 'id' => 'asc' ),
                                     'checked'  => array( 'last_checked' => 'desc', 'id' => 'asc' ),
                                     'modified' => array( 'modified' => 'desc', 'id' => 'asc' ),
                                     'id'       => array( 'id' => 'asc' ) );
                return eZPersistentObject::fetchObjectList( eZURL::definition(),
                                                            null, $conditions,
                                                            is_string( $sort ) && isset( $plainSorts[$sort] ) ? $plainSorts[$sort] : null,
                                                            $limitArray,
                                                            $asObject );
            }
        }
    }

    /*!
     \static
     Returns the URL with the given ID. False is returned if the ID
     does not exits.
    */
    static function url( $id, $onlyValid = false )
    {
        $url = false;

        if ( !is_numeric( $id ) )
        {
            return $url;
        }

        $id = (int) $id;
        // the row of the request cache (fetchRowsByIDList()), read with SELECT * once for every use of the id
        $rows = self::fetchRowsByIDList( array( $id ) );
        $urlArray = isset( $rows[$id] ) ? array( $rows[$id] ) : array();

        if ( count( $urlArray ) == 1 )
        {
            if ( $onlyValid and
                 !$urlArray[0]['is_valid'] )
            {
                 $url = "/url/view/" . $id;
                 return $url;
            }
            $url = $urlArray[0]['url'];
        }
        return $url;
    }

    /*!
     \static
     Returns the URL with the given ID. False is returned if the ID
     does not exits.
    */
    static function urlByMD5( $urlMD5 )
    {
        $db = eZDB::instance();

        $url = false;
        $urlMD5 = $db->escapeString( $urlMD5 );
        $checkURLQuery = "SELECT url FROM ezurl WHERE original_url_md5='$urlMD5'";
        $urlArray = $db->arrayQuery( $checkURLQuery );

        if ( count( $urlArray ) == 1 )
        {
            $url = $urlArray[0]['url'];
        }
        return $url;
    }

    /*!
     \static
     Returns the URL with the given URL. Returns false if the URL does not exist.
     Exact match, as registerURL(): the url column compares with its collation (case and accents ignored), so a
     lookup by it alone found every spelling, and with two of them (registerURL() stores each spelling in a row of
     its own) it returned false and its caller stored yet another row on every save.
    */
    static function urlByURL( $urlText )
    {
        $url = self::fetchExactByUrl( (string)$urlText );
        return $url instanceof eZURL ? $url : false;
    }
}

?>
