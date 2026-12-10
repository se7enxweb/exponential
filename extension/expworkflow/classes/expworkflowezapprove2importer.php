<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Imports the ezapprove2 event: as ezapprove, plus quorum, author selection and reviewer edits.
 * Event settings are translated to the ezapprove data keys, then the parent builds the definition.
 * D:add-workflow-webhooks-and-importers/14
 */
class expWorkflowEzApprove2Importer extends expWorkflowEzApproveImporter
{
    public function source(): string
    {
        return 'ezapprove2';
    }

    protected function eventTypes(): array
    {
        return array( 'ezapprove2', 'event_ezapprove2' );
    }

    public function import( expWorkflowImportSource $in ): expWorkflowImportResult
    {
        $events = array();
        foreach ( $in->events() as $event )
        {
            if ( in_array( (string) ( $event['type'] ?? '' ), $this->eventTypes(), true ) )
            {
                $data = (array) ( $event['data'] ?? array() );
                $sections = trim( (string) ( $data['selected_sections'] ?? '' ) );
                $event['data'] = $data + array(
                    'data_text1' => $sections === '-1' ? '' : $sections,
                    'data_text3' => (string) ( $data['approve_users'] ?? '' ),
                    'data_text4' => (string) ( $data['approve_groups'] ?? '' ),
                );
            }
            $events[] = $event;
        }
        $result = parent::import( new expWorkflowArrayImportSource( $events, $this->languageRows( $in ), array(), $in->stateGroups() ) );
        $this->reportIni( $in, $result );
        return $result;
    }

    protected function extend( array $definition, array $data, string $item, expWorkflowImportResult $result ): array
    {
        $bad = expWorkflowImportResult::UNSUPPORTED;
        $source = $this->source();
        if ( trim( (string) ( $data['selected_usergroups'] ?? '' ) ) !== '' )
            $result->note( $source, $item, 'groups that skip approval (selected_usergroups) are not imported', $bad );
        if ( (int) ( $data['allow_add_approver'] ?? 0 ) === 1 )
            $result->note( $source, $item, 'adding approvers during approval (allow_add_approver) is not imported', $bad );

        $users = $this->ids( (string) ( $data['approve_users'] ?? '' ) );
        $groups = $this->ids( (string) ( $data['approve_groups'] ?? '' ) );
        $num = (int) ( $data['num_approve_users'] ?? 0 );
        $all = (int) ( $data['require_all_approve'] ?? 0 );
        $options = array( 'reviewers_may_edit' => true );

        if ( (int) ( $data['approve_type'] ?? 0 ) === 1 )
        {
            if ( $groups )
            {
                $min = max( 1, $num );
                $options['author_selects'] = array( 'from_groups' => $groups, 'min' => $min, 'max' => max( $min, count( $groups ) ) );
            }
            else
                $result->note( $source, $item, 'author selection (approve_type 1) without approve_groups is not imported', $bad );
        }
        elseif ( $all === 1 )
        {
            if ( $users )
                $options['quorum'] = array( 'min' => count( $users ) );
            else
                $result->note( $source, $item, 'require_all_approve 1 without approve_users cannot be counted, no quorum imported', $bad );
        }
        elseif ( $all === 2 )
        {
            if ( $num >= 1 )
                $options['quorum'] = array( 'min' => $num );
            else
                $result->note( $source, $item, 'require_all_approve 2 without a positive num_approve_users, no quorum imported', $bad );
        }

        foreach ( $definition['transitions'] as $i => $transition )
        {
            if ( ( $transition['id'] ?? '' ) === 'approve' )
                $definition['transitions'][$i] = $transition + $options;
        }
        return $definition;
    }

    private function languageRows( expWorkflowImportSource $in ): array
    {
        return array( 'languages' => $in->rows( 'languages' ) );
    }

    private function reportIni( expWorkflowImportSource $in, expWorkflowImportResult $result ): void
    {
        $ini = $in->iniFile( 'settings/ezapprove2.ini' );
        foreach ( (array) ( $ini['ApproveSettings'] ?? array() ) as $key => $value )
        {
            if ( $value === '' || $value === array() || $value === null )
                continue;
            $result->note( $this->source(), 'settings/ezapprove2.ini', "[ApproveSettings] {$key} has no equivalent in a definition", expWorkflowImportResult::UNSUPPORTED );
        }
    }

    /** @return int[] */
    private function ids( string $text ): array
    {
        $ids = array_map( 'intval', array_filter( array_map( 'trim', explode( ',', $text ) ), static function ( $v ) { return $v !== ''; } ) );
        return array_values( array_filter( $ids, static function ( $i ) { return $i > 0; } ) );
    }
}
