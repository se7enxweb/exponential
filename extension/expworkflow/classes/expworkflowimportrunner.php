<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Runs one importer: derives identifiers, detects unchanged drafts, prints a dry run or stores drafts and disabled
 * bindings through two injected ports. D:add-workflow-webhooks-and-importers/13
 */
class expWorkflowImportRunner
{
    private $importer;
    private $latest;
    private $out;
    private $saveDefinition;
    private $saveBinding;

    /**
     * @param callable $latest fn( string $identifier ): ?array, the body of the latest stored version or null
     * @param callable|null $out fn( string $line ), defaults to echo
     * @param callable|null $saveDefinition fn( string $identifier, array $body ): array( int $version, array $findings ), writing mode only
     * @param callable|null $saveBinding fn( array $binding ): void, writing mode only; receives enabled=false
     */
    public function __construct( expWorkflowImporter $importer, callable $latest, ?callable $out = null,
                                 ?callable $saveDefinition = null, ?callable $saveBinding = null )
    {
        $this->saveDefinition = $saveDefinition;
        $this->saveBinding = $saveBinding;
        $this->importer = $importer;
        $this->latest = $latest;
        $this->out = $out ?? function ( $line ) { echo $line, "\n"; };
    }

    /** @return string <source>_<name> lower-cased, [^a-z0-9_] replaced, at most 30 characters, starting with a letter */
    public static function identifier( string $source, string $name ): string
    {
        $id = strtolower( $source . '_' . $name );
        $id = trim( preg_replace( '/[^a-z0-9_]+/', '_', $id ), '_' );
        if ( $id === '' || !ctype_alpha( $id[0] ) )
            $id = 'i_' . $id;
        $id = rtrim( substr( $id, 0, 30 ), '_' );
        if ( !preg_match( '/^[a-z][a-z0-9_]{0,29}\z/', $id ) )
            throw new InvalidArgumentException( "cannot derive an identifier from '{$source}', '{$name}'" );
        return $id;
    }

    /** @return int exit code per D13: 0 imported or nothing, 1 error, 2 only unsupported settings (nothing importable) */
    public static function exitCode( expWorkflowImportResult $result ): int
    {
        $levels = array_column( $result->report, 'level' );
        if ( in_array( expWorkflowImportResult::ERROR, $levels, true ) )
            return 1;
        if ( !$result->definitions && in_array( expWorkflowImportResult::UNSUPPORTED, $levels, true ) )
            return 2;
        return 0;
    }

    /** Prints definitions (JSON), bindings (stored disabled) and report; stores nothing. @return int exit code */
    public function dryRun( expWorkflowImportSource $in, string $siteaccess ): int
    {
        $out = $this->out;
        $source = $this->importer->source();
        $result = $this->importer->import( $in );
        $out( "Dry run: siteaccess {$siteaccess}, source {$source}, nothing is stored" );

        $ids = array();
        foreach ( $result->definitions as $entry )
        {
            $id = $entry['identifier'] ?? self::identifier( $source, $entry['name'] );
            $ids[$entry['name']] = $id;
            $previous = call_user_func( $this->latest, $id );
            $state = $previous !== null && $previous == ( array( 'identifier' => $id ) + $entry['definition'] ) ? 'unchanged' : ( $previous === null ? 'new' : 'new version' );
            $out( "Definition {$id} ({$state}):" );
            $out( json_encode( $entry['definition'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        }
        foreach ( $result->bindings as $binding )
        {
            $binding['enabled'] = false; // Stored disabled. D:add-workflow-webhooks-and-importers/13
            if ( isset( $binding['definition'], $ids[$binding['definition']] ) )
                $binding['definition'] = $ids[$binding['definition']];
            $out( 'Binding (disabled): ' . json_encode( $binding, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        }
        foreach ( $result->report as $line )
            $out( "Report: [{$line['source']}] {$line['item']}: {$line['message']}" );

        return self::exitCode( $result );
    }

    /**
     * Stores each changed definition as a new draft and each binding disabled; touches no kernel table (the ports
     * only reach the extension's tables). An unchanged body is not stored again; its bindings are still stored.
     * @return int exit code
     */
    public function write( expWorkflowImportSource $in, string $siteaccess ): int
    {
        if ( $this->saveDefinition === null || $this->saveBinding === null )
            throw new BadMethodCallException( 'writing mode needs a definition and a binding port' );
        $out = $this->out;
        $source = $this->importer->source();
        $result = $this->importer->import( $in );
        $out( "Import: siteaccess {$siteaccess}, source {$source}" );

        $ids = array();
        $unchanged = array();
        foreach ( $result->definitions as $entry )
        {
            $id = $entry['identifier'] ?? self::identifier( $source, $entry['name'] );
            $ids[$entry['name']] = $id;
            $previous = call_user_func( $this->latest, $id );
            if ( $previous !== null && $previous == ( array( 'identifier' => $id ) + $entry['definition'] ) )
            {
                $unchanged[$id] = true; // Its bindings were stored by the earlier run: no duplicates.
                $out( "Definition {$id}: unchanged, not stored" );
                continue;
            }
            $body = array( 'identifier' => $id ) + $entry['definition'];
            list( $version, $findings ) = call_user_func( $this->saveDefinition, $id, $body );
            $out( "Definition {$id}: stored as draft version {$version}" . ( $findings ? ', ' . count( $findings ) . ' finding(s), publish is refused until fixed' : '' ) );
        }
        foreach ( $result->bindings as $binding )
        {
            $binding['enabled'] = false; // Stored disabled. D:add-workflow-webhooks-and-importers/13
            if ( isset( $binding['definition'], $ids[$binding['definition']] ) )
                $binding['definition'] = $ids[$binding['definition']];
            if ( isset( $unchanged[$binding['definition'] ?? ''] ) )
                continue;
            call_user_func( $this->saveBinding, $binding );
            $out( 'Binding stored (disabled): ' . json_encode( $binding, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        }
        foreach ( $result->report as $line )
            $out( "Report: [{$line['source']}] {$line['item']}: {$line['message']}" );

        return self::exitCode( $result );
    }
}
