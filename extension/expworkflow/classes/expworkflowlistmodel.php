<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The rows of the workflow list: per identifier the newest name, the published version, its bindings and the
 * running instances per stage. build() works on plain arrays; rows() reads them from the database.
 * D:add-workflow-admin-ui/9
 */
class expWorkflowListModel
{
    /** @var object a definition store (listVersions) */
    protected $store;

    /** @var object a binding store (listRules) */
    protected $bindings;

    /** @var eZDBInterface|null */
    protected $db;

    public function __construct( $store = null, $bindings = null, $db = null )
    {
        $this->store = $store ?: new expWorkflowDefinitionStore();
        $this->bindings = $bindings ?: new expWorkflowBindingStore();
        $this->db = $db ?: eZDB::instance();
    }

    /** @return array[] see build() */
    public function rows()
    {
        $counts = $this->db->arrayQuery( "SELECT definition_id, stage, COUNT(*) AS n FROM expwf_instance WHERE status = 'running' GROUP BY definition_id, stage ORDER BY stage" );
        $versions = $this->store->listVersions();
        $names = array();
        foreach ( $versions as $v )
        {
            if ( $v['status'] === 'published' )
                $names[(int) $v['id']] = $this->stageNames( (string) $v['identifier'], (int) $v['def_version'] );
        }
        return self::build( $versions, $this->bindings->listRules(), $counts ?: array(), $names );
    }

    /**
     * @return string[] stage id => stage name of one version; stages without a name are left out
     */
    protected function stageNames( $identifier, $version )
    {
        $row = $this->store->fetch( $identifier, $version );
        try
        {
            $definition = $row ? expWorkflowDefinition::fromJson( $row['body'] ) : null;
        }
        catch ( InvalidArgumentException $e )
        {
            $definition = null; // an unreadable body shows the stage ids
        }
        $names = array();
        foreach ( $definition ? $definition->stages() : array() as $stage )
        {
            if ( isset( $stage['id'] ) && is_string( $stage['name'] ?? null ) && $stage['name'] !== '' )
                $names[(string) $stage['id']] = $stage['name'];
        }
        return $names;
    }

    /**
     * @param array[] $versions rows of listVersions() (id, identifier, def_version, status, name), newest first per identifier
     * @param expWorkflowBinding[] $rules
     * @param array[] $counts rows definition_id, stage, n of the running instances
     * @param array[] $names definition_id => ( stage id => stage name ); a stage without a name shows its id
     * @return array[] per identifier: identifier, name, published (version or null), newest (version), bindings
     *                 (strings), stages (array( stage, name, count ) of the published version), older (running instances
     *                 on an older version than the published one)
     */
    public static function build( array $versions, array $rules, array $counts, array $names = array() )
    {
        $byId = array();
        foreach ( $versions as $v )
            $byId[(int) $v['id']] = $v;

        $rows = array();
        foreach ( $versions as $v )
        {
            $identifier = (string) $v['identifier'];
            if ( !isset( $rows[$identifier] ) )
                $rows[$identifier] = array( 'identifier' => $identifier, 'name' => (string) $v['name'], 'published' => null,
                                            'newest' => (int) $v['def_version'], 'bindings' => array(), 'stages' => array(), 'older' => 0 );
            if ( $v['status'] === 'published' )
                $rows[$identifier]['published'] = (int) $v['def_version'];
        }

        foreach ( $rules as $rule )
        {
            if ( !isset( $rows[$rule->definition] ) )
                continue;
            $text = $rule->class === expWorkflowBinding::ANY_CLASS ? '*' : $rule->class;
            if ( $rule->subtree !== '' )
                $text .= ' ' . $rule->subtree;
            if ( !$rule->enabled )
                $text .= ' (off)';
            $rows[$rule->definition]['bindings'][] = $text;
        }

        foreach ( $counts as $c )
        {
            $v = $byId[(int) $c['definition_id']] ?? null;
            if ( $v === null || !isset( $rows[$v['identifier']] ) )
                continue;
            $row =& $rows[$v['identifier']];
            if ( $row['published'] !== null && (int) $v['def_version'] === $row['published'] )
                $row['stages'][] = array( 'stage' => (string) $c['stage'], 'name' => (string) ( $names[(int) $c['definition_id']][(string) $c['stage']] ?? $c['stage'] ), 'count' => (int) $c['n'] );
            elseif ( $row['published'] !== null && (int) $v['def_version'] < $row['published'] )
                $row['older'] += (int) $c['n'];
            unset( $row );
        }
        return array_values( $rows );
    }
}
