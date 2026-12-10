<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The board model of the editorial dashboard, without the kernel: filters from GET (whitelisted), one board per
 * definition, one column per stage, cards with the fields of the design. Data and the per-card kernel parts come in
 * as callables, so nothing here reads the database. D:add-workflow-review-options/8
 */
class expWorkflowDashboardBoard
{
    /** The stored stage colours, in the order of the editor's SWATCHES (expworkflow_editor.js); the board draws them by class. */
    const SWATCHES = array( '#3b6ea5', '#6a8f3a', '#b5791f', '#a53b3b', '#7a4fa0', '#888888' );

    /** @return int index of a stored stage colour in SWATCHES, -1 for none or a free colour (the kind colour is used then) */
    public static function swatchOf( $color )
    {
        $n = array_search( strtolower( trim( (string) $color ) ), self::SWATCHES, true );
        return $n === false ? -1 : (int) $n;
    }

    /** @return string up to two initials of a name ("Ann Lee" => "AL", "bob" => "B"), as an avatar shows them */
    public static function initials( $name )
    {
        $words = preg_split( '/[\s._-]+/u', trim( (string) $name ), -1, PREG_SPLIT_NO_EMPTY );
        if ( !$words )
            return '';
        $first = mb_substr( $words[0], 0, 1, 'UTF-8' );
        $last = count( $words ) > 1 ? mb_substr( $words[count( $words ) - 1], 0, 1, 'UTF-8' ) : '';
        return mb_strtoupper( $first . $last, 'UTF-8' );
    }

    /**
     * @param array $get $_GET
     * @return array workflow, class, subtree, language (strings), mine, overdue (bool); invalid values are dropped
     */
    public static function filters( array $get )
    {
        $text = static function ( $key, $pattern ) use ( $get )
        {
            $v = isset( $get[$key] ) && is_scalar( $get[$key] ) ? trim( (string) $get[$key] ) : '';
            return preg_match( $pattern, $v ) ? $v : '';
        };
        return array(
            'workflow' => $text( 'workflow', '/^[a-z][a-z0-9_]{0,63}\z/' ),
            'class' => $text( 'class', '/^[A-Za-z][A-Za-z0-9_]{0,99}\z/' ),
            'subtree' => $text( 'subtree', '#^/[0-9/]{1,200}\z#' ),
            'language' => $text( 'language', '/^[a-z]{3}-[A-Z]{2}\z/' ),
            'mine' => !empty( $get['mine'] ),
            'overdue' => !empty( $get['overdue'] ),
        );
    }

    /** @return int 1-based page of a column from GET page[<workflow>][<stage>] */
    public static function pageOf( array $get, $workflow, $stage )
    {
        $v = $get['page'][$workflow][$stage] ?? 1;
        return is_scalar( $v ) ? max( 1, (int) $v ) : 1;
    }

    /**
     * @param array $filters filters()
     * @param array $pages workflow => stage => page
     * @return string query string (urlencoded) that holds the filters, the pages and optionally one page changed
     */
    public static function queryString( array $filters, array $pages, $workflow = '', $stage = '', $page = 1 )
    {
        $query = array_filter( array( 'workflow' => $filters['workflow'], 'class' => $filters['class'], 'subtree' => $filters['subtree'],
                                      'language' => $filters['language'], 'mine' => $filters['mine'] ? 1 : '', 'overdue' => $filters['overdue'] ? 1 : '' ),
            static function ( $v ) { return $v !== '' && $v !== 0; } );
        if ( $workflow !== '' )
            $pages[$workflow][$stage] = (int) $page;
        foreach ( $pages as $wf => $stages )
        {
            foreach ( $stages as $st => $p )
            {
                if ( (int) $p > 1 )
                    $query['page'][$wf][$st] = (int) $p;
            }
        }
        return http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
    }

    /** @return array days, hours, minutes of a duration in seconds */
    public static function duration( $seconds )
    {
        $seconds = max( 0, (int) $seconds );
        return array( 'days' => intdiv( $seconds, 86400 ), 'hours' => intdiv( $seconds % 86400, 3600 ), 'minutes' => intdiv( $seconds % 3600, 60 ) );
    }

    /**
     * @param array[] $definitions identifier, name, stages (array of id, name, kind), one per published definition
     * @param array $filters filters()
     * @param array $pages workflow => stage => page
     * @param callable $fetch callable( array ): array( total, page, pageSize, cards ), the query's page() with the keys
     *                        definition, stage, class, subtree, language, assignee, overdue, page
     * @param callable $transitions callable( card ): array[] id, name, comment, votes, needed, ownVote of the viewer's availableTransitions()
     * @param callable $names callable( int[] userIds ): array userId => name
     * @param int $userId the viewer ("assigned to me")
     * @param callable|null $operationText callable( operation, args ): string for a card's held change
     * @return array[] per board: identifier, name, total, columns (stage, name, kind, swatch, total, page, pages, prev, next
     *                 (query strings or ''), cards)
     */
    public static function build( array $definitions, array $filters, array $pages, callable $fetch, callable $transitions, callable $names, $userId, $now, ?callable $operationText = null )
    {
        $boards = array();
        foreach ( $definitions as $definition )
        {
            $identifier = (string) $definition['identifier'];
            if ( $filters['workflow'] !== '' && $filters['workflow'] !== $identifier )
                continue;
            $columns = array();
            foreach ( $definition['stages'] as $stage )
            {
                $columns[] = self::column( $identifier, $stage, $filters, $pages, $fetch, $transitions, $names, $userId, $now, $operationText );
            }
            $boards[] = array( 'identifier' => $identifier, 'name' => (string) $definition['name'], 'total' => array_sum( array_column( $columns, 'total' ) ),
                               'columns' => $columns );
        }
        return $boards;
    }

    protected static function column( $identifier, array $stage, array $filters, array $pages, callable $fetch, callable $transitions, callable $names, $userId, $now, ?callable $operationText = null )
    {
        $request = array( 'definition' => $identifier, 'stage' => (string) $stage['id'], 'class' => $filters['class'], 'subtree' => $filters['subtree'],
                          'language' => $filters['language'], 'assignee' => $filters['mine'] ? (int) $userId : 0, 'overdue' => $filters['overdue'] );
        $page = max( 1, (int) ( $pages[$identifier][$stage['id']] ?? 1 ) );
        $result = call_user_func( $fetch, $request + array( 'page' => $page ) );
        $size = max( 1, (int) $result['pageSize'] );
        $total = (int) $result['total'];
        $count = max( 1, (int) ceil( $total / $size ) );
        if ( $page > $count )
        {
            $page = $count;
            $result = call_user_func( $fetch, $request + array( 'page' => $page ) );
        }
        $ids = array();
        foreach ( $result['cards'] as $card )
            $ids = array_merge( $ids, array( (int) $card['author_id'] ), array_map( 'intval', $card['assignees'] ) );
        $named = $ids ? call_user_func( $names, array_values( array_unique( $ids ) ) ) : array();
        $cards = array();
        foreach ( $result['cards'] as $card )
            $cards[] = self::card( $card, $transitions, $named, $now, $operationText );
        $link = static function ( $to ) use ( $filters, $pages, $identifier, $stage ) { return self::queryString( $filters, $pages, $identifier, (string) $stage['id'], $to ); };
        return array( 'stage' => (string) $stage['id'], 'name' => (string) ( ( $stage['name'] ?? '' ) !== '' ? $stage['name'] : $stage['id'] ), 'kind' => (string) ( $stage['kind'] ?? '' ),
                      'swatch' => self::swatchOf( $stage['color'] ?? '' ), 'total' => $total, 'page' => $page, 'pages' => $count,
                      'prev' => $page > 1 ? $link( $page - 1 ) : '', 'next' => $page < $count ? $link( $page + 1 ) : '', 'cards' => $cards );
    }

    protected static function card( array $card, callable $transitions, array $named, $now, ?callable $operationText = null )
    {
        $buttons = array();
        $votes = array();
        foreach ( (array) call_user_func( $transitions, $card ) as $t )
        {
            // a transition need not have a name; the content tab shows its id then, and so does the board
            $name = (string) ( ( $t['name'] ?? '' ) !== '' ? $t['name'] : $t['id'] );
            // voted: the viewer's vote in this stage is for this transition; a second one would be refused
            $buttons[] = array( 'id' => (string) $t['id'], 'name' => $name, 'to' => (string) ( $t['to'] ?? '' ), 'needsComment' => ( $t['comment'] ?? 'none' ) === 'required',
                                'voted' => !empty( $t['ownVote'] ) );
            if ( (int) ( $t['needed'] ?? 0 ) > 0 )
                $votes[] = array( 'id' => (string) $t['id'], 'name' => $name, 'votes' => (int) $t['votes'], 'needed' => (int) $t['needed'] );
        }
        $due = (int) $card['next_due'];
        $assignees = array_map( static function ( $id ) use ( $named ) { return (string) ( $named[(int) $id] ?? '' ); }, $card['assignees'] );
        $avatars = array();
        foreach ( $assignees as $person )
        {
            if ( $person !== '' )
                $avatars[] = array( 'name' => $person, 'initials' => self::initials( $person ) );
        }
        // What a drop on a column may fire: every transition the viewer may fire, with its target stage.
        $moves = array();
        foreach ( $buttons as $b )
        {
            if ( !$b['voted'] )
                $moves[] = array( 'id' => $b['id'], 'to' => $b['to'], 'comment' => $b['needsComment'] );
        }
        return array(
            'uuid' => (string) $card['uuid'], 'stage' => (string) $card['stage'], 'modified' => (int) ( $card['modified'] ?? 0 ), 'name' => (string) $card['name'], 'class' => (string) $card['class'],
            // The held change as a sentence, '' for publishing. D:add-workflow-content-change-gates/9
            'operationText' => $operationText ? (string) call_user_func( $operationText, (string) ( $card['operation'] ?? 'publish' ), (array) ( $card['operation_args'] ?? array() ) ) : '',
            'node_id' => (int) $card['node_id'], 'object_id' => (int) ( $card['object_id'] ?? 0 ), 'version' => (int) ( $card['version'] ?? 0 ),
            'language' => (string) ( $card['language'] ?? '' ), 'comments' => (int) ( $card['comments'] ?? 0 ),
            'author' => (string) ( $named[(int) $card['author_id']] ?? '' ),
            'assignees' => $assignees, 'avatars' => $avatars, 'moves' => $moves,
            'inStage' => self::duration( $card['in_stage'] ), 'nextDue' => $due, 'overdue' => $due > 0 && $due < (int) $now,
            'transitions' => $buttons, 'votes' => $votes,
        );
    }
}
