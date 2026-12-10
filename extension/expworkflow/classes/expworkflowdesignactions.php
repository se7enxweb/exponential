<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The designer's write actions (validate, save, publish, deleteDraft, duplicate, archive, move) as pure functions of their
 * arguments: no request, no policy, no kernel. expWorkflowServerFunctions adds the guards and the translation.
 * Every answer is array( 'ok' => bool, 'findings' => array, 'error' => string ), plus action data.
 */
class expWorkflowDesignActions
{
    /** @var expWorkflowDefinitionStore|object */
    protected $store;

    /** @var expWorkflowValidator */
    protected $validator;

    /** @var expWorkflowEnvironment */
    protected $environment;

    /** @var callable callable( identifier, toVersion, userId ): array the migrator's result */
    protected $migrate;

    /** @var callable callable( key, params ): string */
    protected $translate;

    /** @var object|null a binding store (add, setEnabled, delete, listRules, publishedIdentifiers) */
    protected $bindings;

    /** @var object|null a test runner (run( definition, objectID, path, tester )); default expWorkflowTestRun */
    protected $testRunner;

    /** @var callable|null callable( nodeId ): int object id of the node, 0 if there is none */
    protected $resolveNode;

    /**
     * @param object $store a definition store (save, publish, deleteDraft, archive, fetch, listVersions)
     * @param object|null $bindings a binding store; the binding actions fail without one
     */
    public function __construct( $store, expWorkflowEnvironment $environment, callable $migrate, callable $translate, $bindings = null,
                                 $testRunner = null, ?callable $resolveNode = null )
    {
        $this->testRunner = $testRunner;
        $this->resolveNode = $resolveNode;
        $this->bindings = $bindings;
        $this->store = $store;
        $this->validator = new expWorkflowValidator();
        $this->environment = $environment;
        $this->migrate = $migrate;
        $this->translate = $translate;
    }

    protected function answer( bool $ok, array $findings = array(), string $error = '', array $extra = array() ): array
    {
        return array_merge( array( 'ok' => $ok, 'findings' => $this->findings( $findings ), 'error' => $error ), $extra );
    }

    /** @param expWorkflowFinding[] $findings */
    protected function findings( array $findings ): array
    {
        $out = array();
        foreach ( $findings as $finding )
        {
            $row = $finding->toArray();
            $params = array();
            foreach ( $finding->params as $name => $value )
                $params['%' . $name] = is_scalar( $value ) ? (string) $value : json_encode( $value );
            $row['text'] = call_user_func( $this->translate, $finding->key, $params );
            $out[] = $row;
        }
        return $out;
    }

    protected function failed( string $text ): array
    {
        return $this->answer( false, array(), call_user_func( $this->translate, $text, array(), true ) );
    }

    /** @return expWorkflowDefinition|null */
    protected function parse( $json )
    {
        try
        {
            return expWorkflowDefinition::fromJson( (string) $json );
        }
        catch ( InvalidArgumentException $e )
        {
            return null;
        }
    }

    public function validate( $json ): array
    {
        $definition = $this->parse( $json );
        if ( $definition === null )
            return $this->failed( 'The definition is not a JSON object.' );
        $findings = $this->validator->validate( $definition, $this->environment );
        return $this->answer( count( $findings ) === 0, $findings );
    }

    /** Stores a new draft even with findings; ok means stored. */
    public function save( $json, $userId ): array
    {
        $definition = $this->parse( $json );
        if ( $definition === null )
            return $this->failed( 'The definition is not a JSON object.' );
        list( $version, $findings ) = $this->store->save( $definition, (int) $userId );
        return $this->answer( true, $findings, '', array( 'identifier' => $definition->identifier(), 'version' => $version ) );
    }

    public function publish( $identifier, $version ): array
    {
        try
        {
            $findings = $this->store->publish( (string) $identifier, (int) $version );
        }
        catch ( InvalidArgumentException $e )
        {
            return $this->failed( 'That version does not exist or is not a draft.' );
        }
        return $this->answer( count( $findings ) === 0, $findings );
    }

    /** Deletes a draft that nothing references; a published, archived, used or last version stays. */
    public function deleteDraft( $identifier, $version ): array
    {
        if ( !$this->store->deleteDraft( (string) $identifier, (int) $version ) )
            return $this->failed( 'Only a draft that no instance uses, and that is not the last version, can be deleted.' );
        return $this->answer( true );
    }

    /** Copies the newest version as draft v1 of a new identifier; bindings are not copied. */
    public function duplicate( $identifier, $newIdentifier, $userId ): array
    {
        $rows = $this->store->listVersions( (string) $identifier );
        if ( !$rows )
            return $this->failed( 'The workflow does not exist.' );
        if ( $this->store->listVersions( (string) $newIdentifier ) )
            return $this->failed( 'A workflow with the new identifier already exists.' );
        $source = $this->store->fetch( (string) $identifier, (int) $rows[0]['def_version'] );
        $data = expWorkflowDefinition::fromJson( $source['body'] )->toArray();
        $data['identifier'] = (string) $newIdentifier;
        list( $version, $findings ) = $this->store->save( new expWorkflowDefinition( $data ), (int) $userId );
        return $this->answer( true, $findings, '', array( 'identifier' => (string) $newIdentifier, 'version' => $version ) );
    }

    /** The published version becomes archived; running instances keep their pinned version. */
    public function archive( $identifier ): array
    {
        $row = $this->store->fetch( (string) $identifier );
        if ( !$row )
            return $this->failed( 'The workflow has no published version.' );
        $done = $this->store->archive( (string) $identifier, (int) $row['def_version'] );
        return $done ? $this->answer( true ) : $this->failed( 'The version could not be archived.' );
    }

    /** ok only if every instance moved; refused lists id, stage and reason of the others. */
    public function move( $identifier, $to, $userId ): array
    {
        try
        {
            $result = call_user_func( $this->migrate, (string) $identifier, (int) $to, (int) $userId );
        }
        catch ( InvalidArgumentException $e )
        {
            return $this->failed( 'That version does not exist.' );
        }
        $refused = $result['refused'];
        $extra = array( 'moved' => $result['moved'], 'refused' => $refused );
        if ( $refused )
            return $this->answer( false, array(), call_user_func( $this->translate, 'Some instances could not be moved.', array(), true ), $extra );
        return $this->answer( true, array(), '', $extra );
    }

    /** Tie warnings of the rule set after a change; a tie is a warning, not a refusal. */
    protected function tieWarnings(): array
    {
        $rules = $this->bindings->listRules();
        $all = ( new expWorkflowBindingResolver() )->check( $rules, $this->bindings->publishedIdentifiers(), $this->environment );
        return array_values( array_filter( $all, static function ( $f ) { return $f->key === 'binding_tie'; } ) );
    }

    /**
     * The refusal of a state rule's start state, null when it may be stored. D:add-workflow-object-state-trigger/2, /5
     */
    protected function startStateRefusal( expWorkflowBinding $rule ): ?array
    {
        $state = expWorkflowBinding::parseStartState( $rule->startState ); // checked by the caller
        $refuse = function ( $key, array $params ) {
            return $this->answer( false, array( new expWorkflowFinding( expWorkflowFinding::TARGET_BINDING, '', $key, $params ) ) );
        };
        // Its own stage group: a start would move the instance it just started. The published version names the group.
        $row = $this->store->fetch( $rule->definition );
        $definition = $row ? $this->parse( $row['body'] ?? '' ) : null;
        $own = $definition !== null ? expWorkflowStateSync::groupIdentifier( $definition ) : 'wf_' . $rule->definition;
        if ( $state['group'] === $own )
            return $refuse( 'binding_state_own_group', array( 'group' => $own ) );
        if ( !$this->environment->stateExists( $state['group'], $state['state'] ) )
            return $refuse( 'binding_unknown_state', array( 'rule' => '', 'state' => $rule->startState ) );
        // A state start has no operation of its own (expwf_binding.operation stays at its publish default).
        if ( $rule->operation !== expWorkflowBinding::DEFAULT_OPERATION )
            return $refuse( 'binding_state_with_operation', array( 'operation' => $rule->operation ) );
        return null;
    }

    /**
     * Adds a binding rule. ok means stored; a refusal (timer attribute missing on the class) comes back as
     * findings with ok false. D:add-workflow-admin-ui/6
     */
    public function bindingSave( array $values ): array
    {
        if ( $this->bindings === null )
            return $this->failed( 'The request failed.' );
        $rule = new expWorkflowBinding( $values );
        if ( $rule->definition === '' )
            return $this->failed( 'The binding names no workflow.' );
        if ( !$rule->hasValidOperation() )
        {
            return $this->answer( false, array( new expWorkflowFinding( expWorkflowFinding::TARGET_BINDING, '',
                'binding_operation_invalid', array( 'operation' => $rule->operation ) ) ) );
        }
        // The raw value is checked: the value object trims, which would let "rights/cleared\n" through. D:add-workflow-object-state-trigger/2
        $rawState = (string) ( $values['start_state'] ?? '' );
        if ( trim( $rawState ) !== '' && expWorkflowBinding::parseStartState( $rawState ) === null )
            return $this->failed( 'The start state is not valid.' );
        if ( $rule->isStateRule() && ( $refusal = $this->startStateRefusal( $rule ) ) !== null )
            return $refusal;
        list( $id, $findings ) = $this->bindings->add( $rule );
        if ( $id === null )
            return $this->answer( false, $findings );
        return $this->answer( true, $this->tieWarnings(), '', array( 'id' => $id ) );
    }

    public function bindingToggle( $id, $enabled ): array
    {
        if ( $this->bindings === null )
            return $this->failed( 'The request failed.' );
        try
        {
            $findings = $this->bindings->setEnabled( (int) $id, (bool) $enabled );
        }
        catch ( InvalidArgumentException $e )
        {
            return $this->failed( 'The binding does not exist.' );
        }
        if ( $findings )
            return $this->answer( false, $findings );
        return $this->answer( true, $enabled ? $this->tieWarnings() : array() );
    }

    public function bindingDelete( $id ): array
    {
        if ( $this->bindings === null )
            return $this->failed( 'The request failed.' );
        return $this->bindings->delete( (int) $id ) ? $this->answer( true ) : $this->failed( 'The binding does not exist.' );
    }

    /**
     * Dry run of the editor's unsaved definition over the object of a node: path is a JSON list of transition ids.
     * Writes nothing; the answer's `result` is expWorkflowTestRun's. D:add-workflow-outward-action-safeguards/7
     */
    public function testRun( $json, $node, $pathJson, $tester ): array
    {
        $definition = $this->parse( $json );
        if ( $definition === null )
            return $this->failed( 'The definition is not a JSON object.' );
        $objectId = $this->resolveNode ? (int) call_user_func( $this->resolveNode, (int) $node ) : 0;
        if ( $objectId <= 0 )
            return $this->failed( 'The node was not found.' );
        $path = json_decode( (string) $pathJson, true );
        if ( !is_array( $path ) || array_filter( $path, static function ( $e ) { return !is_scalar( $e ); } ) )
            return $this->failed( 'The path is not a list of transitions.' );
        try
        {
            $runner = $this->testRunner ?? new expWorkflowTestRun();
            return $this->answer( true, array(), '', array( 'result' => $runner->run( $definition, $objectId, array_values( $path ), $tester ) ) );
        }
        catch ( Throwable $e )
        {
            return $this->failed( 'The request failed.' );
        }
    }
}
