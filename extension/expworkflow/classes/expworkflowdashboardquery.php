<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The data of one dashboard board page: running instances of one definition joined to their content, one SQL
 * statement per page and one COUNT(*) over the same FROM/WHERE, so counts and cards cannot disagree. Reading is
 * decided in the statement (not per row in PHP): content with a main node by the kernel's content/read condition,
 * content never published by its version's creator and the participants of the instance's collaboration item.
 * build() is a pure builder on plain inputs; page() adds the kernel part and the card data.
 *
 * Cards: votes are returned raw per transition (`votes`: transition => count); the n/min of a quorum is assembled
 * from expWorkflowReviewOptions::votesNeeded() by the template/model of task 6.3. D:add-workflow-review-options/8
 */
class expWorkflowDashboardQuery
{
    const PAGE_SIZE = 20;

    /** participant_role of eZCollaborationItemParticipantLink::ROLE_APPROVER */
    const ROLE_APPROVER = 4;

    /**
     * @param array $in definition (identifier, required), stage, class (identifier), subtree (path prefix), language,
     *                  assignee (user id: "assigned to me"), overdue (bool), now, page (1-based), userId (viewer),
     *                  limitations ('*' or the dashboard policies: arrays of Workflow/Class/Section/Subtree values),
     *                  permission (array from, where of createPermissionCheckingSQL() with node alias `tp`, ezcontentobject unaliased)
     * @param callable $escape string => escaped string
     * @return array from, where (without the keyword), select, count (statements)
     */
    public static function build( array $in, callable $escape )
    {
        $q = static function ( $v ) use ( $escape ) { return "'" . $escape( (string) $v ) . "'"; };
        $now = (int) ( $in['now'] ?? time() );
        $userId = (int) ( $in['userId'] ?? 0 );
        $permission = isset( $in['permission'] ) && is_array( $in['permission'] ) ? $in['permission'] : array( 'from' => '', 'where' => ' AND 0 = 1 ' );

        $from = 'expwf_instance i'
            . ' JOIN expwf_definition d ON d.id = i.definition_id'
            . ' JOIN ezcontentobject ON ezcontentobject.id = i.object_id'
            . ' LEFT JOIN ezcontentclass c ON c.id = ezcontentobject.contentclass_id AND c.version = 0'
            . ' JOIN ezcontentobject_version v ON v.contentobject_id = i.object_id AND v.version = i.obj_version'
            . ' LEFT JOIN ezcontentobject_tree t ON t.contentobject_id = ezcontentobject.id AND t.node_id = t.main_node_id'
            ;

        $where = array( "i.status = 'running'", 'd.identifier = ' . $q( $in['definition'] ?? '' ) );
        if ( ( $in['stage'] ?? '' ) !== '' )
            $where[] = 'i.stage = ' . $q( $in['stage'] );
        if ( ( $in['class'] ?? '' ) !== '' )
            $where[] = 'c.identifier = ' . $q( $in['class'] );
        if ( ( $in['subtree'] ?? '' ) !== '' )
            $where[] = self::pathCondition( array( (string) $in['subtree'] ) );
        if ( ( $in['language'] ?? '' ) !== '' )
            $where[] = 'i.language_code = ' . $q( $in['language'] );
        if ( (int) ( $in['assignee'] ?? 0 ) > 0 )
            $where[] = self::participantExists( (int) $in['assignee'], true );
        if ( !empty( $in['overdue'] ) )
            $where[] = "EXISTS ( SELECT 1 FROM expwf_timer tm WHERE tm.instance_id = i.id AND tm.kind = 'fire' AND tm.state = 'pending' AND tm.due < " . $now . ' )';

        $limit = self::limitationCondition( $in['limitations'] ?? '*', $q );
        if ( $limit !== '' )
            $where[] = $limit;

        // Published content: the kernel's read condition; never published: creator and participants. D:add-workflow-review-options/8
        $read = trim( preg_replace( '/^\s*AND\s+/i', '', (string) ( $permission['where'] ?? '' ) ) );
        // The kernel fragment is written for the unaliased ezcontentobject and may hold INNER JOINs (states), so it
        // lives in a subselect on node alias `tp` and cannot drop the unpublished rows.
        $published = 't.node_id IS NOT NULL AND EXISTS ( SELECT 1 FROM ezcontentobject_tree tp' . (string) ( $permission['from'] ?? '' )
            . ' WHERE tp.node_id = t.node_id' . ( $read !== '' ? ' AND ( ' . $read . ' )' : '' ) . ' )';
        $unpublished = 't.node_id IS NULL AND ( v.creator_id = ' . $userId . ' OR ' . self::participantExists( $userId, false ) . ' )';
        $where[] = '( ( ' . $published . ' ) OR ( ' . $unpublished . ' ) )';

        $whereSql = implode( ' AND ', $where );
        $page = max( 1, (int) ( $in['page'] ?? 1 ) );
        $select = 'SELECT i.id, i.uuid, i.stage, i.entered, i.modified, i.object_id, i.obj_version, i.language_code, i.collab_id, i.operation, i.operation_args,'
            // The name of the version in the workflow, not of the published one ("Article (v3)" while v4 is in review).
            . ' COALESCE( ( SELECT MAX( n.name ) FROM ezcontentobject_name n WHERE n.contentobject_id = i.object_id AND n.content_version = i.obj_version'
            . ' AND n.content_translation = i.language_code ), ezcontentobject.name ) AS name,'
            . ' ezcontentobject.contentclass_id, c.identifier AS class_identifier, v.creator_id AS author_id, t.node_id,'
            . " ( SELECT MIN( tm.due ) FROM expwf_timer tm WHERE tm.instance_id = i.id AND tm.kind = 'fire' AND tm.state = 'pending' ) AS next_due"
            . ' FROM ' . $from . ' WHERE ' . $whereSql . ' ORDER BY i.entered ASC, i.id ASC'
            . ' LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . ( ( $page - 1 ) * self::PAGE_SIZE );
        $count = 'SELECT COUNT(*) AS n FROM ' . $from . ' WHERE ' . $whereSql;
        return array( 'from' => $from, 'where' => $whereSql, 'select' => $select, 'count' => $count );
    }

    /** A participant link on the instance's collab item; $approver restricts to the approver role. */
    protected static function participantExists( $userId, $approver )
    {
        return 'EXISTS ( SELECT 1 FROM ezcollab_item_participant_link p WHERE p.collaboration_id = i.collab_id AND p.participant_id = ' . (int) $userId
            . ( $approver ? ' AND p.participant_role = ' . self::ROLE_APPROVER : '' ) . ' )';
    }

    /** Path prefixes of main nodes; only digits and slashes are allowed, anything else matches nothing. */
    protected static function pathCondition( array $paths )
    {
        $parts = array();
        foreach ( $paths as $path )
        {
            if ( !preg_match( '#^/[0-9/]*\z#', $path ) )
                continue;
            $parts[] = "t.path_string LIKE '" . rtrim( $path, '/' ) . "/%'";
        }
        return $parts ? '( ' . implode( ' OR ', $parts ) . ' )' : '0 = 1';
    }

    /**
     * Whether the dashboard limitations let a user see the board of this definition: a policy without a Workflow
     * limitation allows all, '*' allows all. Keeps the board list and the card query in step. D:add-workflow-review-options/8
     */
    public static function allowsWorkflow( $limitations, $identifier )
    {
        if ( $limitations === '*' )
            return true;
        foreach ( (array) $limitations as $policy )
        {
            $policy = (array) $policy;
            if ( !array_key_exists( 'Workflow', $policy ) || in_array( (string) $identifier, array_map( 'strval', (array) $policy['Workflow'] ), true ) )
                return true;
        }
        return false;
    }

    /** policies OR-ed, the limitations of one policy AND-ed; '*' is no restriction. */
    protected static function limitationCondition( $limitations, callable $q )
    {
        if ( $limitations === '*' )
            return '';
        $policies = array();
        foreach ( (array) $limitations as $policy )
        {
            $and = array();
            foreach ( (array) $policy as $name => $values )
            {
                $values = array_values( (array) $values );
                if ( !$values )
                {
                    $and[] = '0 = 1';
                    continue;
                }
                if ( $name === 'Workflow' )
                    $and[] = 'd.identifier IN ( ' . implode( ', ', array_map( $q, $values ) ) . ' )';
                elseif ( $name === 'Class' )
                    $and[] = 'ezcontentobject.contentclass_id IN ( ' . implode( ', ', array_map( 'intval', $values ) ) . ' )';
                elseif ( $name === 'Section' || $name === 'User_Section' )
                    $and[] = 'ezcontentobject.section_id IN ( ' . implode( ', ', array_map( 'intval', $values ) ) . ' )';
                elseif ( $name === 'Subtree' || $name === 'User_Subtree' )
                    $and[] = self::pathCondition( array_map( 'strval', $values ) );
                else
                    $and[] = '0 = 1'; // unknown limitation: fail closed
            }
            $policies[] = $and ? '( ' . implode( ' AND ', $and ) . ' )' : '1 = 1';
        }
        return $policies ? '( ' . implode( ' OR ', $policies ) . ' )' : '0 = 1';
    }

    /**
     * One board page for the current user.
     * @param array $filters see build() (definition, stage, class, subtree, language, assignee, overdue, page)
     * @return array total, page, pageSize, cards (id, uuid, stage, name, class, author_id, node_id, object_id, version,
     *               language, entered, in_stage seconds, next_due, assignees (user ids), votes (transition => count),
     *               comments (count of the notes people wrote on the instance))
     */
    public function page( array $filters, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $user = eZUser::currentUser();
        $access = $user->hasAccessTo( 'expworkflow', 'dashboard' );
        if ( $access['accessWord'] === 'no' )
            return array( 'total' => 0, 'page' => 1, 'pageSize' => self::PAGE_SIZE, 'cards' => array() );
        $limit = false;
        $permission = eZContentObjectTreeNode::createPermissionCheckingSQL( eZContentObjectTreeNode::getLimitationList( $limit ), 'ezcontentobject_tree', 'tp' );
        try
        {
            return $this->run( $filters, $access, $user, $permission, $db );
        }
        finally
        {
            $db->dropTempTableList( $permission['temp_tables'] ?? array() );
        }
    }

    protected function run( array $filters, array $access, $user, array $permission, $db )
    {
        $now = time();
        // Server-computed values win; only the filter keys pass from the caller.
        $filters = array_intersect_key( $filters, array_flip( array( 'definition', 'stage', 'class', 'subtree', 'language', 'assignee', 'overdue', 'page' ) ) );
        $sql = self::build( array(
            'now' => $now, 'userId' => (int) $user->attribute( 'contentobject_id' ), 'permission' => $permission,
            'limitations' => $access['accessWord'] === 'yes' ? '*' : $access['policies'],
        ) + $filters, array( $db, 'escapeString' ) );

        $server = empty( $permission['temp_tables'] ) ? false : eZDBInterface::SERVER_SLAVE; // as the kernel does
        $total = $db->arrayQuery( $sql['count'], array(), $server );
        $rows = $db->arrayQuery( $sql['select'], array(), $server ) ?: array();
        $ids = array_map( static function ( $r ) { return (int) $r['id']; }, $rows );
        $assignees = array();
        $votes = array();
        $comments = array();
        if ( $ids )
        {
            $list = implode( ',', $ids );
            foreach ( $db->arrayQuery( 'SELECT i.id AS instance_id, p.participant_id FROM expwf_instance i JOIN ezcollab_item_participant_link p ON p.collaboration_id = i.collab_id'
                . ' WHERE p.participant_role = ' . self::ROLE_APPROVER . ' AND i.id IN ( ' . $list . ' ) ORDER BY p.participant_id' ) ?: array() as $r )
                $assignees[(int) $r['instance_id']][] = (int) $r['participant_id'];
            foreach ( $db->arrayQuery( 'SELECT v.instance_id, v.transition, COUNT(*) AS n FROM expwf_vote v JOIN expwf_instance i ON i.id = v.instance_id AND i.stage = v.stage'
                . ' WHERE v.instance_id IN ( ' . $list . ' ) GROUP BY v.instance_id, v.transition' ) ?: array() as $r )
                $votes[(int) $r['instance_id']][(string) $r['transition']] = (int) $r['n'];
            // What people wrote: comments and the notes of their transitions, votes and cancels; not the runtime's codes (gate:...).
            foreach ( $db->arrayQuery( "SELECT h.instance_id, COUNT(*) AS n FROM expwf_history h WHERE h.instance_id IN ( " . $list . ' )'
                . " AND h.fired_by = 'person' AND h.kind IN ( 'fire', 'vote', 'comment', 'cancel' ) AND h.note IS NOT NULL AND h.note <> ''"
                . " AND h.note NOT LIKE 'gate:%' GROUP BY h.instance_id" ) ?: array() as $r )
                $comments[(int) $r['instance_id']] = (int) $r['n'];
        }
        $cards = array();
        foreach ( $rows as $r )
        {
            $id = (int) $r['id'];
            $cards[] = array(
                'id' => $id, 'uuid' => $r['uuid'], 'stage' => $r['stage'], 'name' => $r['name'], 'class' => $r['class_identifier'],
                'author_id' => (int) $r['author_id'], 'node_id' => (int) $r['node_id'], 'object_id' => (int) $r['object_id'],
                'version' => (int) $r['obj_version'], 'language' => (string) $r['language_code'], 'entered' => (int) $r['entered'],
                'in_stage' => max( 0, $now - (int) $r['entered'] ), 'next_due' => $r['next_due'] === null ? 0 : (int) $r['next_due'],
                'assignees' => $assignees[$id] ?? array(), 'votes' => $votes[$id] ?? array(), 'comments' => $comments[$id] ?? 0,
                'operation' => (string) ( $r['operation'] ?? '' ) === '' ? 'publish' : (string) $r['operation'],
                'operation_args' => (array) json_decode( (string) ( $r['operation_args'] ?? '' ), true ),
            );
        }
        return array( 'total' => $total ? (int) $total[0]['n'] : 0, 'page' => max( 1, (int) ( $filters['page'] ?? 1 ) ), 'pageSize' => self::PAGE_SIZE, 'cards' => $cards );
    }
}
