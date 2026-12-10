<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Binding rules (expwf_binding): reading, adding and enabling, and the identifiers with a published definition.
 * Adding or enabling a rule is refused while the published version has a timer on an attribute the rule's class
 * lacks. D:add-workflow-definitions/5, D:add-workflow-definitions/7
 */
class expWorkflowBindingStore
{
    /** @var eZDBInterface */
    protected $db;

    /** @var expWorkflowEnvironment */
    protected $environment;

    public function __construct( $db = null, ?expWorkflowEnvironment $environment = null )
    {
        $this->db = $db ?: eZDB::instance();
        $this->environment = $environment ?: new expWorkflowKernelEnvironment();
    }

    /**
     * Stores a rule unless the timer check refuses it.
     *
     * @return array array( int|null $id, expWorkflowFinding[] $findings ); the id is null when refused
     */
    public function add( expWorkflowBinding $rule )
    {
        $findings = $rule->enabled ? $this->timerFindings( $rule->definition, $rule->class ) : array();
        if ( $findings )
            return array( null, $findings );
        $db = $this->db;
        if ( $db->query( 'INSERT INTO expwf_binding (wf_identifier, class_identifier, subtree_path, section_id, language_code, operation, start_state, priority, enabled) VALUES ('
            . "'" . $db->escapeString( $rule->definition ) . "', '" . $db->escapeString( $rule->class ) . "', '"
            . $db->escapeString( $rule->subtree ) . "', " . (int) $rule->section . ", '" . $db->escapeString( $rule->language ) . "', '"
            . $db->escapeString( $rule->operation ) . "', '" . $db->escapeString( $rule->startState ) . "', "
            . (int) $rule->priority . ', ' . ( $rule->enabled ? 1 : 0 ) . ')' ) === false )
        {
            throw new RuntimeException( 'expwf_binding statement failed: ' . $db->errorMessage() );
        }
        return array( (int) $db->lastSerialID( 'expwf_binding', 'id' ), array() );
    }

    /**
     * Enables or disables a rule. Enabling runs the timer check; disabling never fails.
     *
     * @return expWorkflowFinding[] empty when the rule has the requested state afterwards
     * @throws InvalidArgumentException when the rule does not exist
     */
    public function setEnabled( $id, $enabled )
    {
        $db = $this->db;
        $rows = $db->arrayQuery( 'SELECT wf_identifier, class_identifier FROM expwf_binding WHERE id = ' . (int) $id );
        if ( !$rows )
            throw new InvalidArgumentException( "Binding rule $id does not exist" );
        if ( $enabled )
        {
            $findings = $this->timerFindings( $rows[0]['wf_identifier'], $rows[0]['class_identifier'] );
            if ( $findings )
                return $findings;
        }
        if ( $db->query( 'UPDATE expwf_binding SET enabled = ' . ( $enabled ? 1 : 0 ) . ' WHERE id = ' . (int) $id ) === false )
            throw new RuntimeException( 'expwf_binding statement failed: ' . $db->errorMessage() );
        return array();
    }

    /**
     * Deletes a rule; instances already started keep their pinned definition.
     *
     * @return bool whether a rule was removed
     */
    public function delete( $id )
    {
        $db = $this->db;
        $rows = $db->arrayQuery( 'SELECT id FROM expwf_binding WHERE id = ' . (int) $id );
        if ( !$rows )
            return false;
        if ( $db->query( 'DELETE FROM expwf_binding WHERE id = ' . (int) $id ) === false )
            throw new RuntimeException( 'expwf_binding statement failed: ' . $db->errorMessage() );
        return true;
    }

    /**
     * Timer and condition attribute findings of the published version of $definition against $class. A '*' rule is not checked,
     * and an identifier without a published version has nothing to check yet (D7).
     *
     * @return expWorkflowFinding[]
     */
    protected function timerFindings( $definition, $class )
    {
        if ( $class === expWorkflowBinding::ANY_CLASS )
            return array();
        $rows = $this->db->arrayQuery( "SELECT body FROM expwf_definition WHERE status = 'published' AND identifier = '" . $this->db->escapeString( $definition ) . "'" );
        if ( !$rows )
            return array();
        $validator = new expWorkflowValidator();
        $definition = expWorkflowDefinition::fromJson( $rows[0]['body'] );
        // Timer and condition attributes, same moment. D:add-workflow-condition-transitions/6
        return array_merge( $validator->validateTimerAttributesForClass( $definition, $class, $this->environment ),
            $validator->validateConditionAttributesForClass( $definition, $class, $this->environment ) );
    }

    /**
     * @return expWorkflowBinding[] All rules, oldest first.
     */
    public function listRules()
    {
        $rules = array();
        foreach ( $this->db->arrayQuery( 'SELECT * FROM expwf_binding ORDER BY id' ) as $row )
        {
            $rules[] = new expWorkflowBinding( array(
                'id' => $row['id'],
                'definition' => $row['wf_identifier'],
                'class' => $row['class_identifier'],
                'subtree' => $row['subtree_path'],
                'section' => $row['section_id'],
                'language' => $row['language_code'],
                // NULL or '' on an upgraded row reads as publish (the constructor). D:add-workflow-content-change-gates/3
                'operation' => $row['operation'] ?? '',
                // A row from before the column reads as a publish rule. D:add-workflow-object-state-trigger/2
                'start_state' => $row['start_state'] ?? '',
                'priority' => $row['priority'],
                'enabled' => (int) $row['enabled'] !== 0,
            ) );
        }
        return $rules;
    }

    /**
     * @return string[] Identifiers that have a published version.
     */
    public function publishedIdentifiers()
    {
        $identifiers = array();
        foreach ( $this->db->arrayQuery( "SELECT DISTINCT identifier FROM expwf_definition WHERE status = 'published'" ) as $row )
        {
            $identifiers[] = (string) $row['identifier'];
        }
        return $identifiers;
    }
}
