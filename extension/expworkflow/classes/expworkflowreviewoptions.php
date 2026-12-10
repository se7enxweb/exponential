<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Stage-level reading of the review options of a definition. quorum and veto belong to their transition;
 * author_selects and reviewers_may_edit describe the stage the transition leaves. Reads only, kernel-free.
 * D:add-workflow-review-options/1
 */
class expWorkflowReviewOptions
{
    /** @var expWorkflowDefinition */
    protected $definition;

    public function __construct( expWorkflowDefinition $definition )
    {
        $this->definition = $definition;
    }

    /**
     * The author_selects of the first outgoing transition (definition order) that carries one; shape is the validator's job.
     * @param string $stageId
     * @return array|null from_groups/min/max, or null when the stage lets nobody choose
     */
    public function authorSelects( $stageId )
    {
        foreach ( $this->outgoing( $stageId ) as $transition )
        {
            $a = $transition['author_selects'] ?? null;
            if ( is_array( $a ) )
            {
                return $a;
            }
        }
        return null;
    }

    /**
     * @param string $stageId
     * @return bool True when any outgoing transition carries reviewers_may_edit: true.
     */
    public function reviewersMayEdit( $stageId )
    {
        foreach ( $this->outgoing( $stageId ) as $transition )
        {
            if ( ( $transition['reviewers_may_edit'] ?? false ) === true )
            {
                return true;
            }
        }
        return false;
    }

    /**
     * Votes needed for a transition: 1 for a veto (it wins over min), min for a quorum, 1 for a plain transition.
     * @param array $transition
     * @return int
     */
    public function votesNeeded( array $transition )
    {
        if ( ( $transition['veto'] ?? false ) === true )
        {
            return 1;
        }
        $q = $transition['quorum'] ?? null;
        if ( is_array( $q ) && isset( $q['min'] ) && is_int( $q['min'] ) && $q['min'] > 1 )
        {
            return $q['min'];
        }
        return 1;
    }

    /**
     * @param array $transition
     * @return bool True when firing it records a vote first: a quorum above one and no veto.
     */
    public function isVoteTransition( array $transition )
    {
        return $this->votesNeeded( $transition ) > 1;
    }

    /** @return array[] */
    protected function outgoing( $stageId )
    {
        $out = array();
        foreach ( $this->definition->transitions() as $transition )
        {
            if ( ( $transition['from'] ?? null ) === $stageId )
            {
                $out[] = $transition;
            }
        }
        return $out;
    }
}
