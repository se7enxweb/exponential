<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Imports xrowworkflow (start/end dates per class from `[Settings] ReplaceObject{Published,Unpublished}WithField`):
 * a draft stage `queue` (hidden while a start date exists), published `online` and closed `offline`, timer
 * transitions on the date attributes with the actions `hide`/`unhide`. The existing state group `workflow_date` is
 * reused when the source has it. Per-object rows of the source table are data, not configuration, and are reported
 * as not imported. D:add-workflow-webhooks-and-importers/14
 */
class expWorkflowXrowWorkflowImporter implements expWorkflowImporter
{
    const INI = 'settings/xrowworkflow.ini';
    const GROUP = 'workflow_date';
    const KNOWN = array( 'ReceiverArray', 'DoNotValidateStartDate', 'OverwritePublishedOnDemand', 'ExcludeClassForReplaceObjectPublishedWithWorkflowValue', 'ReplaceObjectPublishedWithField', 'ReplaceObjectUnpublishedWithField' );

    public function source(): string
    {
        return 'xrowworkflow';
    }

    public function import( expWorkflowImportSource $in ): expWorkflowImportResult
    {
        $result = new expWorkflowImportResult();
        $source = $this->source();
        $ini = $in->iniFile( self::INI );
        $settings = (array) ( $ini['Settings'] ?? array() );
        $starts = array_filter( (array) ( $settings['ReplaceObjectPublishedWithField'] ?? array() ), 'is_string' );
        $ends = array_filter( (array) ( $settings['ReplaceObjectUnpublishedWithField'] ?? array() ), 'is_string' );
        $classes = array_values( array_unique( array_merge( array_keys( $starts ), array_keys( $ends ) ) ) );
        if ( !$classes )
        {
            $result->note( $source, self::INI, 'no ReplaceObject{Published,Unpublished}WithField[<class>] entry, nothing to import', expWorkflowImportResult::UNSUPPORTED );
        }
        $group = $this->group( $in );
        foreach ( $classes as $class )
        {
            $class = (string) $class;
            $this->importClass( $result, $class, $starts[$class] ?? null, $ends[$class] ?? null, $group, $class );
        }
        $this->reportUnsupported( $ini, $settings, $result );
        if ( $in->rows( 'xrowworkflow' ) )
            $result->note( $source, 'table xrowworkflow', 'per-object start/end/action rows are data and are not imported; the dates are read from the date attributes', expWorkflowImportResult::UNSUPPORTED );
        return $result;
    }

    /** @return bool the source's state group exists with the states a definition would use */
    protected function group( expWorkflowImportSource $in ): bool
    {
        foreach ( $in->stateGroups() as $group )
        {
            if ( ( $group['identifier'] ?? '' ) === self::GROUP && !array_diff( array( 'online', 'offline', 'queue' ), array_map( 'strval', (array) ( $group['states'] ?? array() ) ) ) )
                return true;
        }
        return false;
    }

    /**
     * @param string|null $start attribute holding the reveal date, null: visible at once
     * @param string|null $end attribute holding the hide date
     * @param string $name suggested identifier part
     */
    protected function importClass( expWorkflowImportResult $result, string $class, ?string $start, ?string $end, bool $group, string $name ): void
    {
        $source = $this->source();
        $queue = array( 'id' => 'queue', 'name' => 'Queue', 'kind' => 'draft' );
        $transitions = array();
        if ( $start !== null )
        {
            $queue['on_enter'] = array( array( 'action' => 'hide' ) );
            $transitions[] = array( 'id' => 'at_' . $start, 'from' => 'queue', 'to' => 'online', 'by' => 'timer',
                                    'at' => array( 'attribute' => $start, 'fallback' => 'now' ), 'actions' => array( array( 'action' => 'unhide' ) ) );
        }
        else
        {
            $transitions[] = array( 'id' => 'submit', 'from' => 'queue', 'to' => 'online', 'by' => 'person', 'submit' => true );
        }
        if ( $end !== null )
        {
            $transitions[] = array( 'id' => 'at_' . $end, 'from' => 'online', 'to' => 'offline', 'by' => 'timer',
                                    'at' => array( 'attribute' => $end, 'fallback' => 'never' ), 'actions' => array( array( 'action' => 'hide' ) ) );
        }
        else
        {
            // Without an end date `offline` would be unreachable (orphan stage); a person closes it.
            $transitions[] = array( 'id' => 'take_offline', 'from' => 'online', 'to' => 'offline', 'by' => 'person', 'actions' => array( array( 'action' => 'hide' ) ) );
        }
        $definition = array(
            'identifier' => expWorkflowImportRunner::identifier( $source, $name ),
            'name' => $this->title() . ' ' . $class,
            'start' => 'queue',
            'stages' => array( $queue, array( 'id' => 'online', 'name' => 'Online', 'kind' => 'published' ), array( 'id' => 'offline', 'name' => 'Offline', 'kind' => 'closed' ) ),
            'transitions' => $transitions,
        );
        if ( $group )
            $definition['state_group'] = self::GROUP;
        $result->addDefinition( $name, $definition );
        $result->addBinding( array( 'definition' => $name, 'class' => $class, 'section' => 0, 'language' => '' ) );
        $result->note( $source, $class, 'imported: ' . ( $start !== null ? "hidden until {$start}" : 'visible at once' ) . ( $end !== null ? ", offline at {$end}" : '' ) . ( $group ? ', state group ' . self::GROUP . ' reused' : '' ) );
    }

    protected function title(): string
    {
        return 'xrowworkflow';
    }

    private function reportUnsupported( array $ini, array $settings, expWorkflowImportResult $result ): void
    {
        $source = $this->source();
        foreach ( $settings as $key => $value )
        {
            if ( in_array( $key, array( 'ReplaceObjectPublishedWithField', 'ReplaceObjectUnpublishedWithField' ), true ) )
                continue;
            $known = in_array( $key, self::KNOWN, true );
            $result->note( $source, self::INI . " [Settings] {$key}", $known ? 'setting has no equivalent in a definition, not imported' : 'unknown key, not imported', expWorkflowImportResult::UNSUPPORTED );
        }
        foreach ( $ini as $name => $section )
        {
            if ( $name === 'Settings' )
                continue;
            $result->note( $source, self::INI . " [{$name}]", strpos( (string) $name, 'ReplaceObjectUnpublished_' ) === 0 ? 'DataTypeString rule has no equivalent in a definition, not imported' : 'unknown section, not imported', expWorkflowImportResult::UNSUPPORTED );
        }
    }
}
