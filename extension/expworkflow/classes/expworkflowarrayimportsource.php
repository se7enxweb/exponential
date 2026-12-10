<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Array-backed import source for fixtures. D:add-workflow-webhooks-and-importers/11
 */
class expWorkflowArrayImportSource implements expWorkflowImportSource
{
    private $events;
    private $rows;
    private $ini;
    private $groups;
    private $definitions;

    /** @param array $ini path => parsed settings
     *  @param array $definitions class identifier => body of the latest bound definition */
    public function __construct( array $events = array(), array $rows = array(), array $ini = array(), array $groups = array(), array $definitions = array() )
    {
        $this->definitions = $definitions;
        $this->events = $events;
        $this->rows = $rows;
        $this->ini = $ini;
        $this->groups = $groups;
    }

    public function events(): array
    {
        return $this->events;
    }

    public function rows( string $collection ): array
    {
        return $this->rows[$collection] ?? array();
    }

    public function iniFile( string $path ): array
    {
        return $this->ini[$path] ?? array();
    }

    public function stateGroups(): array
    {
        return $this->groups;
    }

    public function latestDefinitionForClass( string $class ): ?array
    {
        return $this->definitions[$class] ?? null;
    }
}
