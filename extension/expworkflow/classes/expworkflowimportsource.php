<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The raw data an importer reads. Kernel implementation and array fixture implement the same port.
 * D:add-workflow-webhooks-and-importers/11
 */
interface expWorkflowImportSource
{
    /** @return array[] workflow events with their rows, each array( 'workflow' => ..., 'type' => ..., 'data' => array ) */
    public function events(): array;

    /** @return array[] rows of a table-like collection such as 'wait_until_date', 'triggers', 'roles', 'user_groups' */
    public function rows( string $collection ): array;

    /** @return array settings (section => key => value) of an INI file given by explicit path; empty if absent */
    public function iniFile( string $path ): array;

    /** @return array[] object state groups, each array( 'identifier' => ..., 'states' => array( identifiers ) ) */
    public function stateGroups(): array;

    /** @return array|null body of the latest version of a definition bound to the class identifier, null if none */
    public function latestDefinitionForClass( string $class ): ?array;
}
