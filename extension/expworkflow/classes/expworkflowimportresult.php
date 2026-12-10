<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * What an importer found: definitions (arrays in the milestone 1 format, keyed by a suggested name), bindings and
 * report lines. Plain data. D:add-workflow-webhooks-and-importers/13
 */
class expWorkflowImportResult
{
    const OK = 'ok';
    const UNSUPPORTED = 'unsupported';
    const ERROR = 'error';

    public $definitions = array();
    public $bindings = array();
    public $report = array();

    /** @param string $name suggested identifier part, e.g. the event id */
    /** @param string|null $identifier stored verbatim (a new version of that definition) instead of one derived from the name */
    public function addDefinition( string $name, array $definition, ?string $identifier = null ): void
    {
        $entry = array( 'name' => $name, 'definition' => $definition );
        if ( $identifier !== null )
            $entry['identifier'] = $identifier;
        $this->definitions[] = $entry;
    }

    public function addBinding( array $binding ): void
    {
        $this->bindings[] = $binding;
    }

    /** @param string $level self::OK, self::UNSUPPORTED (a setting no definition can express) or self::ERROR */
    public function note( string $source, string $item, string $message, string $level = self::OK ): void
    {
        $this->report[] = array( 'source' => $source, 'item' => $item, 'message' => $message, 'level' => $level );
    }
}
