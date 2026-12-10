<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Array-backed expWorkflowEnvironment for tests and tools that have no kernel.
 * D:add-workflow-definitions/1
 */
class expWorkflowArrayEnvironment implements expWorkflowEnvironment
{
    /** @var array */
    protected $data;

    /**
     * @param array $data Keys: roles (int[]), groups (int[]), attributes (class => attribute => datatype),
     *                    actions (string[]), jobActions (string[], subset of actions),
     *                    queue (bool, default true), actionObjects (name => expWorkflowAction), bound (definition identifier => class identifiers),
     *                    stateGroups (group identifier => state identifiers),
     *                    classes (string[], default: the classes named in attributes),
     *                    hooks (string[], hook names), languages (string[], content language locales).
     */
    public function __construct( array $data = array() )
    {
        $this->data = $data + array( 'roles' => array(), 'groups' => array(), 'attributes' => array(), 'actions' => array(), 'jobActions' => array(), 'bound' => array(), 'queue' => true, 'actionObjects' => array(), 'stateGroups' => array(), 'hooks' => array(), 'languages' => array() );
    }

    public function roleExists( $roleId )
    {
        return in_array( (int) $roleId, array_map( 'intval', $this->data['roles'] ), true );
    }

    public function userGroupExists( $groupId )
    {
        return in_array( (int) $groupId, array_map( 'intval', $this->data['groups'] ), true );
    }

    public function attributeDatatype( $classIdentifier, $attributeIdentifier )
    {
        return $this->data['attributes'][$classIdentifier][$attributeIdentifier] ?? null;
    }

    public function classExists( $identifier )
    {
        $known = array_key_exists( 'classes', $this->data ) ? $this->data['classes'] : array_keys( $this->data['attributes'] );
        return in_array( (string) $identifier, array_map( 'strval', $known ), true );
    }

    public function actionNames()
    {
        return array_values( $this->data['actions'] );
    }

    public function isJobAction( $actionName )
    {
        return in_array( $actionName, $this->data['jobActions'], true );
    }

    public function queueAvailable()
    {
        return (bool) $this->data['queue'];
    }

    public function validateAction( $actionName, array $params, array $definition, $place = null )
    {
        $action = $this->data['actionObjects'][$actionName] ?? null;
        if ( !$action instanceof expWorkflowAction )
            return null;
        return is_array( $place ) && method_exists( $action, 'validateAt' ) ? $action->validateAt( $params, $definition, $place ) : $action->validate( $params, $definition );
    }

    public function stateExists( $groupIdentifier, $stateIdentifier = null )
    {
        if ( !isset( $this->data['stateGroups'][$groupIdentifier] ) )
            return false;
        return $stateIdentifier === null || in_array( $stateIdentifier, $this->data['stateGroups'][$groupIdentifier], true );
    }

    public function hookNames()
    {
        return array_values( $this->data['hooks'] );
    }

    public function contentLanguages()
    {
        return array_values( $this->data['languages'] );
    }

    public function boundClasses( $definitionIdentifier )
    {
        return array_values( $this->data['bound'][$definitionIdentifier] ?? array() );
    }
}
