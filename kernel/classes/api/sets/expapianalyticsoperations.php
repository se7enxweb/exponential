<?php
/**
 * The set analytics (doc/eng-us/headless/analytics-and-audit.md): view counts and publishing activity, on the contract.
 *
 *   GET /api/content/v1/analytics/views/{nodeId}   analyticsViews        the view count of a location
 *   GET /api/content/v1/analytics/popular          analyticsPopular      the most viewed locations of a subtree
 *   GET /api/content/v1/analytics/publishing       analyticsPublishing   content published per day and class
 *
 * The counts are those of the kernel's view counter (ezview_counter, filled by exp:viewcount:update from the web
 * server logs): totals, not per period. All for the new policy function analytics/read, never for a public request;
 * locations in an answer are only those the requester may read, of classes the contract shows.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiAnalyticsOperations implements expApiOperationProvider
{
    /** The longest period analyticsPublishing counts over, in days. */
    const MAX_DAYS = 366;

    public function set()
    {
        return 'analytics';
    }

    public function description()
    {
        return 'View counts of locations, the most viewed content of a subtree, and publishing activity per day and class.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        $item = array( 'type' => 'object', 'required' => array( 'nodeId', 'contentId', 'name', 'classIdentifier', 'urlAlias', 'views' ),
                       'properties' => array( 'nodeId' => $int, 'contentId' => $int, 'name' => $string, 'classIdentifier' => $string,
                                              'urlAlias' => $string, 'views' => $int ) );
        return array(
            'AnalyticsViewCount' => $item,
            'AnalyticsPopular' => array( 'type' => 'object', 'required' => array( 'subtree', 'items' ),
                                         'properties' => array( 'subtree' => $int, 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AnalyticsViewCount' ) ) ) ),
            'AnalyticsDay' => array( 'type' => 'object', 'required' => array( 'date', 'total', 'classes' ),
                                     'properties' => array( 'date' => array( 'type' => 'string', 'description' => 'YYYY-MM-DD (UTC).' ), 'total' => $int,
                                                            'classes' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AnalyticsClassCount' ) ) ) ),
            'AnalyticsClassCount' => array( 'type' => 'object', 'required' => array( 'classIdentifier', 'count' ),
                                            'properties' => array( 'classIdentifier' => $string, 'count' => $int ) ),
            'AnalyticsPublishing' => array( 'type' => 'object', 'required' => array( 'from', 'to', 'total', 'days' ),
                                            'properties' => array( 'from' => $string, 'to' => $string, 'total' => $int,
                                                                   'days' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AnalyticsDay' ),
                                                                                    'description' => 'Every day of the period, also those without publishing.' ) ) ),
        );
    }

    public function operations()
    {
        $policy = array( 'analytics', 'read' );
        $classes = array( 'type' => 'array', 'items' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]+$' ) );
        return array(
            array( 'id' => 'analytics.views', 'http' => array( 'GET', '/views/{nodeId}' ), 'summary' => 'The view count of a location.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ),
                                     'properties' => array( 'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AnalyticsViewCount' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'views' ) ),
            array( 'id' => 'analytics.popular', 'http' => array( 'GET', '/popular' ), 'summary' => 'The most viewed locations of a subtree that the requester may read.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'subtree' => array( 'type' => 'integer', 'minimum' => 1, 'default' => 2 ), 'classes' => $classes,
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 10 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AnalyticsPopular' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'popular' ) ),
            array( 'id' => 'analytics.publishing', 'http' => array( 'GET', '/publishing' ), 'summary' => 'Content published per day and class over a period (up to 366 days).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'from', 'to' ), 'properties' => array(
                       'from' => array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ), 'to' => array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' ),
                       'classes' => $classes ) ),
                   'output' => array( '$ref' => '#/components/schemas/AnalyticsPublishing' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'publishing' ) ),
        );
    }

    /**
     * @return array|null AnalyticsViewCount of a node the requester may read, of a class the contract shows
     */
    protected static function item( $node, $views, expApiOperationCall $call )
    {
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            return null;
        $catalogue = expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public );
        if ( $catalogue->classByIdentifier( (string)$node->attribute( 'class_identifier' ) ) === null )
            return null;
        return array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'contentId' => (int)$node->attribute( 'contentobject_id' ),
                      'name' => (string)$node->attribute( 'name' ), 'classIdentifier' => (string)$node->attribute( 'class_identifier' ),
                      'urlAlias' => '/' . ltrim( (string)$node->urlAlias(), '/' ), 'views' => (int)$views );
    }

    public static function views( array $input, expApiOperationCall $call )
    {
        $counter = eZViewCounter::fetch( (int)$input['nodeId'], false );
        $item = self::item( eZContentObjectTreeNode::fetch( (int)$input['nodeId'] ), is_array( $counter ) ? (int)$counter['count'] : 0, $call );
        if ( $item === null )
            throw new expApiProblem( 404, 'There is no location ' . (int)$input['nodeId'] . ' this request may read.' );
        return $item;
    }

    public static function popular( array $input, expApiOperationCall $call )
    {
        $subtree = isset( $input['subtree'] ) ? (int)$input['subtree'] : 2;
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 10;
        $root = eZContentObjectTreeNode::fetch( $subtree );
        if ( !$root instanceof eZContentObjectTreeNode || !$root->canRead() )
            throw new expApiProblem( 404, "There is no location $subtree this request may read." );
        $db = eZDB::instance();
        $items = array();
        if ( $db->databaseName() !== 'mongo' )
        {
            $path = $db->escapeString( (string)$root->attribute( 'path_string' ) );
            $classFilter = '';
            if ( !empty( $input['classes'] ) )
            {
                $names = array_map( function ( $c ) use ( $db ) { return "'" . $db->escapeString( (string)$c ) . "'"; }, (array)$input['classes'] );
                $classFilter = ' AND t.contentobject_id IN (SELECT o.id FROM ezcontentobject o, ezcontentclass c WHERE o.contentclass_id = c.id AND c.version = 0 AND c.identifier IN ('
                             . implode( ', ', $names ) . '))';
            }
            // read more than asked: locations the requester may not read are left out afterwards
            $rows = $db->arrayQuery( "SELECT v.node_id, v.count FROM ezview_counter v, ezcontentobject_tree t WHERE v.node_id = t.node_id AND t.path_string LIKE '$path%'"
                                     . "$classFilter ORDER BY v.count DESC, v.node_id ASC", array( 'limit' => 5 * $limit, 'offset' => 0 ) );
            foreach ( (array)$rows as $row )
            {
                $item = self::item( eZContentObjectTreeNode::fetch( (int)$row['node_id'] ), (int)$row['count'], $call );
                if ( $item !== null )
                    $items[] = $item;
                if ( count( $items ) >= $limit )
                    break;
            }
        }
        return array( 'subtree' => $subtree, 'items' => $items );
    }

    public static function publishing( array $input, expApiOperationCall $call )
    {
        list( $from, $to ) = self::period( (string)$input['from'], (string)$input['to'] );
        $db = eZDB::instance();
        $classFilter = '';
        if ( !empty( $input['classes'] ) )
            $classFilter = ' AND c.identifier IN (' . implode( ', ', array_map( function ( $c ) use ( $db ) { return "'" . $db->escapeString( (string)$c ) . "'"; }, (array)$input['classes'] ) ) . ')';
        $rows = $db->databaseName() === 'mongo' ? array()
              : (array)$db->arrayQuery( 'SELECT o.published, c.identifier FROM ezcontentobject o, ezcontentclass c WHERE o.contentclass_id = c.id AND c.version = 0 AND o.status = 1'
                                        . ' AND o.published >= ' . (int)$from . ' AND o.published < ' . (int)( $to + 86400 ) . $classFilter );
        return self::perDay( $rows, $from, $to );
    }

    /**
     * @param string $from YYYY-MM-DD
     * @param string $to YYYY-MM-DD, inclusive
     * @return int[] the Unix times (UTC midnight) of both days
     * @throws expApiProblem 400 for a wrong date, a reversed period or one longer than MAX_DAYS
     */
    public static function period( $from, $to )
    {
        $a = DateTime::createFromFormat( '!Y-m-d', $from, new DateTimeZone( 'UTC' ) );
        $b = DateTime::createFromFormat( '!Y-m-d', $to, new DateTimeZone( 'UTC' ) );
        if ( !$a || !$b || $a->format( 'Y-m-d' ) !== $from || $b->format( 'Y-m-d' ) !== $to )
            throw new expApiProblem( 400, 'from and to are dates (YYYY-MM-DD).', 'bad_request' );
        $start = $a->getTimestamp();
        $end = $b->getTimestamp();
        if ( $end < $start || ( $end - $start ) / 86400 + 1 > self::MAX_DAYS )
            throw new expApiProblem( 400, 'The period must run forward and last at most ' . self::MAX_DAYS . ' days.', 'bad_request' );
        return array( $start, $end );
    }

    /**
     * @param array[] $rows published (Unix time), identifier (class)
     * @param int $from UTC midnight of the first day
     * @param int $to UTC midnight of the last day
     * @return array AnalyticsPublishing: every day of the period, classes by count then name
     */
    public static function perDay( array $rows, $from, $to )
    {
        $days = array();
        for ( $t = $from; $t <= $to; $t += 86400 )
            $days[gmdate( 'Y-m-d', $t )] = array();
        $total = 0;
        foreach ( $rows as $row )
        {
            $day = gmdate( 'Y-m-d', (int)$row['published'] );
            if ( !isset( $days[$day] ) )
                continue;
            $class = (string)$row['identifier'];
            $days[$day][$class] = isset( $days[$day][$class] ) ? $days[$day][$class] + 1 : 1;
            $total++;
        }
        $out = array();
        foreach ( $days as $day => $counts )
        {
            uksort( $counts, function ( $a, $b ) use ( $counts ) { return $counts[$b] - $counts[$a] ?: strcmp( $a, $b ); } );
            $classes = array();
            foreach ( $counts as $class => $count )
                $classes[] = array( 'classIdentifier' => (string)$class, 'count' => $count );
            $out[] = array( 'date' => $day, 'total' => array_sum( $counts ), 'classes' => $classes );
        }
        return array( 'from' => gmdate( 'Y-m-d', $from ), 'to' => gmdate( 'Y-m-d', $to ), 'total' => $total, 'days' => $out );
    }
}

?>
