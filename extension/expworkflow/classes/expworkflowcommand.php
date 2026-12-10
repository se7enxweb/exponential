<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The commands ./console ext:expworkflow:<name> (extension/expworkflow/bin/php/<name>.php); each file only calls
 * expWorkflowCommand::main( '<name>' ). Exit codes: 0 success, 1 failure or a bad argument.
 */
class expWorkflowCommand
{
    /** How many ended instances `show` prints after the running one */
    const SHOW_ENDED = 5;

    /** @var eZCLI */
    protected $cli;

    /** @var eZScript */
    protected $script;

    /** @var array */
    protected $options = array();

    /** The option specs and help of each command */
    const COMMANDS = array(
        'install-schema' => array( 'Creates or upgrades the tables of expworkflow (idempotent) and reports what is missing.',
                                   '[install][check][print:][write-files]',
                                   array( 'install' => 'create the missing tables, columns and indexes (the default)',
                                          'check' => 'only report what is missing, change nothing',
                                          'print' => 'print the SQL of mysql, postgresql, sqlite or oracle',
                                          'write-files' => 'rewrite share/db_schema.dba and sql/*/schema*' ) ),
        'install-gate' => array( 'Puts the publish gate event into the content/publish/before workflow, or with --operations the change gate into the delete, move, hide or removelocation workflow, and with register the account gate into the user/register and user/activation workflows (idempotent). Without --operations and with [PublishGate] ReviewRelease it also puts the publish gate into the content/hide/before workflow.',
                                 '[check][operations:]',
                                 array( 'check' => 'only report problems (gate missing or twice, system user, event type or hide operation (ReviewRelease) not available, change operation or user_activation not in AvailableOperationList[]), change nothing; also reports every operation that has a binding rule or an installed gate; with --operations the publish gate is left out, the system user is still checked',
                                        'operations' => 'comma list of delete, move, hide, removelocation, register: install the change gate for these instead of the publish gate (kernel views then call them through the operation handler); register installs the account gate on user/register and user/activation' ) ),
        'import-definition' => array( 'Stores a workflow definition (JSON file) as a new draft version, optionally publishes it.',
                                      '[file:][publish]',
                                      array( 'file' => 'path of the definition JSON file',
                                             'publish' => 'publish the stored draft (refused with findings)' ) ),
        'start' => array( 'Starts the bound workflow for a content object version as a user (permission as a web request).',
                          '[object:][version:][user:]',
                          array( 'object' => 'content object id',
                                 'version' => 'object version number',
                                 'user' => 'user (content object) id; default the workflow system user' ) ),
        'fire' => array( 'Fires a person transition of a running instance as a user (permission as a web request).',
                         '[instance:][transition:][user:][note:]',
                         array( 'instance' => 'uuid of the instance',
                                'transition' => 'transition id',
                                'user' => 'user (content object) id',
                                'note' => 'comment for the history' ) ),
        'show' => array( 'Shows the instances of an object, running first, then the ended ones (stage, status and history).',
                         '[object:][version:]',
                         array( 'object' => 'content object id',
                                'version' => 'object version number; default every version of the object' ) ),
        'migrate' => array( 'Moves running instances of a workflow to a newer definition version.',
                            '[identifier:][to:][dry-run][user:]',
                            array( 'identifier' => 'workflow identifier',
                                   'to' => 'target definition version',
                                   'dry-run' => 'only report what would move, change nothing',
                                   'user' => 'user id for the history entry; default the workflow system user' ) ),
        'import' => array( 'Reads the settings of a kernel or third-party workflow extension and stores them as draft definitions with disabled bindings.',
                           '[from:][dry-run]',
                           array( 'from' => 'source: ' . 'ezapprove, ezwaituntildate, ezapprove2, oweditorial, xrowworkflow or hideuntildate',
                                  'dry-run' => 'only print definitions, bindings and the report, store nothing' ) ),
        'cancel' => array( 'Cancels a running instance: cancel <uuid> [--comment=...]. The instance ends cancelled, its timers and the job it waits for are cancelled, its version becomes a draft again.',
                           '[comment:]',
                           array( 'comment' => 'comment for the history' ) ),
    );

    /** --from value => importer class. D:add-workflow-webhooks-and-importers/14 */
    const IMPORTERS = array(
        'ezapprove' => 'expWorkflowEzApproveImporter',
        'ezwaituntildate' => 'expWorkflowEzWaitUntilDateImporter',
        'ezapprove2' => 'expWorkflowEzApprove2Importer',
        'oweditorial' => 'expWorkflowOwEditorialImporter',
        'xrowworkflow' => 'expWorkflowXrowWorkflowImporter',
        'hideuntildate' => 'expWorkflowHideUntilDateImporter',
    );

    /** @return string[] the valid --from values */
    public static function importSources(): array
    {
        return array_keys( self::IMPORTERS );
    }

    /**
     * @return array array( class or null, error line or null ): a missing or unknown value and an importer class that
     *               does not exist yet are errors (exit 1), not a silent empty import
     */
    public static function resolveImporter( $from ): array
    {
        $valid = implode( ', ', self::importSources() );
        if ( !is_string( $from ) || $from === '' )
            return array( null, "FAIL missing option(s): --from (one of $valid)" );
        if ( !isset( self::IMPORTERS[$from] ) )
            return array( null, "FAIL unknown source $from (one of $valid)" );
        $class = self::IMPORTERS[$from];
        if ( !class_exists( $class ) )
            return array( null, "FAIL source $from is not available yet ($class is missing)" );
        return array( $class, null );
    }

    /**
     * The entry point of bin/php/<name>.php.
     *
     * @param string $name
     */
    public static function main( $name )
    {
        $command = new self();
        exit( $command->start( $name ) );
    }

    /** @return int exit code */
    public function start( $name )
    {
        if ( !isset( self::COMMANDS[$name] ) )
        {
            fwrite( STDERR, "FAIL unknown command $name\n" );
            return 1;
        }
        list( $description, $spec, $help ) = self::COMMANDS[$name];
        $this->cli = eZCLI::instance();
        $this->script = eZScript::instance( array( 'description' => "expworkflow: $description\n", 'use-session' => false,
                                                   'use-modules' => true, 'use-extensions' => true ) );
        $this->script->startup();
        $this->options = $this->script->getOptions( $spec, '', $help );
        $this->script->initialize();
        $method = 'cmd' . str_replace( ' ', '', ucwords( str_replace( '-', ' ', $name ) ) );
        $code = (int) $this->$method();
        $this->script->shutdown( $code );
        return $code;
    }

    protected function cmdInstallSchema()
    {
        $o = $this->options;
        if ( !empty( $o['print'] ) )
        {
            $statements = expWorkflowSchema::sqlStatements( (string) $o['print'] );
            if ( !$statements )
            {
                $this->cli->error( 'FAIL no schema handler for ' . $o['print'] );
                return 1;
            }
            foreach ( $statements as $statement )
                $this->cli->output( $statement . ( substr( $statement, -1 ) === ';' ? '' : ';' ) );
            return 0;
        }
        if ( !empty( $o['write-files'] ) )
            return $this->writeSchemaFiles();
        $db = eZDB::instance();
        $this->cli->output( 'database engine: ' . expWorkflowSchema::engineOf( $db ) );
        $failed = false;
        if ( empty( $o['check'] ) )
        {
            list( $created, $errors ) = expWorkflowSchema::ensure( $db );
            foreach ( $created as $what )
                $this->cli->output( "created $what" );
            foreach ( $errors as $error )
                $this->cli->error( "error: $error" );
            $failed = (bool) $errors;
        }
        $missing = array_merge( expWorkflowSchema::missingTables( $db ), expWorkflowSchema::missingColumns( $db ) );
        if ( $missing )
        {
            $this->cli->output( 'FAIL missing: ' . implode( ', ', $missing ) );
            if ( !empty( $o['check'] ) )
                $this->cli->output( 'run without --check to add them' );
            return 1;
        }
        $this->cli->output( 'PASS the tables ' . implode( ', ', expWorkflowSchema::tables() ) . ' exist with every column and index' );
        return $failed ? 1 : 0;
    }

    /**
     * D:add-workflow-runtime/7: exit 0 done or nothing to do, 1 a problem found by --check or left after the install.
     * --operations installs the change gate for those operations instead of the publish gate. D:add-workflow-content-change-gates/8
     */
    protected function cmdInstallGate()
    {
        $this->cli->output( 'siteaccess: ' . $this->script->usedSiteAccess() );
        $operations = array();
        if ( isset( $this->options['operations'] ) && $this->options['operations'] !== false )
        {
            try
            {
                $operations = expWorkflowGateInstallerLogic::parseOperations( $this->options['operations'] );
            }
            catch ( InvalidArgumentException $e )
            {
                $this->cli->error( 'FAIL ' . $e->getMessage() );
                return 1;
            }
        }
        $failed = false;
        if ( empty( $this->options['check'] ) )
        {
            $errors = array();
            $release = expWorkflowGateInstallerLogic::ACTION_NONE;
            try
            {
                $actions = $operations ? expWorkflowGateInstaller::installOperations( $operations, 0, $errors ) : array( 'publish' => expWorkflowGateInstaller::install() );
                $release = $operations ? expWorkflowGateInstallerLogic::ACTION_NONE : expWorkflowGateInstaller::installRelease();
            }
            catch ( Exception $e )
            {
                $this->cli->error( 'FAIL ' . $e->getMessage() );
                return 1;
            }
            foreach ( $actions as $function => $action )
            {
                $what = $function === 'publish' ? 'the gate' : "the $function gate";
                $module = expWorkflowGateInstallerLogic::module( $function );
                $this->cli->output( $action === expWorkflowGateInstallerLogic::ACTION_NONE ? "nothing to do: $what is installed" : "done: $action ($function)" );
                if ( !in_array( $function, array( 'publish', 'register' ), true ) && !eZOperationHandler::operationIsAvailable( $module . '_' . $function ) )
                    $this->cli->output( 'NOTE the kernel runs the ' . $function . ' trigger only with ' . expWorkflowGateInstallerLogic::operationListLine( $function )
                        . ' in workflow.ini [OperationSettings] (settings/override/workflow.ini.append.php); then clear the caches' );
            }
            foreach ( $errors as $function => $message )
            {
                $this->cli->error( "FAIL $function: $message" );
                $failed = true;
            }
            if ( $release !== expWorkflowGateInstallerLogic::ACTION_NONE )
                $this->cli->output( "done: $release (content/hide/before, release of pages in preparation)" );
        }
        $problems = expWorkflowGateInstaller::check( $operations, !$operations );
        foreach ( $problems as $message )
            $this->cli->output( "FAIL $message" );
        if ( !$problems && !$failed )
            $this->cli->output( $operations ? 'PASS the gates are installed once and the kernel runs them' : 'PASS the gate is installed once and the setup is complete' );
        return $problems || $failed ? 1 : 0;
    }

    /** @return string[] the names of $names that have no value in $options, in the order of $names */
    public static function missingOptions( array $options, array $names )
    {
        $missing = array();
        foreach ( $names as $name )
        {
            $value = $options[$name] ?? null;
            if ( $value === null || $value === false || $value === '' )
                $missing[] = $name;
        }
        return $missing;
    }

    /** @return int|null the value as a positive integer, null for anything else */
    public static function positiveInt( $value )
    {
        if ( is_int( $value ) )
            return $value > 0 ? $value : null;
        return is_string( $value ) && preg_match( '/^[1-9][0-9]*\z/', $value ) ? (int) $value : null;
    }

    /** @return string */
    public static function instanceLine( expWorkflowInstance $i )
    {
        return "instance {$i->uuid} (id {$i->id}): object {$i->objectId} version {$i->version}, stage {$i->stage}, status {$i->status}";
    }

    /** @return string */
    public static function historyLine( expWorkflowHistoryEntry $e, $timezone = null )
    {
        $time = new DateTime( '@' . (int) $e->created );
        $time->setTimezone( new DateTimeZone( $timezone ?: date_default_timezone_get() ) );
        $via = $e->transition !== '' ? " via {$e->transition}" : '';
        return $time->format( 'Y-m-d H:i:s' ) . " {$e->fromStage} -> {$e->toStage}$via by {$e->firedBy} (user {$e->userId})"
            . ( $e->note !== '' ? ": {$e->note}" : '' );
    }

    /** @return string[] report lines of expWorkflowMigrator::move() */
    public static function migrationLines( array $result )
    {
        $moved = $result['moved'];
        $lines = array( $result['dryRun']
            ? 'dry run: would move ' . count( $moved ) . ' instance(s)' . ( $moved ? ': ' . implode( ', ', $moved ) : '' )
            : 'moved ' . count( $moved ) . ' instance(s)' . ( $moved ? ': ' . implode( ', ', $moved ) : '' ) );
        foreach ( $result['refused'] as $r )
            $lines[] = "refused instance {$r['id']} (stage {$r['stage']}): {$r['reason']}";
        return $lines;
    }

    /** Prints the siteaccess line and checks the required options; @return bool false after printing the failure */
    protected function begin( array $required )
    {
        $this->cli->output( 'siteaccess: ' . $this->script->usedSiteAccess() );
        $missing = self::missingOptions( $this->options, $required );
        if ( $missing )
        {
            $this->cli->error( 'FAIL missing option(s): --' . implode( ', --', $missing ) );
            return false;
        }
        foreach ( array( 'object', 'version', 'user', 'to' ) as $name )
        {
            if ( isset( $this->options[$name] ) && $this->options[$name] !== '' && $this->options[$name] !== false
                 && self::positiveInt( $this->options[$name] ) === null )
            {
                $this->cli->error( "FAIL --$name must be a positive integer" );
                return false;
            }
        }
        return true;
    }

    /** Makes the user current (the effects read the current user) and returns the eZUser, or null after printing a message */
    protected function userContext( $userId )
    {
        $user = eZUser::fetch( $userId );
        if ( !$user )
        {
            $this->cli->error( "FAIL user $userId does not exist" );
            return null;
        }
        eZUser::setCurrentlyLoggedInUser( $user, $userId );
        return $user;
    }

    /** @return array class, section, paths, language of the object (the facts of the bindings and permissions) */
    protected function objectFacts( eZContentObject $object )
    {
        $paths = array();
        foreach ( $object->assignedNodes() as $node )
            $paths[] = $node->attribute( 'path_string' );
        return array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ),
                      'paths' => $paths, 'language' => (string) $object->attribute( 'current_language' ) );
    }

    protected function definitionOf( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    protected function cmdImportDefinition()
    {
        if ( !$this->begin( array( 'file' ) ) )
            return 1;
        $file = (string) $this->options['file'];
        $json = is_file( $file ) ? file_get_contents( $file ) : false;
        if ( $json === false )
        {
            $this->cli->error( "FAIL cannot read $file" );
            return 1;
        }
        try
        {
            $definition = expWorkflowDefinition::fromJson( $json );
            $store = new expWorkflowDefinitionStore( null, new expWorkflowKernelEnvironment() );
            list( $version, $findings ) = $store->save( $definition, expWorkflowStateSync::systemUserId() );
            $this->cli->output( "stored {$definition->identifier()} as draft version $version" );
            foreach ( $findings as $finding )
                $this->cli->output( 'finding: ' . json_encode( $finding->toArray() ) );
            if ( !empty( $this->options['publish'] ) )
            {
                $refused = $store->publish( $definition->identifier(), $version );
                foreach ( $refused as $finding )
                    $this->cli->output( 'FAIL finding: ' . json_encode( $finding->toArray() ) );
                if ( $refused )
                    return 1;
                $this->cli->output( "published {$definition->identifier()} version $version" );
            }
        }
        catch ( Exception $e )
        {
            $this->cli->error( 'FAIL ' . $e->getMessage() );
            return 1;
        }
        return 0;
    }

    /** D:add-workflow-runtime/12: the permission is the one of the web request (hasAccessTo of the given user) */
    protected function cmdStart()
    {
        if ( !$this->begin( array( 'object', 'version' ) ) )
            return 1;
        $object = eZContentObject::fetch( (int) $this->options['object'] );
        if ( !$object )
        {
            $this->cli->error( 'FAIL object ' . $this->options['object'] . ' does not exist' );
            return 1;
        }
        $userId = self::positiveInt( $this->options['user'] ?? null ) ?: expWorkflowStateSync::systemUserId();
        $user = $this->userContext( $userId );
        if ( !$user )
            return 1;
        $facts = $this->objectFacts( $object ) + array( 'objectId' => $object->attribute( 'id' ), 'version' => (int) $this->options['version'] );
        $store = new expWorkflowDefinitionStore( null, new expWorkflowKernelEnvironment() );
        $definitions = static function ( $identifier ) use ( $store ) {
            $row = $store->fetch( $identifier );
            return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
        };
        try
        {
            $engine = new expWorkflowEngine( new expWorkflowDbInstanceRepository(), new expWorkflowKernelStageEffects() );
            $result = $engine->start( ( new expWorkflowBindingStore() )->listRules(), $facts, $definitions,
                array( 'objectId' => $facts['objectId'], 'version' => $facts['version'], 'language' => $facts['language'],
                       'access' => $user->hasAccessTo( 'expworkflow', 'start' ) ) );
        }
        catch ( Exception $e )
        {
            $this->cli->error( 'FAIL ' . $e->getMessage() );
            return 1;
        }
        if ( !$result->ok )
        {
            $this->cli->output( "FAIL start refused: {$result->reason}" );
            return 1;
        }
        $this->cli->output( 'PASS started: ' . self::instanceLine( $result->instance ) );
        return 0;
    }

    /** D:add-workflow-runtime/12: fired as a person, so the transition's roles and the policy apply */
    protected function cmdFire()
    {
        if ( !$this->begin( array( 'instance', 'transition', 'user' ) ) )
            return 1;
        $repository = new expWorkflowDbInstanceRepository();
        $instance = $repository->loadByUuid( (string) $this->options['instance'] );
        $definition = $instance ? $this->definitionOf( $instance ) : null;
        if ( !$instance || !$definition )
        {
            $this->cli->error( 'FAIL instance ' . $this->options['instance'] . ' or its definition not found' );
            return 1;
        }
        $userId = self::positiveInt( $this->options['user'] );
        $user = $this->userContext( $userId );
        if ( !$user )
            return 1;
        $object = eZContentObject::fetch( (int) $instance->objectId );
        try
        {
            $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
            $result = $engine->fire( $instance, $definition, (string) $this->options['transition'], 'person', array(
                'userId' => $userId, 'comment' => (string) ( $this->options['note'] ?? '' ),
                'access' => $user->hasAccessTo( 'expworkflow', 'transition' ), 'userRoleIds' => $user->roleIDList(),
                'facts' => $object ? $this->objectFacts( $object ) : array() ) );
        }
        catch ( Exception $e )
        {
            $this->cli->error( 'FAIL ' . $e->getMessage() );
            return 1;
        }
        if ( !$result->ok )
        {
            $this->cli->output( "FAIL fire refused: {$result->reason}" );
            return 1;
        }
        $this->cli->output( 'PASS fired: ' . self::instanceLine( $result->instance ) );
        return 0;
    }

    protected function cmdShow()
    {
        if ( !$this->begin( array( 'object' ) ) )
            return 1;
        $repository = new expWorkflowDbInstanceRepository();
        $objectId = (int) $this->options['object'];
        $version = self::positiveInt( $this->options['version'] ?? null );
        $instances = self::instancesToShow( $repository, $objectId, $version );
        if ( !$instances )
        {
            $this->cli->output( "FAIL no instance of object $objectId" . ( $version ? " version $version" : '' ) );
            return 1;
        }
        foreach ( $instances as $n => $instance )
        {
            if ( $n > 0 )
                $this->cli->output( '' );
            $this->cli->output( self::instanceLine( $instance ) );
            foreach ( $repository->history( $instance->id ) as $entry )
                $this->cli->output( '  ' . self::historyLine( $entry ) );
        }
        return 0;
    }

    /**
     * The running instance of the object (or of the version), then the ended ones (finished, cancelled), the one that
     * ended last first; at most SHOW_ENDED ended ones.
     *
     * @return expWorkflowInstance[]
     */
    public static function instancesToShow( expWorkflowInstanceRepository $repository, $objectId, $version = null )
    {
        $running = $version === null ? $repository->runningForObject( (int) $objectId ) : $repository->runningForVersion( (int) $objectId, (int) $version );
        $out = $running ? array( $running ) : array();
        // Ended rows of other versions are read too and dropped here, so ask for more than are shown.
        foreach ( $repository->endedForObject( (int) $objectId, $version === null ? self::SHOW_ENDED : self::SHOW_ENDED * 10 ) as $ended )
        {
            if ( $version !== null && (int) $ended->version !== (int) $version )
                continue;
            $out[] = $ended;
            if ( count( $out ) - ( $running ? 1 : 0 ) >= self::SHOW_ENDED )
                break;
        }
        return $out;
    }

    /** D:add-workflow-runtime/10 */
    protected function cmdMigrate()
    {
        if ( !$this->begin( array( 'identifier', 'to' ) ) )
            return 1;
        $repository = new expWorkflowDbInstanceRepository();
        $userId = self::positiveInt( $this->options['user'] ?? null ) ?: expWorkflowStateSync::systemUserId();
        try
        {
            $source = new expWorkflowDbMigrationSource( $repository );
            $prepare = static function ( $identifier, $version ) use ( $source )
            {
                $target = $source->definition( $identifier, $version );
                if ( $target !== null )
                    expWorkflowStateSync::ensure( $target );
            };
            $result = ( new expWorkflowMigrator( $repository, $source, $prepare, new expWorkflowKernelStageEffects() ) )
                ->move( (string) $this->options['identifier'], (int) $this->options['to'], $userId, !empty( $this->options['dry-run'] ) );
        }
        catch ( Exception $e )
        {
            $this->cli->error( 'FAIL ' . $e->getMessage() );
            return 1;
        }
        foreach ( self::migrationLines( $result ) as $line )
            $this->cli->output( $line );
        return 0;
    }

    /**
     * The work of `cancel <uuid>` without the kernel.
     *
     * @param string[] $arguments the non-option arguments: exactly one instance uuid
     * @return array array( exit code, output lines )
     */
    public static function cancelReport( expWorkflowRuntimeActions $actions, expWorkflowInstanceRepository $repository, array $arguments, $comment, $userId ): array
    {
        if ( !$arguments )
            return array( 1, array( 'FAIL missing argument: the instance uuid (cancel <uuid>)' ) );
        if ( count( $arguments ) > 1 )
            return array( 1, array( 'FAIL expected one instance uuid, got ' . count( $arguments ) ) );
        $uuid = (string) reset( $arguments );
        $answer = $actions->cancel( $uuid, (int) $userId, (string) $comment );
        if ( empty( $answer['ok'] ) )
            return array( 1, array( 'FAIL cancel refused: ' . $answer['error'] ) );
        $instance = $repository->loadByUuid( $uuid );
        return array( 0, array( 'PASS cancelled: ' . ( $instance ? self::instanceLine( $instance ) : $uuid ) ) );
    }

    /** Cancels as the workflow system user; the comment goes into the history. */
    protected function cmdCancel()
    {
        $this->cli->output( 'siteaccess: ' . $this->script->usedSiteAccess() );
        $repository = new expWorkflowDbInstanceRepository();
        $definitionOf = function ( expWorkflowInstance $instance ) { return $this->definitionOf( $instance ); };
        // The command prints English: the refusal texts are the untranslated keys.
        $actions = new expWorkflowRuntimeActions( new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() ), $repository,
            $definitionOf, static function ( $key ) { return $key; } );
        $userId = expWorkflowStateSync::systemUserId();
        if ( !$this->userContext( $userId ) )
            return 1;
        $comment = $this->options['comment'] ?? '';
        try
        {
            list( $code, $lines ) = self::cancelReport( $actions, $repository, (array) ( $this->options['arguments'] ?? array() ),
                is_string( $comment ) ? $comment : '', $userId );
        }
        catch ( Throwable $e )
        {
            $this->cli->error( 'FAIL ' . $e->getMessage() );
            return 1;
        }
        foreach ( $lines as $line )
        {
            if ( $code )
                $this->cli->error( $line );
            else
                $this->cli->output( $line );
        }
        return $code;
    }

    /** Exit codes of D:add-workflow-webhooks-and-importers/13: 0 imported or nothing, 1 error, 2 only unsupported settings */
    protected function cmdImport()
    {
        $this->cli->output( 'siteaccess: ' . $this->script->usedSiteAccess() );
        $from = $this->options['from'] ?? null;
        $this->cli->output( 'source: ' . ( is_string( $from ) && $from !== '' ? $from : '(none)' ) );
        list( $class, $error ) = self::resolveImporter( $from );
        if ( $error !== null )
        {
            $this->cli->error( $error );
            return 1;
        }
        try
        {
            $db = eZDB::instance();
            $store = new expWorkflowDefinitionStore();
            $runner = new expWorkflowImportRunner( new $class(), function ( $identifier ) use ( $store )
            {
                $versions = $store->listVersions( $identifier );
                // listVersions() has no body column: fetch the latest version's row
                $row = $versions ? $store->fetch( $identifier, (int) $versions[0]['def_version'] ) : null;
                return $row ? json_decode( $row['body'], true ) : null;
            }, null,
            function ( $identifier, array $body ) use ( $store )
            {
                return $store->save( new expWorkflowDefinition( $body ) );
            },
            function ( array $binding )
            {
                $bindings = new expWorkflowBindingStore();
                list( , $findings ) = $bindings->add( new expWorkflowBinding( $binding ) );
                if ( $findings )
                    throw new RuntimeException( 'binding refused: ' . json_encode( $findings ) );
            } );
            $in = new expWorkflowKernelImportSource( $db, $this->script->usedSiteAccess() );
            return !empty( $this->options['dry-run'] )
                ? $runner->dryRun( $in, $this->script->usedSiteAccess() )
                : $runner->write( $in, $this->script->usedSiteAccess() );
        }
        catch ( Throwable $e )
        {
            $this->cli->error( 'FAIL ' . $e->getMessage() );
            return 1;
        }
    }

    /**
     * Every shipped schema file, generated from expWorkflowSchema::definition(): path relative to the extension
     * => content. --write-files writes exactly this; expWorkflowShippedSchemaTest compares it with the files on disk.
     * D:add-workflow-definitions/8
     *
     * @return array
     * @throws RuntimeException when an engine has no schema handler
     */
    public static function schemaFiles()
    {
        $files = array( 'share/db_schema.dba' => expWorkflowSchema::dbaText() );
        foreach ( array( 'mysql', 'postgresql', 'sqlite', 'oracle' ) as $engine )
        {
            $statements = expWorkflowSchema::sqlStatements( $engine );
            if ( !$statements )
                throw new RuntimeException( "no schema handler for $engine" );
            $text = "-- expworkflow (the Exponential workflow engine): the tables " . implode( ', ', expWorkflowSchema::tables() ) . " ($engine).\n"
                  . "-- Generated from expWorkflowSchema::definition() by expWorkflowCommand::schemaFiles() (install-schema --write-files);\n"
                  . "-- ./console ext:expworkflow:install-schema creates the same tables in a running installation.\n\n";
            foreach ( $statements as $statement )
                $text .= $statement . ( substr( $statement, -1 ) === ';' ? "\n" : ";\n" ) . ( preg_match( '/^CREATE (TABLE|OR REPLACE TRIGGER)/i', $statement ) ? "\n" : '' );
            if ( $engine === 'oracle' )
                $text = preg_replace( '/^(END;)$/m', "$1\n/", $text );
            $files["sql/$engine/schema.sql"] = $text;
        }
        $files['sql/mongodb/schema.json'] = json_encode( expWorkflowSchema::mongoDescription(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
        return $files;
    }

    /**
     * Writes schemaFiles() below $base.
     *
     * @param string $base the extension directory
     * @return string[] the relative paths written
     * @throws RuntimeException when a file cannot be written
     */
    public static function writeSchemaFilesTo( $base )
    {
        $written = array();
        foreach ( self::schemaFiles() as $relative => $text )
        {
            $dir = dirname( "$base/$relative" );
            if ( !is_dir( $dir ) && !mkdir( $dir, 0755, true ) )
                throw new RuntimeException( "could not create $dir" );
            if ( file_put_contents( "$base/$relative", $text ) === false )
                throw new RuntimeException( "could not write $base/$relative" );
            $written[] = $relative;
        }
        return $written;
    }

    protected function writeSchemaFiles()
    {
        try
        {
            foreach ( self::writeSchemaFilesTo( eZExtension::baseDirectory() . '/expworkflow' ) as $relative )
                $this->cli->output( "PASS wrote $relative" );
        }
        catch ( RuntimeException $e )
        {
            $this->cli->error( 'FAIL ' . $e->getMessage() );
            return 1;
        }
        return 0;
    }
}
