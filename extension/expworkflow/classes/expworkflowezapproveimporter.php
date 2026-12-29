<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Imports the kernel approval event (ezapprove) as draft -> review -> published definitions with bindings.
 * Settings no definition can express are reported, not guessed. Subclasses (ezapprove2) override the hooks.
 * D:add-workflow-webhooks-and-importers/14
 */
class expWorkflowEzApproveImporter implements expWorkflowImporter
{
    public function source(): string
    {
        return 'ezapprove';
    }

    /** @return string[] event type names this importer reads */
    protected function eventTypes(): array
    {
        return array( 'ezapprove', 'event_ezapprove' );
    }

    /** Hook for subclasses: adjust the review stage / transitions, report extra settings. */
    protected function extend( array $definition, array $data, string $item, expWorkflowImportResult $result ): array
    {
        return $definition;
    }

    public function import( expWorkflowImportSource $in ): expWorkflowImportResult
    {
        $result = new expWorkflowImportResult();
        $source = $this->source();
        foreach ( $in->events() as $event )
        {
            if ( !in_array( (string) ( $event['type'] ?? '' ), $this->eventTypes(), true ) )
                continue;
            $data = (array) ( $event['data'] ?? array() );
            $id = (string) ( $data['id'] ?? $event['id'] ?? $event['workflow'] ?? '' );
            $item = "event {$id}";

            $languages = $this->languages( $in, (int) ( $data['data_int2'] ?? 0 ), $source, $item, $result );
            // languages the mask cannot hold (more than 62 of them) are stored by their code
            $codes = in_array( (string) ( $event['type'] ?? '' ), array( 'ezapprove', 'event_ezapprove' ), true ) ? expWorkflowKernelImportSource::languageCodes( $data ) : array();
            if ( $codes )
                $languages = array_values( array_unique( array_merge( array_diff( $languages, array( '' ) ), $codes ) ) );
            $this->reportUnsupported( $event, $data, $source, $item, $result );

            $name = expWorkflowImportRunner::identifier( $source, $id );
            $definition = $this->definition( $name, $id, $data );
            $result->addDefinition( $id, $this->extend( $definition, $data, $item, $result ) );

            foreach ( $this->sections( (string) ( $data['data_text1'] ?? '' ) ) as $section )
            {
                foreach ( $languages as $language )
                    $result->addBinding( array( 'definition' => $id, 'class' => '*', 'section' => $section, 'language' => $language ) );
            }
            $result->note( $source, $item, 'imported as draft, review, published' );
        }
        return $result;
    }

    protected function definition( string $identifier, string $id, array $data ): array
    {
        $assignee = array();
        $users = $this->list( (string) ( $data['data_text3'] ?? '' ) );
        $groups = $this->list( (string) ( $data['data_text4'] ?? '' ) );
        if ( $users )
            $assignee['users'] = $users;
        if ( $groups )
            $assignee['groups'] = $groups;
        $review = array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' );
        if ( $assignee )
            $review['assignee'] = $assignee;
        return array(
            'identifier' => $identifier,
            'name' => 'Approval ' . $id,
            'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                $review,
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'published', 'by' => 'person' ),
                array( 'id' => 'send_back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'comment' => 'required' ),
            ),
        );
    }

    private function reportUnsupported( array $event, array $data, string $source, string $item, expWorkflowImportResult $result ): void
    {
        $bad = expWorkflowImportResult::UNSUPPORTED;
        if ( trim( (string) ( $data['data_text2'] ?? '' ) ) !== '' )
            $result->note( $source, $item, 'groups that skip approval (data_text2) are not imported', $bad );
        if ( (int) ( $data['data_int3'] ?? 0 ) !== 0 )
            $result->note( $source, $item, 'the version option (data_int3, first version only / all but the first) is not imported', $bad );
        if ( isset( $event['multiplexer'] ) )
        {
            $conditions = (array) $event['multiplexer'];
            $names = array_map( 'strval', array_keys( $conditions ) === range( 0, count( $conditions ) - 1 ) ? $conditions : array_keys( $conditions ) );
            $other = array_diff( $names, array( 'class', 'section' ) );
            if ( $other )
                $result->note( $source, $item, 'inside a multiplexer with conditions beyond class and section (' . implode( ', ', $other ) . '), not imported', $bad );
        }
    }

    /** @return string[] language codes, '' once when the mask names none */
    private function languages( expWorkflowImportSource $in, int $mask, string $source, string $item, expWorkflowImportResult $result ): array
    {
        $mask &= ~1; // bit 0 is the kernel's always-language flag
        if ( $mask === 0 )
            return array( '' );
        $codes = array();
        foreach ( $in->rows( 'languages' ) as $row )
        {
            if ( ( (int) $row['mask'] & $mask ) !== 0 && (int) $row['mask'] !== 1 )
                $codes[] = (string) $row['locale'];
        }
        if ( !$codes )
        {
            $result->note( $source, $item, "language mask {$mask} (data_int2) cannot be mapped to languages; bound without language", expWorkflowImportResult::UNSUPPORTED );
            return array( '' );
        }
        return $codes;
    }

    /** @return int[] section ids, 0 (none) when empty */
    private function sections( string $text ): array
    {
        $ids = array_values( array_unique( array_map( 'intval', $this->list( $text ) ) ) );
        $ids = array_values( array_filter( $ids, static function ( $i ) { return $i > 0; } ) );
        return $ids ?: array( 0 );
    }

    /** @return string[] */
    private function list( string $text ): array
    {
        return array_values( array_filter( array_map( 'trim', explode( ',', $text ) ), static function ( $v ) { return $v !== ''; } ) );
    }
}
