<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The lookups expWorkflowValidator needs from the installation. One kernel implementation, one array-backed
 * implementation for tests (expWorkflowArrayEnvironment), so validation runs without a kernel.
 * D:add-workflow-definitions/1
 */
interface expWorkflowEnvironment
{
    /** @param int $roleId @return bool */
    public function roleExists( $roleId );

    /** @param int $groupId @return bool */
    public function userGroupExists( $groupId );

    /**
     * @param string $classIdentifier
     * @param string $attributeIdentifier
     * @return string|null The datatype string (e.g. 'ezdatetime') or null when the class has no such attribute.
     */
    public function attributeDatatype( $classIdentifier, $attributeIdentifier );

    /** @param string $identifier @return bool Whether a content class with this identifier exists. */
    public function classExists( $identifier );

    /** @return string[] The configured action names ([Actions] List[]). */
    public function actionNames();

    /** @param string $actionName @return bool Whether the action runs as a queue job (its registry class says isJob()). */
    public function isJobAction( $actionName );

    /** @return bool Whether expqueue is installed, so actions and timers can run. D:add-workflow-jobs-and-timers/8 */
    public function queueAvailable();

    /**
     * @param string $actionName
     * @param array $params The action entry without its `action` key.
     * @param array $definition The whole definition.
     * @param array|null $place Where the action sits: `place` (`on_enter`|`transition`) and `stage_kind` (on_enter only). D:add-workflow-review-options/7
     * @return string|null The action's own finding key, null when valid or when the action has no class. D:add-workflow-jobs-and-timers/1
     */
    public function validateAction( $actionName, array $params, array $definition, $place = null );

    /**
     * @param string $groupIdentifier
     * @param string|null $stateIdentifier null asks for the group only
     * @return bool Whether the object state group (and state) exists. D:add-workflow-object-state-trigger/9
     */
    public function stateExists( $groupIdentifier, $stateIdentifier = null );

    /** @return string[] Names of the webhooks (`expwf_hook`), enabled or not. D:add-workflow-inbound-callbacks/1 */
    public function hookNames();

    /** @return string[] Locales of the content languages. D:add-workflow-translation-join/2 */
    public function contentLanguages();

    /**
     * @param string $definitionIdentifier
     * @return string[] Identifiers of the classes bound by enabled rules to this definition ('*' rules left out).
     */
    public function boundClasses( $definitionIdentifier );
}
