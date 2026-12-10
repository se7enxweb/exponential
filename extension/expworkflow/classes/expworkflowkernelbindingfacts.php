<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The facts the binding resolver reads from an object and one of its versions. The publish gate and the object check
 * job use the same builder, so both resolve a rule alike. D:add-workflow-object-state-trigger/5
 */
class expWorkflowKernelBindingFacts
{
    /**
     * @param eZContentObject $object
     * @param eZContentObjectVersion $version
     * @param string $startState '' for the publish start, '<group>/<state>' for a state start
     * @return array class, paths, section, language, objectId, version, startState
     */
    public static function forVersion( eZContentObject $object, $version, $startState = '' )
    {
        $paths = array();
        foreach ( $object->assignedNodes() as $node )
            $paths[] = $node->attribute( 'path_string' );
        // First publish: no node exists yet, the locations are the version's assignments (parent paths).
        foreach ( $version->attribute( 'node_assignments' ) as $assignment )
        {
            $parent = eZContentObjectTreeNode::fetch( (int) $assignment->attribute( 'parent_node' ) );
            if ( $parent )
                $paths[] = $parent->attribute( 'path_string' );
        }
        $initial = $version->attribute( 'initial_language' );
        $language = is_object( $initial ) ? $initial->attribute( 'locale' ) : '';
        return array( 'class' => $object->attribute( 'class_identifier' ), 'paths' => $paths,
                      'section' => (int) $object->attribute( 'section_id' ), 'language' => (string) $language,
                      'objectId' => (int) $object->attribute( 'id' ), 'version' => (int) $version->attribute( 'version' ),
                      'startState' => (string) $startState );
    }
}
