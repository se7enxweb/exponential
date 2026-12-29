<?php
/**
 * File containing the eZURLAliasFilter class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZURLAliasQuery ezurlaliasquery.php
  \brief Handles querying of URL aliases with different filters

  To use this class instantiate it and then fill in the public
  properties with the wanted values. When finished call count()
  and/or fetchAll() to perform the wanted operation. Repeated
  calls will simply return the cached values.

  If you change the properties afterwards call prepare() to reset
  internally cached values.

  Objects of this class can also be sent to the template system
  as a variable and the properties can be accessed directly
  including 'count' for the count() function and 'items' for the
  'fetchAll' function.
*/


/*!
 \todo The hasAttribute, attribute and setAttribute functions can be turned into properties for PHP 5.
 */
class eZURLAliasQuery
{
    /*!
     Array of action values to include, set to null to fetch all kinds.
     e.g. eznode:60
     */
    public $actions;
    /*!
     Array of action types to include, set to null to fetch all kinds.
     e.g. eznode
     */
    public $actionTypes;
    /*!
     Array of action types to exclude, set to null to disable.
     e.g. eznode
     */
    public $actionTypesEx;
    /*!
     If non-null it forces only elements with this parent to be considered.
     */
    public $paren;
    /*!
     If non-null it forces only elements with this text to be considered.
     */
    public $text;
    /*!
     If non-null only elements whose text (the last part of their path) or action contains this text, without
     regard to case, are considered. % and _ match themselves. Since 6.0.15.
     */
    public $search = null;
    /*!
     If non-null only elements that redirect (true) or do not redirect (false) to their destination are
     considered (the alias_redirects column). Since 6.0.15.
     */
    public $redirects = null;
    /*!
     Type of elements to count, use 'name' for only real names for actions, 'alias' for only aliases to the actions or 'all' for real and aliases.
     */
    public $type      = 'alias';
    /*!
     If true languages are filtered, otherwise all languages are fetched.
     */
    public $languages = true;
    /*!
     The offset to start the fetch.
     \note It only applies to fetchAll()
     */
    public $offset    = 0;
    /*!
     The max limit of the fetch.
     \note It only applies to fetchAll()
     */
    public $limit     = 15;
    /*!
     The order in which elements are fetched, refers the the DB column of the table.
     \note It only applies to fetchAll()
     */
    public $order     = 'text';

    /*!
     \private
     Cached value of partial query, used for both count() and fetchAll().
     */
    public $query;
    /*!
     \private
     Cached value of the total count.
     */
    public $count;
    /*!
     \private
     Cached value of the fetch items.
     */
    public $items;

    function hasAttribute( $name )
    {
        return $name !== "query" && array_key_exists( $name, get_object_vars( $this ) );
    }

    function attribute( $name )
    {
        switch ( $name )
        {
            case 'count':
            {
                return $this->count();
            } break;
            case 'items':
            {
                return $this->fetchAll();
            } break;
            default:
            {
                return $this->$name;
            } break;
        }
    }

    function setAttribute( $name, $value )
    {
        $this->$name = $value;
        $this->query = null;
        $this->count = null;
        $this->items = null;
    }

    /*!
     Resets all internally cached values. This must be called
     if the properties have been changed after count() or
     fetchAll() has been used.
     */
    function prepare()
    {
        $this->query = null;
        $this->count = null;
        $this->items = null;
    }

    /*!
     Counts the total number of items available using the current
     filters as specified with the properties.
     \note Can also be fetched from templates by using the 'count' property.
     */

    /**
     * @private
     * Builds a MongoDB $match array from current filter properties.
     * Returns false if conditions would match no rows.
     *
     * @param int[] $extraLanguageIDs for exp_urlalias: the ids of the languages
     * @return array|false
     */
    protected function buildMongoMatch( array $extraLanguageIDs = array() )
    {
        $match = [ 'is_original' => 1 ];

        if ( $this->type === 'name' )
            $match['is_alias'] = 0;
        elseif ( $this->type === 'alias' )
            $match['is_alias'] = 1;

        if ( $this->paren !== null )
            $match['parent'] = (int) $this->paren;

        if ( $this->text !== null )
            $match['text_md5'] = md5( $this->text );

        $match = array_merge( $match, self::filterMongoMatch( $this->search, $this->redirects ) );

        if ( $extraLanguageIDs )
            $match['language_id'] = [ '$in' => $extraLanguageIDs ];
        else if ( $this->languages === true )
        {
            $languages = eZContentLanguage::fetchList();
            $langMask  = 0;
            foreach ( $languages as $lang )
                $langMask |= $lang->mask();
            if ( $langMask )
                $match['lang_mask'] = [ '$bitsAnySet' => $langMask ];
        }

        if ( $this->actions !== null )
        {
            if ( count( $this->actions ) == 0 )
                return false;
            $match['action'] = count( $this->actions ) == 1
                ? $this->actions[0]
                : [ '$in' => $this->actions ];
        }

        $actionTypes = $this->actionTypes;
        if ( $this->actionTypesEx !== null )
        {
            $db = eZDB::instance();
            if ( $actionTypes === null )
            {
                $rows = $db->aggregate( $extraLanguageIDs ? expExtraLanguageURLAlias::TABLE : 'ezurlalias_ml', [ [ '$group' => [ '_id' => '$action_type' ] ] ] );
                $actionTypes = array_column( $rows, '_id' );
            }
            $actionTypes = array_values( array_diff( $actionTypes, $this->actionTypesEx ) );
        }
        if ( $actionTypes !== null )
        {
            if ( count( $actionTypes ) == 0 )
                return false;
            $match['action_type'] = count( $actionTypes ) == 1
                ? $actionTypes[0]
                : [ '$in' => $actionTypes ];
        }

        return $match;
    }

    function count()
    {
        if ( $this->count === null )
        {
            $count = $this->countInMasks();
            if ( $extra = $this->extraLanguageIDs() )
                $this->count = (int)$count + $this->countInExtraLanguages( $extra );
            else
                return $count;
        }
        return $this->count;
    }

    /**
     * @return int[] the ids of the languages without a bit whose entries are asked for too
     */
    private function extraLanguageIDs()
    {
        return $this->languages === true ? expExtraLanguageURLAlias::languageIDs() : eZContentLanguage::extraIDs();
    }

    private function countInExtraLanguages( array $languageIDs )
    {
        $isMongo = eZDB::instance()->databaseName() === 'mongo';
        $query = $isMongo ? $this->buildMongoMatch( $languageIDs ) : $this->generateSQL( $languageIDs );
        if ( !$query )
            return 0;
        $rows = expExtraLanguage::rows( expExtraLanguageURLAlias::TABLE, $isMongo ? '' : "SELECT count(*) AS count $query",
                                        $isMongo ? array( array( '$match' => $query ), array( '$count' => 'count' ) ) : array() );
        return $rows ? (int)$rows[0]['count'] : 0;
    }

    /**
     * The entries in languages without a bit follow the others in the list, each part in the order asked for.
     *
     * @param int[] $languageIDs
     * @param int $offset
     * @param int|false $limit
     * @return array
     */
    private function rowsInExtraLanguages( array $languageIDs, $offset, $limit )
    {
        $db = eZDB::instance();
        $order = preg_replace( '/\blang_mask\b/', 'language_id', (string)$this->order );
        if ( $db->databaseName() !== 'mongo' )
        {
            $query = $this->generateSQL( $languageIDs );
            $rows = $query ? $db->arrayQuery( "SELECT * $query ORDER BY $order", array( 'offset' => $offset, 'limit' => $limit ) ) : array();
        }
        else
        {
            $match = $this->buildMongoMatch( $languageIDs );
            $parts = preg_split( '/\s+/', trim( $order ) );
            $pipeline = [ [ '$match' => $match ], [ '$sort' => [ $parts[0] ?: 'id' => strtoupper( $parts[1] ?? '' ) === 'DESC' ? -1 : 1 ] ], [ '$skip' => (int)$offset ] ];
            if ( (int)$limit > 0 )
                $pipeline[] = [ '$limit' => (int)$limit ];
            $rows = $match ? $db->aggregate( expExtraLanguageURLAlias::TABLE, $pipeline ) : array();
        }
        foreach ( is_array( $rows ) ? $rows : array() as $i => $row )
            $rows[$i]['lang_mask'] = 0;
        return is_array( $rows ) ? $rows : array();
    }

    private function countInMasks()
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $match = $this->buildMongoMatch();
            if ( $match === false )
            {
                $this->count = 0;
                return 0;
            }
            $rows = $db->aggregate( 'ezurlalias_ml', [
                [ '$match' => $match ],
                [ '$count' => 'count' ],
            ] );
            $this->count = !empty( $rows ) ? (int) $rows[0]['count'] : 0;
            return $this->count;
        }

        if ( $this->query === null )
        {
            $this->query = $this->generateSQL();
        }
        if ( $this->query === false )
            return 0;
        $query = "SELECT count(*) AS count {$this->query}";
        $rows = $db->arrayQuery( $query );
        if ( count( $rows ) == 0 )
            $this->count = 0;
        else
            $this->count = $rows[0]['count'];
        return $this->count;
    }

    /*!
     Fetches the items in the current range (offset/limit) using the current
     filters as specified with the properties.
     \note Can also be fetched from templates by using the 'items' property.
     */
    function fetchAll()
    {
        if ( $this->items !== null )
            return $this->items;

        $extra = $this->extraLanguageIDs();
        if ( !$extra )
            return $this->fetchInMasks();
        $items = $this->fetchInMasks();
        $all = (int)$this->limit <= 0;
        $first = (int)$this->offset;
        // the rows of ezurlalias_ml before this page: they may be more than its items, or fewer
        $inMasks = $this->count;
        $this->count = null;
        $before = (int)$this->countInMasks();
        $this->count = $inMasks;
        $left = $all ? false : (int)$this->limit - max( 0, min( (int)$this->limit, $before - $first ) );
        if ( $all || $left > 0 )
            $items = array_merge( $items, eZURLAliasQuery::makeList( $this->rowsInExtraLanguages( $extra, max( 0, $first - $before ), $left ) ) );
        return $this->items = $items;
    }

    private function fetchInMasks()
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $match = $this->buildMongoMatch();
            if ( $match === false )
            {
                $this->items = [];
                return [];
            }
            // Parse SQL ORDER BY fragment (e.g. "text ASC") into MongoDB sort spec
            $sortField = 'id';
            $sortDir   = 1;
            if ( $this->order )
            {
                $parts = preg_split( '/\s+/', trim( $this->order ) );
                $sortField = $parts[0];
                $sortDir   = ( isset( $parts[1] ) && strtoupper( $parts[1] ) === 'DESC' ) ? -1 : 1;
            }
            $pipeline = [
                [ '$match' => $match ],
                [ '$sort'  => [ $sortField => $sortDir ] ],
                [ '$skip'  => (int) $this->offset ],
            ];
            // limit false (or 0): every item, as the SQL branch reads it; $limit takes no 0
            if ( (int) $this->limit > 0 )
                $pipeline[] = [ '$limit' => (int) $this->limit ];
            $rows = $db->aggregate( 'ezurlalias_ml', $pipeline );
            $this->items = count( $rows ) > 0 ? eZURLAliasQuery::makeList( $rows ) : [];
            return $this->items;
        }

        if ( $this->query === null )
        {
            $this->query = $this->generateSQL();
        }
        if ( $this->query === false )
            return array();
        $query = "SELECT * {$this->query} ORDER BY {$this->order}";
        $params = array( 'offset' => $this->offset,
                         'limit'  => $this->limit );
        $rows = $db->arrayQuery( $query, $params );
        if ( count( $rows ) == 0 )
            $this->items = array();
        else
            $this->items = eZURLAliasQuery::makeList( $rows );
        return $this->items;
    }

    /**
     * Generates the common part of the SQL using the properties as filters and returns it.
     *
     * @param int[] $extraLanguageIDs for exp_urlalias: the ids of the languages
     * @return string|false|null false when no row can match
     */
    protected function generateSQL( array $extraLanguageIDs = array() )
    {
        if ( !in_array( $this->type, array( 'name', 'alias', 'all' ) ) )
        {
            eZDebug::writeError( "Parameter \$type must be one of name, alias or all. The value which was used was '{$this->type}'." );
            return null;
        }

        $db = eZDB::instance();
        $table = $extraLanguageIDs ? expExtraLanguageURLAlias::TABLE : 'ezurlalias_ml';
        if ( $extraLanguageIDs )
        {
            $lists = array();
            foreach ( array_chunk( $extraLanguageIDs, expExtraLanguageFilter::LIST_SIZE ) as $chunk )
                $lists[] = 'language_id IN ( ' . implode( ', ', array_map( 'intval', $chunk ) ) . ' )';
            $conds[] = '( ' . implode( ' OR ', $lists ) . ' )';
        }
        else if ( $this->languages === true )
        {
            $langMask = trim( eZContentLanguage::languagesSQLFilter( 'ezurlalias_ml', 'lang_mask' ) );
            $conds[] = "($langMask)";
        }

        if ( $this->paren !== null )
        {
            $conds[] = "parent = {$this->paren}";
        }

        if ( $this->text !== null )
        {
            $conds[] = "text_md5 = " . $db->md5( "'" . $db->escapeString( $this->text ) . "'" );
        }

        foreach ( self::filterConditionsSQL( $db, $this->search, $this->redirects ) as $condition )
        {
            $conds[] = $condition;
        }

        if ( $this->actions !== null )
        {
            // Check for conditions which will return no rows.
            if ( count( $this->actions ) == 0 )
                return false;

            if ( count( $this->actions ) == 1 )
            {
                $action = $this->actions[0];
                $actionStr = $db->escapeString( $action );
                $conds[] = "action = '$actionStr'";
            }
            else
            {
                $actions = array();
                foreach ( $this->actions as $action )
                {
                    $actions[] = "'" . $db->escapeString( $action ) . "'";
                }
                $conds[] = "action IN (" . join( ", ", $actions ) . ")";
            }
        }
        $actionTypes = null;
        if ( $this->actionTypes !== null )
        {
            $actionTypes = $this->actionTypes;
        }
        if ( $this->actionTypesEx !== null )
        {
            if ( $actionTypes == null )
            {
                if ( $db->databaseName() === 'mongo' )
                {
                    $rows = $db->aggregate( 'ezurlalias_ml', [
                        [ '$group' => [ '_id' => '$action_type' ] ],
                    ] );
                    $actionTypes = array();
                    foreach ( $rows as $row )
                    {
                        $actionTypes[] = $row['_id'];
                    }
                }
                else
                {
                    $rows = $db->arrayQuery( "SELECT DISTINCT action_type FROM $table" );
                    $actionTypes = array();
                    foreach ( $rows as $row )
                    {
                        $actionTypes[] = $row['action_type'];
                    }
                }
            }
            $actionTypes = array_values( array_diff( $actionTypes, $this->actionTypesEx ) );
        }
        if ( $actionTypes !== null )
        {
            // Check for conditions which will return no rows.
            if ( count( $actionTypes ) == 0 )
                return false;

            if ( count( $actionTypes ) == 1 )
            {
                $action = $actionTypes[0];
                $actionStr = $db->escapeString( $action );
                $conds[] = "action_type = '$actionStr'";
            }
            else
            {
                $actions = array();
                foreach ( $actionTypes as $action )
                {
                    $actions[] = "'" . $db->escapeString( $action ) . "'";
                }
                $conds[] = "action_type IN (" . join( ", ", $actions ) . ")";
            }
        }

        $conds[] = 'is_original = 1';
        if ( $this->type == 'name' )
        {
            $conds[] = 'is_alias = 0';
        }
        else if ( $this->type == 'alias' )
        {
            $conds[] = 'is_alias = 1';
        }
        else // 'all'
        {
        }

        return "FROM $table WHERE " . join( " AND ", $conds );
    }

    /**
     * The LIKE pattern of a search: the text between two %, its own %, _ and the escape character ! escaped with
     * !, so they match only themselves. Used with ESCAPE '!', which every SQL engine takes.
     *
     * @param string $search
     * @return string
     */
    static public function searchLikePattern( $search )
    {
        return '%' . strtr( (string)$search, array( '!' => '!!', '%' => '!%', '_' => '!_' ) ) . '%';
    }

    /**
     * The SQL conditions of the search and redirects filters (see the properties of the same names).
     *
     * @param eZDBInterface $db
     * @param string|null $search
     * @param bool|null $redirects
     * @return string[]
     */
    static public function filterConditionsSQL( $db, $search, $redirects )
    {
        $conditions = array();
        if ( is_string( $search ) && $search !== '' )
        {
            $pattern = $db->escapeString( self::searchLikePattern( $search ) );
            $conditions[] = "( LOWER( text ) LIKE LOWER( '$pattern' ) ESCAPE '!' OR LOWER( action ) LIKE LOWER( '$pattern' ) ESCAPE '!' )";
        }
        if ( $redirects !== null )
        {
            $conditions[] = 'alias_redirects = ' . ( $redirects ? 1 : 0 );
        }
        return $conditions;
    }

    /**
     * The MongoDB $match fields of the search and redirects filters.
     *
     * @param string|null $search
     * @param bool|null $redirects
     * @return array
     */
    static public function filterMongoMatch( $search, $redirects )
    {
        $match = array();
        if ( is_string( $search ) && $search !== '' )
        {
            $regex = array( '$regex' => preg_quote( $search ), '$options' => 'i' );
            $match['$or'] = array( array( 'text' => $regex ), array( 'action' => $regex ) );
        }
        if ( $redirects !== null )
        {
            $match['alias_redirects'] = $redirects ? 1 : 0;
        }
        return $match;
    }

    /*!
     \static
     Takes an array with database data in $row and turns them into eZPathElement objects.
     Entries which have multiple languages will be turned into multiple objects.
     */
    static public function makeList( $rows )
    {
        if ( !is_array( $rows ) || count( $rows ) == 0 )
            return array();
        $list = array();
        $maxNumberOfLanguages = eZContentLanguage::maxCount();
        foreach ( $rows as $row )
        {
            if ( isset( $row['language_id'] ) )
            {
                $list[] = array( 'always_available' => 0 ) + $row;
                continue;
            }
            $row['always_available'] = $row['lang_mask'] % 2;
            $mask = $row['lang_mask'] & ~1;
            for ( $i = 1; $i <= $maxNumberOfLanguages; ++$i )
            {
                $newMask = (1 << $i);
                if ( ($newMask & $mask) > 0 )
                {
                    $row['lang_mask'] = (1 << $i);
                    $list[] = $row;
                }
            }
        }
        $objectList = eZPersistentObject::handleRows( $list, 'eZPathElement', true );
        return $objectList;
    }
}

?>
