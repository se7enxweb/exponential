<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowDocsTest extends TestCase
{
    private function read( $file )
    {
        $path = dirname( __DIR__, 3 ) . '/' . $file;
        $this->assertFileExists( $path );
        return file_get_contents( $path );
    }

    public function testSubmitNoticeAndReviewerCandidatesAreDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( '`workflow.submitted`', $doc );
        $this->assertStringContainsString( 'ReviewerCandidateLimit', $doc );
        $this->assertStringContainsString( '`workflow.submitted`', $this->read( 'doc/invariants.md' ) );
        $this->assertStringContainsString( 'ReviewerCandidateLimit', $this->read( 'USAGE.md' ) );
    }

    public function testDefinitionFormatNamesTheConditionTests()
    {
        $doc = $this->read( 'doc/index.md' );
        $section = substr( $doc, strpos( $doc, '## Definition format' ) );
        $section = substr( $section, 0, strpos( $section, '### Validation findings' ) );
        $needles = array( '`by: condition`', '`when`', '`all`', '`' . expWorkflowCondition::MAX_TESTS . '`', 'two transitions' );
        foreach ( expWorkflowCondition::TESTS as $test )
            $needles[] = "`$test`";
        foreach ( $needles as $needle )
            $this->assertStringContainsString( $needle, $section, "$needle is not in the Definition format section" );
        foreach ( expWorkflowCondition::DATATYPES as $test => $datatypes )
            foreach ( $datatypes as $datatype )
                $this->assertStringContainsString( "`$datatype`", $section, "$datatype ($test) is not in the Definition format section" );
        $agents = $this->read( 'doc/invariants.md' );
        foreach ( array( '`expWorkflowCondition`', 'condition vocabulary', '`TESTS`', '`DATATYPES`', '`MAX_TESTS`' ) as $needle )
            $this->assertStringContainsString( $needle, $agents );
    }

    public function testEveryTableIsNamedInTheDatabaseSection()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( '## Database', $doc );
        $section = substr( $doc, strpos( $doc, '## Database' ) );
        foreach ( array_keys( expWorkflowSchema::definition() ) as $table )
            $this->assertStringContainsString( "`$table`", $section, "$table is not documented in doc/index.md" );
    }

    public function testDatabaseSectionNamesTheOperationColumns()
    {
        $doc = $this->read( 'doc/index.md' );
        $section = substr( $doc, strpos( $doc, '## Database' ) );
        $section = substr( $section, 0, strpos( $section, '## Binding' ) );
        foreach ( array( '`operation`', '`operation_args`' ) as $needle )
            $this->assertStringContainsString( $needle, $section, "$needle is not in the Database section" );
        $install = $this->read( 'INSTALL.md' );
        $upgrading = substr( $install, strpos( $install, '## Upgrading' ) );
        $upgrading = substr( $upgrading, 0, strpos( $upgrading, '## Rollback' ) );
        $this->assertStringContainsString( 'install-schema', $upgrading );
        $this->assertStringContainsString( 'operation', $upgrading );
    }

    public function testEveryInstallSchemaOptionIsInInstallMd()
    {
        $install = $this->read( 'INSTALL.md' );
        $this->assertStringContainsString( 'install-schema', $install );
        $this->assertNotEmpty( expWorkflowCommand::COMMANDS['install-schema'][2] );
        foreach ( array_keys( expWorkflowCommand::COMMANDS['install-schema'][2] ) as $option )
            $this->assertStringContainsString( "--$option", $install, "--$option is not in INSTALL.md" );
    }

    public function testBindingSectionListsTheFiveKeysInComparatorOrder()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( '## Binding', $doc );
        $section = substr( $doc, strpos( $doc, '## Binding' ) );
        $position = -1;
        foreach ( array( '1. base level', '2. subtree depth', '3. number of qualifiers', '4. priority', '5. rule id' ) as $key )
        {
            $found = strpos( $section, $key );
            $this->assertNotFalse( $found, "$key is missing in the Binding section" );
            $this->assertGreaterThan( $position, $found, "$key is out of order" );
            $position = $found;
        }
    }

    public function testAgentsMdHasTheBindingInvariants()
    {
        $this->assertMatchesRegularExpression( '/^## Binding/m', $this->read( 'doc/invariants.md' ) );
    }

    private function runtimeSection()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Runtime and gate' );
        $this->assertNotFalse( $start, 'doc/index.md has no "Runtime and gate" section' );
        $rest = substr( $doc, $start + 1 );
        $next = strpos( $rest, "\n## " );
        return $next === false ? $rest : substr( $rest, 0, $next );
    }

    public function testEveryGateOutcomeIsNamedInTheRuntimeSection()
    {
        $section = $this->runtimeSection();
        foreach ( expWorkflowGateDecision::OUTCOMES as $outcome )
            $this->assertStringContainsString( "`$outcome`", $section, "$outcome is not documented in Runtime and gate" );
    }

    private function changeGatesSection()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Change gates' );
        $this->assertNotFalse( $start, 'doc/index.md has no "Change gates" section' );
        $rest = substr( $doc, $start + 1 );
        $next = strpos( $rest, "\n## " );
        return $next === false ? $rest : substr( $rest, 0, $next );
    }

    public function testEveryChangeGateOutcomeAndNoteIsNamedInTheChangeGatesSection()
    {
        $section = $this->changeGatesSection();
        foreach ( expWorkflowChangeGateDecision::OUTCOMES as $outcome )
            $this->assertStringContainsString( "`$outcome`", $section, "$outcome is not documented in Change gates" );
        foreach ( array( 'already_held', 'no_longer_applies', 'request_refused', 'unexpected_situation', 'gate_error' ) as $note )
            $this->assertStringContainsString( "`$note`", $section, "$note is not documented in Change gates" );
    }

    public function testEveryAccountGateOutcomeAndNoteIsNamedInTheRegistrationApprovalSection()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Registration approval' );
        $this->assertNotFalse( $start, 'doc/index.md has no "Registration approval" section' );
        $rest = substr( $doc, $start + 1 );
        $next = strpos( $rest, "\n## " );
        $section = $next === false ? $rest : substr( $rest, 0, $next );
        foreach ( expWorkflowAccountGateDecision::OUTCOMES as $outcome )
            $this->assertStringContainsString( "`$outcome`", $section, "$outcome is not documented in Registration approval" );
        foreach ( array( 'awaits_approval', 'registration_refused', 'unexpected_situation' ) as $note )
            $this->assertStringContainsString( "`$note`", $section, "$note is not documented in Registration approval" );
    }

    public function testEnablerNotesAndLimitsAreDocumentedInDocInstallAndAgents()
    {
        $notes = array( expWorkflowAccountEnabler::NOTE_ENABLED, expWorkflowAccountEnabler::NOTE_PENDING_FINISH,
                        expWorkflowAccountEnabler::NOTE_ENABLED_ELSEWHERE, expWorkflowAccountEnabler::NOTE_DISABLED_BEFORE_FINISH,
                        expWorkflowAccountEnabler::NOTE_AWAITS_CONFIRMATION );
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Registration approval' );
        $this->assertNotFalse( $start );
        $rest = substr( $doc, $start + 1 );
        $section = substr( $rest, 0, strpos( $rest, "\n## " ) ?: strlen( $rest ) );
        foreach ( $notes as $note )
            $this->assertStringContainsString( "`$note`", $section, "$note is not in Registration approval" );
        foreach ( array( 'expuserapprove', 'STATUS_CANCELLED', 'parallel' ) as $word )
            $this->assertStringContainsString( $word, $section, "$word is not in Registration approval" );

        $install = $this->read( 'INSTALL.md' );
        $cron = substr( $install, strpos( $install, '## Queue workers and cron' ) );
        $cron = substr( $cron, 0, strpos( $cron, "\n## ", 5 ) ?: strlen( $cron ) );
        foreach ( array( 'Registration approval', 'VerifyUserType', 'awaits_confirmation', 'SystemUserID', 'expuserapprove', 'SweepMaxAttempts' ) as $word )
            $this->assertStringContainsString( $word, $cron, "$word is not in INSTALL.md (Queue workers and cron)" );

        $agents = $this->read( 'doc/invariants.md' );
        foreach ( $notes as $note )
            $this->assertStringContainsString( $note, $agents, "$note is not in doc/invariants.md" );
        $this->assertStringContainsString( 'D:add-workflow-registration-approval/4, /4a, /4b', $agents );
    }

    public function testEveryChangeOperationIsNamedInUsageMd()
    {
        // The event type lies under eventtypes/, which the bootstrap's autoloader does not search; without a
        // generated extension autoload (CI) the class is unknown here.
        require_once dirname( __DIR__, 3 ) . '/eventtypes/event/expworkflowchangegate/expworkflowchangegatetype.php';
        $usage = $this->read( 'USAGE.md' );
        foreach ( expWorkflowChangeGateType::OPERATIONS as $operation )
            $this->assertStringContainsString( "`$operation`", $usage, "$operation is not in USAGE.md" );
    }

    public function testUsageAndAgentsDescribeRegistrationRulesAndTheEditorChoice()
    {
        $usage = $this->read( 'USAGE.md' );
        $start = strpos( $usage, '## Holding account registrations' );
        $this->assertNotFalse( $start, 'USAGE.md has no "Holding account registrations" section' );
        $section = substr( $usage, $start, 1500 );
        foreach ( array( '`register`', 'Registering an account', 'install-gate --operations=register', 'user_activation', 'Account approval' ) as $needle )
            $this->assertStringContainsString( $needle, $section, "$needle is not in the USAGE.md registration section" );
        $agents = $this->read( 'doc/invariants.md' );
        $this->assertStringContainsString( 'binding_operation_register_hint', $agents );
        $this->assertStringContainsString( 'D:add-workflow-registration-approval/6', $agents );
    }

    public function testRuntimeSectionNamesThePublishLatency()
    {
        $this->assertMatchesRegularExpression( '/latency|cron/i', $this->runtimeSection() );
    }

    public function testEveryCommandIsInUsageMd()
    {
        $usage = $this->read( 'USAGE.md' );
        foreach ( array_keys( expWorkflowCommand::COMMANDS ) as $command )
            $this->assertStringContainsString( "`$command`", $usage, "$command is not in USAGE.md" );
    }

    public function testEveryImportSourceIsInUsageMdAndTheImportersSection()
    {
        $usage = $this->read( 'USAGE.md' );
        $index = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( '## Importers', $index );
        $this->assertStringContainsString( '--dry-run', $usage );
        foreach ( expWorkflowCommand::importSources() as $source )
        {
            $this->assertStringContainsString( "--from=$source", $usage, "$source is not in USAGE.md" );
            $this->assertStringContainsString( "`$source`", $index, "$source is not in the Importers section" );
        }
    }

    public function testInstallMdNamesTheGateAndTheSystemUser()
    {
        $install = $this->read( 'INSTALL.md' );
        $this->assertStringContainsString( 'install-gate', $install );
        $this->assertStringContainsString( 'SystemUserID', $install );
    }

    public function testInstallMdAndUsageMdNameTheOperationsOptionAndTheRollback()
    {
        $install = $this->read( 'INSTALL.md' );
        $this->assertStringContainsString( '--operations=', $install );
        $this->assertStringContainsString( 'Rollback', $install );
        $this->assertStringContainsString( '--operations=', $this->read( 'USAGE.md' ) );
    }

    public function testInstallMdAndUsageMdNameTheRegisterOperation()
    {
        $install = $this->read( 'INSTALL.md' );
        $this->assertStringContainsString( '--operations=register', $install );
        $this->assertStringContainsString( 'user/activation', $install );
        $this->assertStringContainsString( 'AvailableOperationList[]=user_activation', $install );
        $this->assertStringContainsString( 'register', $this->read( 'USAGE.md' ) );
        $this->assertStringContainsString( 'user/register/before', $this->read( 'USAGE.md' ) );
    }

    public function testInstallMdNamesThePoliciesAndTheEzjscoreFunctionList()
    {
        $install = $this->read( 'INSTALL.md' );
        foreach ( array( 'expworkflow/design', 'expworkflow/transition', 'expworkflow/start', 'ezjscore/call', 'FunctionList', '`expworkflow`' ) as $word )
            $this->assertStringContainsString( $word, $install, "$word is not in INSTALL.md" );
    }

    public function testUsageMdNamesTheFourAdminPages()
    {
        $usage = $this->read( 'USAGE.md' );
        $start = strpos( $usage, '## In the admin' );
        $this->assertNotFalse( $start, 'USAGE.md has no "In the admin" section' );
        $section = substr( $usage, $start );
        foreach ( array( '**List**', '**Editor**', '**Tab**', '**Overview**' ) as $word )
            $this->assertStringContainsString( $word, $section, "$word is not in USAGE.md" );
    }

    public function testActionsSectionNamesTheContractAndTheRegistration()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Actions' );
        $this->assertNotFalse( $start, 'doc/index.md has no "Actions" section' );
        $rest = substr( $doc, $start + 1 );
        $next = strpos( $rest, "\n## " );
        $section = $next === false ? $rest : substr( $rest, 0, $next );
        foreach ( array( 'validate', 'run', 'isJob', 'label' ) as $method )
            $this->assertStringContainsString( "`$method(", $section, "$method() is not in Actions" );
        $this->assertStringContainsString( '[Action_<name>] Class=', $section );
        $this->assertStringContainsString( 'unknown_action', $section );
        $this->assertMatchesRegularExpression( '/^## Actions/m', $this->read( 'doc/invariants.md' ) );
        $this->assertStringContainsString( 'runs in a queue worker', $this->read( 'doc/invariants.md' ) );
    }

    public function testActionsSectionExplainsTheWebhookHold()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Actions' );
        $rest = substr( $doc, $start + 1 );
        $next = strpos( $rest, "\n## " );
        $section = $next === false ? $rest : substr( $rest, 0, $next );
        $this->assertStringContainsString( 'hold', $section );
        $this->assertStringContainsString( 'expworkflow.webhook', $section );
        $this->assertStringContainsString( 'webhook_unknown_hook', $section );
    }

    public function testTimersSectionNamesFallbackRemindAndTheWorkerRule()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Timers' );
        $this->assertNotFalse( $start, 'doc/index.md has no "Timers" section' );
        $rest = substr( $doc, $start + 1 );
        $next = strpos( $rest, "\n## " );
        $section = $next === false ? $rest : substr( $rest, 0, $next );
        foreach ( array( 'fallback', 'remind', 'WatchInterval', 'next worker pass', 'notify' ) as $word )
            $this->assertStringContainsString( $word, $section, "$word is not in Timers" );
    }

    public function testAdminPagesSectionNamesListEditorTabAndOverview()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Admin pages' );
        $this->assertNotFalse( $start, 'doc/index.md has no "Admin pages" section' );
        $rest = substr( $doc, $start + 1 );
        $next = strpos( $rest, "\n## " );
        $section = $next === false ? $rest : substr( $rest, 0, $next );
        foreach ( array( '### List', '### Editor', '### Tab', '### Overview' ) as $heading )
            $this->assertStringContainsString( $heading, $section, "$heading is not in Admin pages" );
    }

    public function testInstallMdNamesTheCronPartAndDocNamesTheJobTypes()
    {
        $install = $this->read( 'INSTALL.md' );
        $this->assertStringContainsString( 'expworkflow.php', $install );
        $this->assertStringContainsString( '-q expworkflow', $install );
        $this->assertStringContainsString( '-q expqueue', $install );
        $this->assertStringContainsString( 'CronjobPart-expworkflow', $this->read( 'settings/cronjob.ini.append.php' ) );
        foreach ( array( 'CronSweepLimit', 'SweepGrace' ) as $key )
        {
            $this->assertStringContainsString( $key, $install );
            $this->assertStringContainsString( $key . '=', $this->read( 'settings/expworkflow.ini.append.php' ) );
        }
        $queueIni = $this->read( 'settings/expqueue.ini.append.php' );
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Runtime and gate' );
        $this->assertNotFalse( $start );
        $rest = substr( $doc, $start + 1 );
        $section = substr( $rest, 0, strpos( $rest, "\n## " ) ?: strlen( $rest ) );
        foreach ( array( 'expworkflow.action', 'expworkflow.watch', 'expworkflow.timer' ) as $type )
        {
            $this->assertStringContainsString( $type, $section, "$type is not in Runtime and gate" );
            $this->assertStringContainsString( "[JobType_$type]", $queueIni );
        }
    }

    public function testEditorSectionExists()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( '### Editor', $doc );
        $section = substr( $doc, strpos( $doc, '### Editor' ), 2500 );
        foreach ( array( 'Palette', 'Side panel', 'Publish', 'Bindings' ) as $word )
            $this->assertStringContainsString( $word, $section );
    }

    public function testInvariantsNamesTheEditorRules()
    {
        $agents = $this->read( 'doc/invariants.md' );
        $this->assertStringContainsString( 'setProperty', $agents );
        $this->assertStringContainsString( 'mounted once', $agents );
        $this->assertStringContainsString( 'expWorkflowX6VendorTest', $agents );
        $this->assertStringContainsString( 'autoInsertCSS', $agents );
    }

    public function testTranslationsSectionDocumentsTheFlow()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Translations' );
        $this->assertNotFalse( $start, 'doc/index.md has no Translations section' );
        $rest = substr( $doc, $start + 1 );
        $section = substr( $rest, 0, strpos( $rest, "\n## " ) ?: strlen( $rest ) );
        foreach ( array( 'expai_draft_log', 'Appliers[expworkflow_draft]', 'binding', 'watermark' ) as $word )
            $this->assertStringContainsString( $word, $section, "$word is not in Translations" );
        $this->assertStringContainsString( 'expai_draft_log', $doc );
        $this->assertStringContainsString( 'Appliers[expworkflow_draft]', $doc );
    }

    public function testTranslationsSectionDocumentsTheJoinRound()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '### The round of a join stage' );
        $this->assertNotFalse( $start, 'doc/index.md has no join round section' );
        $rest = substr( $doc, $start + 1 );
        $section = substr( $rest, 0, strpos( $rest, "\n## " ) ?: strlen( $rest ) );
        foreach ( array( 'expworkflow.join', 'parent_id', 'second way out', 'Complete without all translations', 'joined' ) as $word )
            $this->assertStringContainsString( $word, $section, "$word is not in the join round section" );
    }

    public function testInvariantsNamesTheMeasuredExpAiFacts()
    {
        $agents = $this->read( 'doc/invariants.md' );
        foreach ( array( 'expAiDiff::writeDraft()', 'createNewVersionIn', 'expai_draft_log' ) as $word )
            $this->assertStringContainsString( $word, $agents );
    }

    public function testReviewOptionsSectionNamesQuorumVetoAndVotesReset()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Review options' );
        $this->assertNotFalse( $start, 'doc/index.md has no "Review options" section' );
        $rest = substr( $doc, $start + 1 );
        $section = substr( $rest, 0, strpos( $rest, "\n## " ) ?: strlen( $rest ) );
        foreach ( array( 'quorum', 'veto', 'votes_reset', 'edit_version', 'outdated', 'kind' ) as $word )
            $this->assertStringContainsString( $word, $section, "$word is not in Review options" );
        $this->assertStringContainsString( 'serialised', $this->read( 'doc/invariants.md' ) );
    }

    public function testAuthorSelectionIsDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( 'author_selects', $doc );
        $this->assertStringContainsString( 'reviewers_missing', $doc );
        $this->assertStringContainsString( 'reviewers_missing', $this->read( 'USAGE.md' ) );
    }

    public function testTheEditLockedGateRowIsDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Runtime and gate' );
        $this->assertNotFalse( $start );
        $rest = substr( $doc, $start + 1 );
        $section = substr( $rest, 0, strpos( $rest, "\n## " ) ?: strlen( $rest ) );
        $this->assertStringContainsString( 'edit_locked', $section );
    }

    public function testReviewerEditsAreDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        foreach ( array( 'reviewers_may_edit', 'edit_version', 'cancel_superseded' ) as $word )
            $this->assertStringContainsString( $word, $doc );
        $agents = $this->read( 'doc/invariants.md' );
        $this->assertStringContainsString( 'findEditVersion()', $agents );
        $this->assertStringContainsString( 'creator', $agents );
    }

    public function testEditorialDashboardIsDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( '### Editorial dashboard', $doc );
        $this->assertStringContainsString( 'expworkflow/dashboard', $doc );
        $this->assertStringContainsString( 'Read rule', $doc );
        $this->assertStringContainsString( 'expworkflow/dashboard', $this->read( 'USAGE.md' ) );
    }

    public function testActionsSectionNamesTheFourNotifyEvents()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, '## Actions' );
        $this->assertNotFalse( $start );
        $rest = substr( $doc, $start + 1 );
        $section = substr( $rest, 0, strpos( $rest, "\n## " ) ?: strlen( $rest ) );
        foreach ( array( 'enter', 'transition', 'vote', 'comment' ) as $value )
            $this->assertStringContainsString( '| `' . $value . '` |', $section, "on value $value is not in Actions" );
    }

    public function testWebhooksSectionNamesEveryPlaceholderAndTheSignatureHeader()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, "\n## Webhooks" );
        $this->assertNotFalse( $start, 'doc/index.md has no "Webhooks" section' );
        $rest = substr( $doc, $start + 1 );
        $section = substr( $rest, 0, strpos( $rest, "\n## ", 3 ) ?: strlen( $rest ) );
        $placeholders = array( 'instance', 'definition', 'definition_version', 'transition', 'from', 'to', 'fired_by',
            'user_id', 'object_id', 'version', 'language', 'time', 'note', 'delivery' );
        foreach ( $placeholders as $name )
            $this->assertStringContainsString( '{{' . $name . '}}', $section, "{{" . $name . "}} is not in Webhooks" );
        foreach ( array( 'X-Expworkflow-Signature', 'X-Expworkflow-Delivery', 'X-Expworkflow-Event', 'share_notes',
            'hash_equals', 'PrivateHosts', 'AllowLoopbackHttp', 'KeepDeliveryDays' ) as $word )
            $this->assertStringContainsString( $word, $section, "$word is not in Webhooks" );
    }

    public function testInstallMdNamesTheWebhookSecrets()
    {
        $this->assertStringContainsString( 'Secrets[', $this->read( 'INSTALL.md' ) );
        $this->assertMatchesRegularExpression( '/^## Webhooks/m', $this->read( 'doc/invariants.md' ) );
    }

    /** D:add-workflow-mail-approval-links/3 */
    public function testApprovalMailIsDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertMatchesRegularExpression( '/^## Approval from the mail/m', $doc );
        $start = strpos( $doc, '## Approval from the mail' );
        $section = substr( $doc, $start, (int) strpos( $doc, "\n## ", $start + 5 ) - $start );
        $ini = file_get_contents( dirname( __DIR__, 3 ) . '/settings/expworkflow.ini.append.php' );
        $this->assertSame( 1, preg_match( '/^\[MailApproval\]\n(.*?)(?=^\[|\z)/ms', $ini, $m ) );
        preg_match_all( '/^([A-Za-z]+)=/m', $m[1], $keys );
        $this->assertNotEmpty( $keys[1] );
        foreach ( $keys[1] as $key )
        {
            $this->assertStringContainsString( '`' . $key . '`', $section, "[MailApproval] $key" );
            $this->assertStringContainsString( $key, $this->read( 'INSTALL.md' ) );
        }
        $this->assertStringContainsString( 'expwf_mail_link', $section );
        $this->assertStringContainsString( '<link>', $section );
        preg_match_all( '/<source>(approval_mail_(?:subject|content|stage|workflow|link_line|expires|warning|test_notice))<\/source>/',
            $this->read( 'translations/eng-GB/translation.ts' ), $texts );
        $this->assertCount( 8, $texts[1] );
        foreach ( $texts[1] as $text )
            $this->assertStringContainsString( '`' . $text . '`', $section );
        $this->assertStringContainsString( 'expwf_mail_link', $this->read( 'INSTALL.md' ) );
        $this->assertStringContainsString( 'No token in the preview', $this->read( 'doc/invariants.md' ) );
    }

    /** D:fix-workflow-security-hardening/1 */
    public function testWebhookSecretPrefixIsDocumented()
    {
        $this->assertStringContainsString( 'SecretEnvPrefix', $this->read( 'INSTALL.md' ) );
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( 'SecretEnvPrefix', $doc );
        $this->assertStringContainsString( 'hook_secret_env_not_allowed', $doc );
    }

    /** D:fix-workflow-security-hardening/4 */
    public function testCancelPolicyAndAuthorRuleAreDocumented()
    {
        $install = $this->read( 'INSTALL.md' );
        $this->assertStringContainsString( '| `expworkflow/cancel` |', $install );
        $this->assertStringContainsString( 'no longer implies', $install );
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( 'expworkflow/cancel', $doc );
        $this->assertStringContainsString( 'You may not cancel this workflow.', $doc );
        $this->assertStringContainsString( 'expworkflow/cancel', $this->read( 'doc/invariants.md' ) );
    }

    public function testImportFormatsHasOneSectionPerSourceWithRepositoryOrUnverified()
    {
        $doc = $this->read( 'doc/import-formats.md' );
        $parts = preg_split( '/^## /m', $doc );
        array_shift( $parts );
        $sections = array();
        foreach ( $parts as $part )
            $sections[strtolower( trim( strtok( $part, "\n" ) ) )] = $part;
        foreach ( array( 'ezapprove2', 'oweditorial', 'xrowworkflow', 'hideuntildate' ) as $source )
        {
            $this->assertArrayHasKey( $source, $sections, "no section for $source" );
            $section = $sections[$source];
            $hasRepository = (bool)preg_match( '#https://github\.com/se7enxweb/\S+, commit `[0-9a-f]{40}`#', $section );
            $this->assertTrue( $hasRepository || stripos( $section, 'unverified' ) !== false,
                "$source names neither a repository and commit nor 'unverified'" );
        }
        foreach ( array( 'ezx_approve2_event', 'require_all_approve', 'FirstState', 'ezwaituntildatevalue', 'xrowworkflow' ) as $word )
            $this->assertStringContainsString( $word, $doc );
    }

    public function testActionsSectionDocumentsOutward()
    {
        $doc = $this->read( 'doc/index.md' );
        foreach ( array( 'isOutward', 'expWorkflowOutwardAction', '[Outward] Delivery' ) as $needle )
            $this->assertStringContainsString( $needle, $doc, "$needle is not in doc/index.md" );
        $this->assertStringContainsString( 'expWorkflowOutwardGate', $this->read( 'doc/invariants.md' ) );
    }

    public function testOutwardDeliveriesSectionDocumentsTheBulkRules()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( '### Outward deliveries', $doc );
        $this->assertStringContainsString( '### Known limits', $doc );
        foreach ( array( 'expWorkflowBulk::during', 'BulkScripts', 'expContentJobWorker',
                         'eZContentObjectPackageHandler::installContentObjects',
                         'Exponential\View\Kernel\Content\Restore', 'ezpm.php' ) as $needle )
            $this->assertStringContainsString( $needle, $doc, "$needle is not in doc/index.md" );
        foreach ( array_keys( expWorkflowBulk::FRAMES ) as $frame )
            $this->assertStringContainsString( $frame, $doc, "$frame is not in doc/index.md" );
    }

    public function testSwitchTestRunsAndOverviewAreDocumented()
    {
        $this->assertStringContainsString( '[Outward] Delivery', $this->read( 'INSTALL.md' ) );
        $this->assertStringContainsString( 'install-schema', $this->read( 'INSTALL.md' ) );
        $usage = $this->read( 'USAGE.md' );
        foreach ( array( 'Test', 'Outward deliveries', 'expworkflow/design' ) as $needle )
            $this->assertStringContainsString( $needle, $usage, "$needle is not in USAGE.md" );
    }

    private function notificationsSection( $file )
    {
        $doc = $this->read( $file );
        $start = strpos( $doc, '## Notifications' );
        $this->assertNotFalse( $start, "$file has no Notifications section" );
        $rest = substr( $doc, $start + 1 );
        $next = strpos( $rest, "\n## " );
        return $next === false ? $rest : substr( $rest, 0, $next );
    }

    public function testNotificationsSectionsNameTheFourTypesAndTheGuard()
    {
        foreach ( array( 'doc/index.md', 'doc/invariants.md' ) as $file )
        {
            $section = $this->notificationsSection( $file );
            foreach ( array( expWorkflowNotifications::TASK_WAITING, expWorkflowNotifications::REGISTRATION_WAITING,
                             expWorkflowNotifications::TIMER_EXPIRED, expWorkflowNotifications::REQUEST_REFUSED ) as $type )
                $this->assertStringContainsString( "`$type`", $section, "$type is not in $file" );
            $this->assertStringContainsString( 'outwardAllowed', $section, "the guard is not in $file" );
        }
    }

    public function testNotificationsSectionsSayThereIsNoEmailByDefault()
    {
        foreach ( array( 'doc/index.md', 'doc/invariants.md' ) as $file )
            $this->assertMatchesRegularExpression( '/no `email`/i', $this->notificationsSection( $file ), $file );
    }

    public function testInvariantsNamesTheEmitterAsTheOnlyCaller()
    {
        $section = $this->notificationsSection( 'doc/invariants.md' );
        $this->assertStringContainsString( 'only', $section );
        $this->assertStringContainsString( 'available()', $section );
        $this->assertStringContainsString( 'expWorkflowNotifications', $section );
    }

    public function testUsageMdHasTheBellSection()
    {
        $this->assertMatchesRegularExpression( '/^## Notifications in the bell/m', $this->read( 'USAGE.md' ) );
    }

    public function testDocumentedChannelsMatchTheIni()
    {
        $ini = $this->read( 'settings/usernotification.ini.append.php' );
        $this->assertStringContainsString( 'Channels[workflow.task_waiting]=system;browser', $ini );
        $this->assertStringNotContainsString( 'email', preg_replace( '/^#.*$/m', '', $ini ) );
    }

    /** The inbound callback endpoint is documented where an operator and a receiver look. D:add-workflow-inbound-callbacks/6, /9 */
    public function testInboundCallbacksAreDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        $this->assertStringContainsString( '## Inbound callbacks', $doc );
        $section = substr( $doc, strpos( $doc, '## Inbound callbacks' ) );
        $section = substr( $section, 0, strpos( $section, "\n## ", 5 ) ?: strlen( $section ) );
        foreach ( array( 'X-Expworkflow-Timestamp', 'X-Expworkflow-Signature', 'X-Expworkflow-Request-Id', 'hash_hmac', 'expworkflow-callback.log',
                         'invalid_request', 'not_found', 'not_valid', 'too_many', 'Retry-After', 'MaxBodyBytes', 'fired_by' ) as $needle )
            $this->assertStringContainsString( $needle, $section, "$needle is not in the Inbound callbacks section" );
        $install = $this->read( 'INSTALL.md' );
        $this->assertStringContainsString( '## Inbound callbacks', $install );
        $part = substr( $install, strpos( $install, '## Inbound callbacks' ) );
        $part = substr( $part, 0, strpos( $part, "\n## ", 5 ) ?: strlen( $part ) );
        foreach ( array( 'expwf_callback', 'TokenKeyRef', 'BaseURL', 'Enabled' ) as $needle )
            $this->assertStringContainsString( $needle, $part, "$needle is not in INSTALL.md" );
        $agents = $this->read( 'doc/invariants.md' );
        $this->assertStringContainsString( '## Inbound callbacks', $agents );
        foreach ( array( 'Uniform refusals', 'No secret in the log', 'Order of the checks lives in `expWorkflowCallbackService` only' ) as $needle )
            $this->assertStringContainsString( $needle, $agents );
    }

    public function testEditFindingKeysAreDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        foreach ( array( 'invalid_edit', 'edit_assignees_empty', 'edit_conflicts_reviewer_edit' ) as $key )
            $this->assertStringContainsString( '| `' . $key . '` |', $doc );
        $this->assertStringContainsString( '`edit`: `anyone`, `author`, `assignees` or `nobody`', $doc );
    }

    public function testEditLockSectionIsDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        $start = strpos( $doc, "\n## Edit lock\n" );
        $this->assertNotFalse( $start );
        $section = substr( $doc, $start + 1 );
        $end = strpos( $section, "\n## Timers\n" );
        if ( $end !== false )
            $section = substr( $section, 0, $end );
        foreach ( array( '`edit: nobody`', '`content/edit/access`', 'edit_locked', 'Narrowing only', 'system user' ) as $needle )
            $this->assertStringContainsString( $needle, $section );
        $agents = $this->read( 'doc/invariants.md' );
        $this->assertStringContainsString( '## Edit lock', $agents );
        foreach ( array( 'never grants', 'system user is exempt', 'No kernel change' ) as $needle )
            $this->assertStringContainsString( $needle, $agents );
    }

    public function testStageLimitationIsDocumented()
    {
        $doc = $this->read( 'doc/index.md' );
        foreach ( array( 'Workflow stage', 'State limitation', 'unbound content' ) as $needle )
            $this->assertStringContainsString( $needle, $doc );
        $usage = $this->read( 'USAGE.md' );
        $this->assertStringContainsString( 'Workflow stage', $usage );
    }
}
