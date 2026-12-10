<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Base of `hide` and `unhide`: sets every location of the object to the wanted state. Not the toggle
 * changeHideStatus(), so a retried job changes nothing. D:add-workflow-integrations/3
 */
abstract class expWorkflowVisibilityAction implements expWorkflowAction
{
    /** @return bool the wanted is_hidden state */
    abstract protected function wantHidden();

    public function validate( array $params, array $definition )
    {
        return $params === array() ? null : 'params_unknown';
    }

    public function run( expWorkflowInstance $instance, array $params )
    {
        $hidden = $this->wantHidden();
        foreach ( eZContentObjectTreeNode::fetchByContentObjectID( (int) $instance->objectId ) as $node )
        {
            if ( (bool) $node->attribute( 'is_hidden' ) === $hidden )
                continue;
            // Showing a page in preparation is the reviewed hide operation; an action must not go around it.
            if ( !$hidden && expWorkflowPreparation::isHeldRelease( $node ) )
            {
                eZDebug::writeWarning( 'Node ' . (int) $node->attribute( 'node_id' ) . ' is a page in preparation: it is shown by its reviewed release, not by the unhide action.', __METHOD__ );
                continue;
            }
            if ( $hidden )
                eZContentObjectTreeNode::hideSubTree( $node );
            else
                eZContentObjectTreeNode::unhideSubTree( $node );
            // The same follow-ups as eZContentOperationCollection::changeHideStatus().
            ezpEvent::getInstance()->notify( 'content/cache', array(
                array( (int) $node->attribute( 'node_id' ) ),
                array( (int) $node->attribute( 'contentobject_id' ) ) ) );
            eZSearch::updateNodeVisibility( (int) $node->attribute( 'node_id' ), $hidden ? 'hide' : 'show' );
            // Listeners of content/hide (e.g. a layout waiting for its page) learn of the change as from the operation.
            ezpEvent::getInstance()->notify( 'content/hide', array( (int) $node->attribute( 'node_id' ), $hidden ) );
        }
    }

    public function isOutward()
    {
        return false;
    }

    public function isJob()
    {
        return false;
    }
}
