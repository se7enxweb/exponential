<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Imports the kernel wait-until-date event: per class/attribute pair a waiting stage `scheduled` with a timer
 * transition on the attribute (fallback `now`) before `published`. Merged into the latest definition bound to the
 * class, else a new draft -> scheduled -> published. Rows of 'wait_until_date': workflow_event_id, class,
 * attribute, datatype. D:add-workflow-webhooks-and-importers/14
 */
class expWorkflowEzWaitUntilDateImporter implements expWorkflowImporter
{
    public function source(): string
    {
        return 'ezwaituntildate';
    }

    public function import( expWorkflowImportSource $in ): expWorkflowImportResult
    {
        $result = new expWorkflowImportResult();
        $source = $this->source();
        $rows = $in->rows( 'wait_until_date' );
        foreach ( $in->events() as $event )
        {
            if ( !in_array( (string) ( $event['type'] ?? '' ), array( 'ezwaituntildate', 'event_ezwaituntildate' ), true ) )
                continue;
            $data = (array) ( $event['data'] ?? array() );
            $id = (string) ( $data['id'] ?? $event['id'] ?? $event['workflow'] ?? '' );
            $item = "event {$id}";
            if ( (int) ( $data['data_int1'] ?? 0 ) !== 0 )
                $result->note( $source, $item, 'modify publish date (data_int1) is not imported', expWorkflowImportResult::UNSUPPORTED );

            $pairs = 0;
            foreach ( $rows as $row )
            {
                if ( (string) ( $row['workflow_event_id'] ?? '' ) !== $id )
                    continue;
                $pairs++;
                $class = (string) ( $row['class'] ?? '' );
                $attribute = (string) ( $row['attribute'] ?? '' );
                $pair = "{$item}, {$class}/{$attribute}";
                $datatype = (string) ( $row['datatype'] ?? '' );
                if ( !in_array( $datatype, array( 'ezdate', 'ezdatetime' ), true ) )
                {
                    $result->note( $source, $pair, "attribute of datatype '{$datatype}' is reported, only ezdate and ezdatetime are imported", expWorkflowImportResult::UNSUPPORTED );
                    continue;
                }
                $this->importPair( $in, $result, $class, $attribute, $pair );
            }
            if ( $pairs === 0 )
                $result->note( $source, $item, 'no class/attribute pairs, nothing to import', expWorkflowImportResult::UNSUPPORTED );
        }
        return $result;
    }

    private function importPair( expWorkflowImportSource $in, expWorkflowImportResult $result, string $class, string $attribute, string $pair ): void
    {
        $source = $this->source();
        $timer = array( 'id' => 'at_' . $attribute, 'from' => 'scheduled', 'to' => 'published', 'by' => 'timer',
                        'at' => array( 'attribute' => $attribute, 'fallback' => 'now' ) );
        $existing = $in->latestDefinitionForClass( $class );
        if ( $existing === null )
        {
            $name = $class . '_' . $attribute;
            $definition = array(
                'identifier' => expWorkflowImportRunner::identifier( $source, $name ),
                'name' => 'Wait until date ' . $class . '/' . $attribute,
                'start' => 'draft',
                'stages' => array(
                    array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                    array( 'id' => 'scheduled', 'name' => 'Scheduled', 'kind' => 'waiting' ),
                    array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
                ),
                'transitions' => array(
                    array( 'id' => 'submit', 'from' => 'draft', 'to' => 'scheduled', 'by' => 'person', 'submit' => true ),
                    $timer,
                ),
            );
            $result->addDefinition( $name, $definition );
            $result->addBinding( array( 'definition' => $name, 'class' => $class, 'section' => 0, 'language' => '' ) );
            $result->note( $source, $pair, 'imported as draft, scheduled, published' );
            return;
        }

        $stages = array_column( (array) ( $existing['stages'] ?? array() ), 'id' );
        if ( in_array( 'scheduled', $stages, true ) )
        {
            $result->note( $source, $pair, 'definition ' . ( $existing['identifier'] ?? '' ) . ' already has a stage scheduled, not merged', expWorkflowImportResult::UNSUPPORTED );
            return;
        }
        $existing['stages'][] = array( 'id' => 'scheduled', 'name' => 'Scheduled', 'kind' => 'waiting' );
        foreach ( $existing['transitions'] as &$transition )
        {
            if ( ( $transition['to'] ?? null ) === 'published' )
                $transition['to'] = 'scheduled';
        }
        unset( $transition );
        $existing['transitions'][] = $timer;
        $result->addDefinition( $class, $existing, (string) $existing['identifier'] ); // merge: keep the identifier. D:add-workflow-webhooks-and-importers/13
        $result->note( $source, $pair, 'merged into ' . ( $existing['identifier'] ?? '' ) . ' as a new draft version: transitions into published now lead to scheduled' );
    }
}
