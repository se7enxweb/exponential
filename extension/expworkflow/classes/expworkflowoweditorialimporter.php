<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Imports OWEditorial: per `Workflows[]` entry one definition on the existing object state group. Stage ids are the
 * state identifiers, start is `FirstState`, `<from>[<to>]=<title>` is a person transition, `none` is the start stage.
 * Kinds are derived (draft, waiting before the published state, published, closed after it); when they cannot be,
 * the stage gets no kind, so the draft stays invalid for the editor. No class binding exists in the source.
 * D:add-workflow-webhooks-and-importers/14
 */
class expWorkflowOwEditorialImporter implements expWorkflowImporter
{
    const INI = 'settings/oweditorial.ini';

    public function source(): string
    {
        return 'oweditorial';
    }

    public function import( expWorkflowImportSource $in ): expWorkflowImportResult
    {
        $result = new expWorkflowImportResult();
        $ini = $in->iniFile( self::INI );
        $workflows = array_values( array_filter( (array) ( $ini['Workflows']['Workflows'] ?? array() ), 'is_string' ) );
        if ( !$workflows )
        {
            $result->note( $this->source(), self::INI, 'no Workflows[] entry, nothing to import', expWorkflowImportResult::UNSUPPORTED );
            return $result;
        }
        $groups = array();
        foreach ( $in->stateGroups() as $group )
            $groups[(string) ( $group['identifier'] ?? '' )] = array_map( 'strval', (array) ( $group['states'] ?? array() ) );

        foreach ( $workflows as $group )
        {
            if ( !isset( $groups[$group] ) )
            {
                $result->note( $this->source(), $group, "object state group '{$group}' does not exist, nothing imported", expWorkflowImportResult::ERROR );
                continue;
            }
            $this->importWorkflow( $group, $groups[$group], (array) ( $ini[$group] ?? array() ), $result );
        }
        $this->reportSections( $ini, $result );
        return $result;
    }

    private function importWorkflow( string $group, array $states, array $section, expWorkflowImportResult $result ): void
    {
        $source = $this->source();
        $first = (string) ( $section['FirstState'] ?? '' );
        if ( $first === '' || !in_array( $first, $states, true ) )
        {
            $result->note( $source, $group, "FirstState '{$first}' is not a state of the group, nothing imported", expWorkflowImportResult::ERROR );
            return;
        }
        if ( !in_array( 'none', $states, true ) )
            $result->note( $source, $group, "state 'none' is missing in the group, OWEditorial needs it for new objects", expWorkflowImportResult::UNSUPPORTED );

        $map = static function ( $state ) use ( $first ) { return $state === 'none' ? $first : $state; };
        $edges = array();
        foreach ( $section as $from => $targets )
        {
            if ( $from === 'FirstState' )
                continue;
            if ( !is_array( $targets ) )
            {
                $result->note( $source, "{$group}, {$from}", 'key is not a transition <from>[<to>]=<title>, not imported', expWorkflowImportResult::UNSUPPORTED );
                continue;
            }
            foreach ( $targets as $to => $title )
            {
                $to = (string) $to;
                if ( !in_array( (string) $from, $states, true ) || !in_array( $to, $states, true ) )
                {
                    $result->note( $source, "{$group}, {$from}[{$to}]", 'transition names a state outside the group, not imported', expWorkflowImportResult::UNSUPPORTED );
                    continue;
                }
                $a = $map( (string) $from );
                $b = $map( $to );
                if ( $a === $b )
                    continue;
                $edges[] = array( $a, $b, (string) $title );
            }
        }

        $published = '';
        foreach ( array( 'published', 'online' ) as $name )
        {
            if ( in_array( $name, $states, true ) )
            {
                $published = $name;
                break;
            }
        }
        $kinds = $this->kinds( $first, $published, $edges );

        $stages = array();
        $underivable = array();
        foreach ( $states as $state )
        {
            if ( $state === 'none' )
                continue;
            $stage = array( 'id' => $state, 'name' => ucfirst( str_replace( '_', ' ', $state ) ) );
            if ( isset( $kinds[$state] ) )
                $stage['kind'] = $kinds[$state];
            else
                $underivable[] = $state;
            $stages[] = $stage;
        }
        $transitions = array();
        $submitted = false;
        foreach ( $edges as $edge )
        {
            $transition = array( 'id' => $edge[0] . '_' . $edge[1], 'name' => $edge[2], 'from' => $edge[0], 'to' => $edge[1], 'by' => 'person' );
            if ( $edge[0] === $first && !$submitted )
            {
                $transition['submit'] = true;
                $submitted = true;
            }
            $transitions[] = $transition;
        }

        $result->addDefinition( $group, array(
            'identifier' => expWorkflowImportRunner::identifier( $source, $group ),
            'name' => 'OWEditorial ' . $group,
            'start' => $first,
            'state_group' => $group,
            'stages' => $stages,
            'transitions' => $transitions,
        ) );
        if ( $underivable )
            $result->note( $source, $group, 'stage kind not derivable for ' . implode( ', ', $underivable ) . ' (published state ' . ( $published === '' ? 'missing' : "'{$published}'" ) . '); imported as an invalid draft, set the kinds in the editor', expWorkflowImportResult::UNSUPPORTED );
        else
            $result->note( $source, $group, 'imported with ' . count( $stages ) . ' stages on state group ' . $group . '; objects in state none are in stage ' . $first );
        $result->note( $source, $group, 'OWEditorial has no class binding; the administrator binds the definition' );
    }

    /**
     * @param array[] $edges array( from, to, title ), none already mapped to the start
     * @return array state => kind, only for derivable states
     */
    private function kinds( string $first, string $published, array $edges ): array
    {
        $kinds = array( $first => 'draft' );
        if ( $published === '' || $published === $first )
            return $kinds;
        $kinds[$published] = 'published';
        foreach ( $edges as $edge )
        {
            if ( $edge[1] === $published && !isset( $kinds[$edge[0]] ) )
                $kinds[$edge[0]] = 'waiting';
        }
        $after = array( $published => true );
        do
        {
            $grown = false;
            foreach ( $edges as $edge )
            {
                if ( isset( $after[$edge[0]] ) && !isset( $after[$edge[1]] ) )
                {
                    $after[$edge[1]] = true;
                    $grown = true;
                }
            }
        }
        while ( $grown );
        foreach ( array_keys( $after ) as $state )
        {
            if ( !isset( $kinds[$state] ) )
                $kinds[$state] = 'closed';
        }
        return $kinds;
    }

    private function reportSections( array $ini, expWorkflowImportResult $result ): void
    {
        $source = $this->source();
        foreach ( $ini as $name => $section )
        {
            if ( !is_array( $section ) )
                continue;
            if ( strpos( (string) $name, 'notifications_' ) === 0 )
                $result->note( $source, 'settings/oweditorial.ini [' . $name . ']', 'notification settings (Alert, Notifications[]) are not imported; notify on transitions is set in the editor', expWorkflowImportResult::UNSUPPORTED );
            elseif ( strpos( (string) $name, 'dashboard_' ) === 0 )
                $result->note( $source, 'settings/oweditorial.ini [' . $name . ']', 'dashboard settings (IgnoreState[], Classes[]) have no equivalent in a definition', expWorkflowImportResult::UNSUPPORTED );
        }
    }
}
