<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Chooses the binding rule for a content version. Works on arrays of facts, so it needs no kernel.
 * D:add-workflow-definitions/5
 */
class expWorkflowBindingResolver
{
    /** Message keys of check(); texts in the translation context extension/expworkflow. */
    const MESSAGE_KEYS = array( 'binding_unpublished_definition', 'binding_tie', 'binding_operation_invalid',
        'binding_unknown_state', 'binding_state_own_group', 'binding_state_with_operation' );

    /**
     * Whether a rule matches the facts of a content version. Disabled rules never match.
     *
     * @param expWorkflowBinding $rule
     * @param array $facts Keys: class (string), paths (string[] path strings of the object's locations),
     *                     section (int), language (string, the version's initial language),
     *                     operation (string, default 'publish'), startState (string '<group>/<state>', default ''
     *                     = the publish start).
     * @return bool
     */
    public function matches( expWorkflowBinding $rule, array $facts )
    {
        if ( !$rule->enabled )
        {
            return false;
        }
        // A state rule is only for its own state start, a publish rule only for publishing. D:add-workflow-object-state-trigger/2
        if ( $rule->startState !== (string) ( $facts['startState'] ?? '' ) )
        {
            return false;
        }
        // A rule gates one operation only. D:add-workflow-content-change-gates/3
        if ( $rule->operation !== (string) ( $facts['operation'] ?? expWorkflowBinding::DEFAULT_OPERATION ) )
        {
            return false;
        }
        if ( $rule->hasClass() && $rule->class !== (string) ( $facts['class'] ?? '' ) )
        {
            return false;
        }
        if ( $rule->hasSubtree() && !$this->inSubtree( $rule->subtree, (array) ( $facts['paths'] ?? array() ) ) )
        {
            return false;
        }
        if ( $rule->section !== 0 && $rule->section !== (int) ( $facts['section'] ?? 0 ) )
        {
            return false;
        }
        if ( $rule->language !== '' && $rule->language !== (string) ( $facts['language'] ?? '' ) )
        {
            return false;
        }
        return true;
    }

    /**
     * The most specific matching rule, or null when none matches (no workflow).
     *
     * @param expWorkflowBinding[] $rules
     * @param array $facts See matches().
     * @return expWorkflowBinding|null
     */
    public function select( array $rules, array $facts )
    {
        $best = null;
        foreach ( $rules as $rule )
        {
            if ( !$this->matches( $rule, $facts ) )
            {
                continue;
            }
            if ( $best === null || $this->compare( $rule, $best ) > 0 )
            {
                $best = $rule;
            }
        }
        return $best;
    }

    /**
     * Like select(), but rules whose definition has no published version are skipped, so a more specific rule
     * for a draft-only definition never hides a general one. D:add-workflow-definitions/5
     *
     * @param expWorkflowBinding[] $rules
     * @param array $facts See matches().
     * @param string[]|callable $published Identifiers with a published version, or a callable( string ): bool.
     * @return expWorkflowBinding|null
     */
    public function resolve( array $rules, array $facts, $published )
    {
        $usable = array();
        foreach ( $rules as $rule )
        {
            if ( $this->isPublished( $rule->definition, $published ) )
            {
                $usable[] = $rule;
            }
        }
        return $this->select( $usable, $facts );
    }

    /**
     * Warnings about the rule set: an enabled rule naming a definition without a published version, and
     * each pair of enabled rules that only the id tells apart (one warning per pair).
     *
     * @param expWorkflowBinding[] $rules
     * @param string[]|callable $published See resolve().
     * @param expWorkflowEnvironment|null $environment Without one, start states are not looked up.
     * @return expWorkflowFinding[]
     */
    public function check( array $rules, $published, ?expWorkflowEnvironment $environment = null )
    {
        $findings = array();
        $enabled = array_values( array_filter( $rules, static function ( $rule ) { return $rule->enabled; } ) );
        foreach ( $enabled as $rule )
        {
            if ( !$this->isPublished( $rule->definition, $published ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_BINDING, (string) $rule->id,
                    'binding_unpublished_definition', array( 'rule' => $rule->id, 'definition' => $rule->definition ) );
            }
            // Enabled rules only; the state may have been deleted since the save. D:add-workflow-object-state-trigger/9
            $state = $rule->isStateRule() ? expWorkflowBinding::parseStartState( $rule->startState ) : null;
            if ( $environment !== null && $rule->isStateRule()
                && ( $state === null || !$environment->stateExists( $state['group'], $state['state'] ) ) )
            {
                $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_BINDING, (string) $rule->id,
                    'binding_unknown_state', array( 'rule' => $rule->id, 'state' => $rule->startState ) );
            }
        }
        for ( $i = 0, $n = count( $enabled ); $i < $n; $i++ )
        {
            for ( $j = $i + 1; $j < $n; $j++ )
            {
                if ( $this->isTie( $enabled[$i], $enabled[$j] ) )
                {
                    $pair = array( $enabled[$i]->id, $enabled[$j]->id );
                    sort( $pair );
                    $findings[] = new expWorkflowFinding( expWorkflowFinding::TARGET_BINDING, (string) $pair[0],
                        'binding_tie', array( 'rule' => $pair[0], 'other' => $pair[1] ) );
                }
            }
        }
        return $findings;
    }

    private function isPublished( $identifier, $published )
    {
        return is_callable( $published ) ? (bool) $published( $identifier ) : in_array( $identifier, $published, true );
    }

    /**
     * The specificity order, in one place. Positive when $a is more specific than $b. Keys in order:
     * base level (class+subtree > class > subtree > default), subtree depth, number of set qualifiers among
     * section and language, priority, then the older rule (lower id). Equal rules compare as 0 only when
     * they are the same rule; a tie in the first four keys is broken by id and reported by check().
     *
     * @return int
     */
    public function compare( expWorkflowBinding $a, expWorkflowBinding $b )
    {
        $keyA = $this->specificity( $a );
        $keyB = $this->specificity( $b );
        foreach ( $keyA as $i => $value )
        {
            if ( $value !== $keyB[$i] )
            {
                return $value <=> $keyB[$i];
            }
        }
        // Older rule wins, so a lower id compares as more specific.
        return $b->id <=> $a->id;
    }

    /**
     * Whether two rules are equal in the first four keys and select on the same class, subtree, section and
     * language within one operation and one start kind (a tie that only the id decides). Rules on different classes never compete, so they are no tie.
     */
    public function isTie( expWorkflowBinding $a, expWorkflowBinding $b )
    {
        return $a->operation === $b->operation && $a->startState === $b->startState && $a->class === $b->class && $a->subtree === $b->subtree && $a->section === $b->section
            && $a->language === $b->language && $this->specificity( $a ) === $this->specificity( $b );
    }

    /**
     * @return int[] base level, subtree depth, qualifier count, priority
     */
    private function specificity( expWorkflowBinding $rule )
    {
        if ( $rule->hasClass() )
        {
            $base = $rule->hasSubtree() ? 3 : 2;
        }
        else
        {
            $base = $rule->hasSubtree() ? 1 : 0;
        }
        $qualifiers = ( $rule->section !== 0 ? 1 : 0 ) + ( $rule->language !== '' ? 1 : 0 );
        return array( $base, $rule->subtreeDepth(), $qualifiers, $rule->priority );
    }

    private function inSubtree( $subtree, array $paths )
    {
        foreach ( $paths as $path )
        {
            if ( strpos( expWorkflowBinding::normalizeSubtree( $path ), $subtree ) === 0 )
            {
                return true;
            }
        }
        return false;
    }
}
