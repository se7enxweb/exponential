<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Versioned storage of workflow definitions in expwf_definition. A saved version is never edited: saving always
 * adds a draft, publishing flips the status. D:add-workflow-definitions/4
 */
class expWorkflowDefinitionStore
{
    const DRAFT = 'draft';
    const PUBLISHED = 'published';
    const ARCHIVED = 'archived';

    /** @var eZDBInterface */
    protected $db;

    /** @var expWorkflowEnvironment */
    protected $environment;

    /** @var expWorkflowValidator */
    protected $validator;

    /**
     * @param eZDBInterface|null          $db          Default eZDB::instance(); tests pass a second connection.
     * @param expWorkflowEnvironment|null $environment Default the kernel environment.
     */
    public function __construct( $db = null, ?expWorkflowEnvironment $environment = null )
    {
        $this->db = $db ?: eZDB::instance();
        $this->environment = $environment ?: new expWorkflowKernelEnvironment();
        $this->validator = new expWorkflowValidator();
    }

    /**
     * Runs $work with eZDB exceptions switched on, so a failed statement is an exception and never a silent
     * result; the mode goes back to the standard one afterwards (eZDB has no getter). D:add-workflow-definitions/4
     */
    protected function withExceptions( $work )
    {
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        try
        {
            return $work();
        }
        finally
        {
            $this->db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
        }
    }

    /** A failed statement is an exception also where the driver only returns false (SQLite does). */
    protected static function run( $db, $sql )
    {
        if ( $db->query( $sql ) === false )
            throw new RuntimeException( 'expwf_definition statement failed: ' . $db->errorMessage() );
    }

    /**
     * Stores a new draft, numbered one above the highest version of its identifier. Stored even with findings.
     * A unique-index clash with a concurrent save is retried once with the next number, then it is an exception.
     * D:add-workflow-definitions/3
     *
     * @return array array( int $version, expWorkflowFinding[] $findings )
     * @throws Exception when the INSERT fails
     */
    public function save( expWorkflowDefinition $definition, $creatorId = 0 )
    {
        $identifier = $definition->identifier();
        $findings = $this->validator->validate( $definition, $this->environment );
        $db = $this->db;
        $now = time();
        $version = $this->withExceptions( function () use ( $db, $definition, $identifier, $creatorId, $now ) {
            $lastError = null;
            for ( $attempt = 0; $attempt < 2; ++$attempt )
            {
                $rows = $db->arrayQuery( "SELECT MAX(def_version) AS v FROM expwf_definition WHERE identifier = '" . $db->escapeString( $identifier ) . "'" );
                if ( $rows === false )
                    throw new RuntimeException( 'expwf_definition statement failed: ' . $db->errorMessage() );
                $version = ( $rows ? (int) $rows[0]['v'] : 0 ) + 1;
                try
                {
                    self::run( $db, 'INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('
                        . "'" . $db->escapeString( $identifier ) . "', $version, '" . self::DRAFT . "', '"
                        . $db->escapeString( $definition->name() ) . "', '" . $db->escapeString( $definition->toJson() ) . "', "
                        . (int) $creatorId . ", $now, $now)" );
                    return $version;
                }
                catch ( Exception $e )
                {
                    $lastError = $e;
                }
            }
            throw $lastError;
        } );
        return array( $version, $findings );
    }

    /**
     * Publishes a draft. Re-validates inside the transaction; a version with findings is refused and nothing
     * changes. If the connection already runs a transaction, publish() joins it and leaves commit and rollback to
     * the caller (a failure throws, the caller must roll back). D:add-workflow-definitions/3, D:add-workflow-definitions/4
     *
     * @return expWorkflowFinding[] empty when published, else the reasons for the refusal
     * @throws InvalidArgumentException when the version does not exist or is not a draft
     * @throws Exception when a statement fails (the transaction is rolled back if publish() opened it)
     */
    public function publish( $identifier, $version )
    {
        $db = $this->db;
        $id = $db->escapeString( $identifier );
        $findings = $this->withExceptions( function () use ( $db, $id, $identifier, $version ) {
            $own = $db->transactionCounter() === 0;
            if ( $own )
                $db->begin();
            try
            {
                $lock = expWorkflowSchema::engineOf( $db ) === 'mysql' ? ' FOR UPDATE' : '';
                // MySQL: lock every row of the identifier first, so concurrent publishes queue up
                $rows = $db->arrayQuery( "SELECT def_version, status, body FROM expwf_definition WHERE identifier = '$id'$lock" );
                if ( $rows === false )
                    throw new RuntimeException( 'expwf_definition statement failed: ' . $db->errorMessage() );
                $mine = null;
                foreach ( $rows as $row )
                {
                    if ( (int) $row['def_version'] === (int) $version )
                        $mine = $row;
                }
                if ( !$mine || $mine['status'] !== self::DRAFT )
                    throw new InvalidArgumentException( "Version $version of '$identifier' is not a draft" );
                $findings = $this->validator->validate( expWorkflowDefinition::fromJson( $mine['body'] ), $this->environment );
                if ( $findings )
                {
                    if ( $own )
                        $db->rollback();
                    return $findings;
                }
                $now = time();
                self::run( $db, "UPDATE expwf_definition SET status = '" . self::ARCHIVED . "', modified = $now WHERE identifier = '$id' AND status = '" . self::PUBLISHED . "'" );
                self::run( $db, "UPDATE expwf_definition SET status = '" . self::PUBLISHED . "', modified = $now WHERE identifier = '$id' AND def_version = " . (int) $version );
                if ( $own )
                    $db->commit();
            }
            catch ( Exception $e )
            {
                if ( $own )
                    $db->rollback();
                throw $e;
            }
            return array();
        } );
        if ( !$findings )
            $this->withExceptions( function () use ( $id ) { $this->enforceSinglePublished( $id ); } );
        return $findings;
    }

    /**
     * "At most one published" is no portable unique index. Two transactions on different rows can both commit;
     * this re-read keeps the highest published version and archives the rest. D:add-workflow-definitions/4
     */
    protected function enforceSinglePublished( $escapedIdentifier )
    {
        $rows = $this->db->arrayQuery( "SELECT def_version FROM expwf_definition WHERE identifier = '$escapedIdentifier' AND status = '" . self::PUBLISHED . "' ORDER BY def_version DESC" );
        if ( count( $rows ) < 2 )
            return;
        $keep = (int) $rows[0]['def_version'];
        self::run( $this->db, "UPDATE expwf_definition SET status = '" . self::ARCHIVED . "', modified = " . time()
            . " WHERE identifier = '$escapedIdentifier' AND status = '" . self::PUBLISHED . "' AND def_version <> $keep" );
    }

    /**
     * Deletes a draft that no instance references and that is not the last version of its identifier. The check and the
     * DELETE run in one transaction with the identifier's rows locked (MySQL), so a concurrent publish cannot slip
     * between them; the DELETE itself only matches a draft. Instances only ever pin a draft through the migrator's
     * move(), which locks the target row the same way before it re-pins. Joins a caller's transaction like publish().
     *
     * @return bool whether the version is gone; false (nothing changed) for a published, archived, missing,
     *              referenced or only version
     * @throws Exception when a statement fails (the transaction is rolled back if deleteDraft() opened it)
     */
    public function deleteDraft( $identifier, $version )
    {
        $db = $this->db;
        $id = $db->escapeString( $identifier );
        return $this->withExceptions( function () use ( $db, $id, $version ) {
            $own = $db->transactionCounter() === 0;
            if ( $own )
                $db->begin();
            try
            {
                $lock = expWorkflowSchema::engineOf( $db ) === 'mysql' ? ' FOR UPDATE' : '';
                $rows = $db->arrayQuery( "SELECT id, def_version, status FROM expwf_definition WHERE identifier = '$id'$lock" );
                if ( $rows === false )
                    throw new RuntimeException( 'expwf_definition statement failed: ' . $db->errorMessage() );
                $mine = null;
                foreach ( $rows as $row )
                {
                    if ( (int) $row['def_version'] === (int) $version )
                        $mine = $row;
                }
                $refused = !$mine || $mine['status'] !== self::DRAFT || count( $rows ) < 2;
                if ( !$refused )
                {
                    // Locks the matching index range on MySQL, so no instance can be added while the row goes.
                    $used = $db->arrayQuery( 'SELECT id FROM expwf_instance WHERE definition_id = ' . (int) $mine['id'] . $lock );
                    if ( $used === false )
                        throw new RuntimeException( 'expwf_instance statement failed: ' . $db->errorMessage() );
                    $refused = count( $used ) > 0;
                }
                if ( !$refused )
                    self::run( $db, 'DELETE FROM expwf_definition WHERE id = ' . (int) $mine['id'] . " AND status = '" . self::DRAFT . "'" );
                if ( $own )
                    $refused ? $db->rollback() : $db->commit();
            }
            catch ( Exception $e )
            {
                if ( $own )
                    $db->rollback();
                throw $e;
            }
            return !$refused;
        } );
    }

    /** Archives a published version; other statuses are left alone. @return bool whether the version is archived afterwards (also true if it already was) */
    public function archive( $identifier, $version )
    {
        $db = $this->db;
        self::run( $db, "UPDATE expwf_definition SET status = '" . self::ARCHIVED . "', modified = " . time()
            . " WHERE identifier = '" . $db->escapeString( $identifier ) . "' AND def_version = " . (int) $version . " AND status = '" . self::PUBLISHED . "'" );
        $rows = $db->arrayQuery( "SELECT status FROM expwf_definition WHERE identifier = '" . $db->escapeString( $identifier ) . "' AND def_version = " . (int) $version );
        return $rows && $rows[0]['status'] === self::ARCHIVED;
    }

    /**
     * @param string   $identifier
     * @param int|null $version null for the published version
     * @return array|null The row (id, identifier, def_version, status, name, body, ...) or null.
     */
    public function fetch( $identifier, $version = null )
    {
        $db = $this->db;
        $where = "identifier = '" . $db->escapeString( $identifier ) . "'"
            . ( $version === null ? " AND status = '" . self::PUBLISHED . "'" : ' AND def_version = ' . (int) $version );
        $rows = $db->arrayQuery( "SELECT * FROM expwf_definition WHERE $where ORDER BY def_version DESC", array( 'limit' => 1 ) );
        return $rows ? $rows[0] : null;
    }

    /** @return array[] All versions, by identifier then version number descending; optionally of one identifier. */
    public function listVersions( $identifier = null )
    {
        $db = $this->db;
        $where = $identifier === null ? '' : " WHERE identifier = '" . $db->escapeString( $identifier ) . "'";
        return $db->arrayQuery( "SELECT id, identifier, def_version, status, name, creator_id, created, modified FROM expwf_definition$where ORDER BY identifier, def_version DESC" );
    }
}
