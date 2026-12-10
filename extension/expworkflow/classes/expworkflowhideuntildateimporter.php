<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Imports hideuntildate: per class/attribute pair of its event (rows of 'wait_until_date': workflow_event_id, class,
 * attribute, datatype) the object is hidden in `queue` until the date attribute, then unhidden in `online`. Same
 * stages and actions as xrowworkflow without an end date. D:add-workflow-webhooks-and-importers/14
 */
class expWorkflowHideUntilDateImporter extends expWorkflowXrowWorkflowImporter
{
    public function source(): string
    {
        return 'hideuntildate';
    }

    protected function title(): string
    {
        return 'Hide until date';
    }

    public function import( expWorkflowImportSource $in ): expWorkflowImportResult
    {
        $result = new expWorkflowImportResult();
        $source = $this->source();
        $rows = $in->rows( 'wait_until_date' );
        $group = $this->group( $in );
        foreach ( $in->events() as $event )
        {
            if ( !in_array( (string) ( $event['type'] ?? '' ), array( 'hideuntildate', 'event_hideuntildate' ), true ) )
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
                $datatype = (string) ( $row['datatype'] ?? '' );
                if ( !in_array( $datatype, array( 'ezdate', 'ezdatetime' ), true ) )
                {
                    $result->note( $source, "{$item}, {$class}/{$attribute}", "attribute of datatype '{$datatype}' is reported, only ezdate and ezdatetime are imported", expWorkflowImportResult::UNSUPPORTED );
                    continue;
                }
                $this->importClass( $result, $class, $attribute, null, $group, $class . '_' . $attribute );
            }
            if ( $pairs === 0 )
                $result->note( $source, $item, 'no class/attribute pairs, nothing to import', expWorkflowImportResult::UNSUPPORTED );
        }
        return $result;
    }
}
