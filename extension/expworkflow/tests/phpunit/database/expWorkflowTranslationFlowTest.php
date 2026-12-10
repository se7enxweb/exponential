<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Reference case 2 on the throwaway database: translation drafts written as expai's applier writes them (source
 * "translation", stubbed output) are brought to the gate by the sweep step, one instance per language, and never
 * touch the source's instance. Skipped without the exp_test account, like its siblings. D:add-workflow-integrations/7
 *
 * @group database
 */
class expWorkflowTranslationFlowTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expAiDiff' ) || !class_exists( 'expAiDraftLog' ) )
            self::markTestSkipped( 'expai not installed' );
        if ( !class_exists( 'expQueue' ) )
            self::markTestSkipped( 'expqueue is not active' );
        require_once dirname( __DIR__, 3 ) . '/cronjobs/expworkflow.php';
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        // expai need not be active: the throwaway database then lacks its tables
        list( , $errors ) = expAiSchema::ensure( $db );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_timer', 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job', 'expai_draft_log' ) as $table )
            $db->query( "DELETE FROM $table" );
        $db->query( "DELETE FROM ezsite_data WHERE name = '" . expWorkflowTranslationDrafts::SITE_DATA . "'" );
        // the step's first run starts after the newest draft (D:add-workflow-integrations/7): start it here, before the
        // tests write their drafts, as an installation's cron has run long before
        ( new expWorkflowTranslationDrafts( $db, new expWorkflowDbInstanceRepository() ) )->watermark();
        expWorkflowStateSync::resetCache();
        foreach ( array( 'eng-GB' => 'English (United Kingdom)', 'ger-DE' => 'German', 'fre-FR' => 'French' ) as $locale => $name )
            self::assertNotFalse( eZContentLanguage::fetchByLocale( $locale ) ?: eZContentLanguage::addLanguage( $locale, $name ) );
        eZContentLanguage::expireCache();
        eZContentLanguage::clearPrioritizedLanguages();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN );
        // The source is created before install() adds the bindings, so its publish meets no rule.
        expWorkflowGateInstaller::install( self::ADMIN );
    }

    private function review( $identifier, $name ): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => $identifier, 'name' => $name, 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'waiting' ),
                array( 'id' => 'published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'published', 'by' => 'person' ),
            ),
        ) );
    }

    /** "Translation review" for English and French, a source review for German; returns identifier => definition id. */
    private function install(): array
    {
        $db = eZDB::instance();
        $ids = array();
        foreach ( array( 'expwf_translation_review' => 'Translation review', 'expwf_source_review' => 'Source review' ) as $identifier => $name )
        {
            $definition = $this->review( $identifier, $name );
            expWorkflowStateSync::ensure( $definition );
            $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('$identifier', 1, 'published', '$name', '"
                . $db->escapeString( $definition->toJson() ) . "', " . self::ADMIN . ', 1000, 1000)' );
            $ids[$identifier] = (int) $db->lastSerialID( 'expwf_definition', 'id' );
        }
        $store = new expWorkflowBindingStore();
        foreach ( array( 'eng-GB' => 'expwf_translation_review', 'fre-FR' => 'expwf_translation_review', 'ger-DE' => 'expwf_source_review' ) as $language => $identifier )
            $store->add( new expWorkflowBinding( array( 'definition' => $identifier, 'class' => 'article', 'language' => $language ) ) );
        return $ids;
    }

    private function source(): eZContentObject
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'article', 'creator_id' => self::ADMIN, 'language' => 'ger-DE',
            'attributes' => array( 'title' => 'Quelle ' . uniqid(), 'intro' => 'Einleitung' ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        return $object;
    }

    /** What expai's applier does with the model's answer: a draft in the language, logged with source "translation". */
    private function translation( eZContentObject $object, $language ): int
    {
        $result = expAiDiff::writeDraft( $object, $language, array( 'title' => 'Title ' . $language ), array(), array( 'source' => 'translation' ) );
        self::assertSame( $language, $result['language'] );
        return (int) $result['version'];
    }

    private function sweep(): array
    {
        $counts = expWorkflowCronRun( eZDB::instance() );
        self::assertNotNull( $counts );
        return $counts;
    }

    private function instance( eZContentObject $object, $version )
    {
        return ( new expWorkflowDbInstanceRepository() )->runningForVersion( (int) $object->attribute( 'id' ), (int) $version );
    }

    private function versionStatus( eZContentObject $object, $version ): int
    {
        return (int) eZContentObject::fetch( (int) $object->attribute( 'id' ) )->version( (int) $version )->attribute( 'status' );
    }

    /** Scenario: Two target languages. */
    public function testEachTargetLanguageGetsItsOwnInstance(): void
    {
        $object = $this->source();
        $ids = $this->install();
        $en = $this->translation( $object, 'eng-GB' );
        $fr = $this->translation( $object, 'fre-FR' );

        self::assertSame( 2, $this->sweep()['translations'] );

        $english = $this->instance( $object, $en );
        $french = $this->instance( $object, $fr );
        self::assertNotNull( $english );
        self::assertNotNull( $french );
        self::assertNotSame( $english->id, $french->id );
        self::assertSame( $ids['expwf_translation_review'], (int) $english->definitionId );
        self::assertSame( $ids['expwf_translation_review'], (int) $french->definitionId );
        self::assertSame( $en, (int) $english->version );
        self::assertSame( $fr, (int) $french->version );
        // the source has no instance of its own: nothing ran for it
        self::assertNull( $this->instance( $object, (int) $object->attribute( 'current_version' ) ) );
    }

    /** Scenario: Machine translation arrives. */
    public function testMachineTranslationWaitsInReview(): void
    {
        $object = $this->source();
        $this->install();
        $en = $this->translation( $object, 'eng-GB' );

        self::assertSame( 1, $this->sweep()['translations'] );

        $instance = $this->instance( $object, $en );
        self::assertNotNull( $instance );
        self::assertSame( 'review', $instance->stage );
        self::assertSame( eZContentObjectVersion::STATUS_PENDING, $this->versionStatus( $object, $en ) );
        // the draft is not published unreviewed, and a second run does not start it again
        self::assertSame( 0, $this->sweep()['translations'] );
        self::assertSame( $instance->id, $this->instance( $object, $en )->id );
    }

    /** Scenario: French still in review. */
    public function testSourcePublishesWhileFrenchWaits(): void
    {
        $object = $this->source();
        $this->install();
        $objectId = (int) $object->attribute( 'id' );
        $fr = $this->translation( $object, 'fre-FR' );
        $this->sweep();
        $french = $this->instance( $object, $fr );
        self::assertSame( 'review', $french->stage );

        // The German source: a new version through the gate, approved, accepted, published (as case 1 does).
        $version = $object->createNewVersion( false, true, 'ger-DE' );
        $versionNo = (int) $version->attribute( 'version' );
        $process = eZWorkflowProcess::create( uniqid( 'case2', true ), array( 'workflow_id' => 0, 'object_id' => $objectId, 'version' => $versionNo ) );
        $process->store();
        self::assertSame( eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT, ( new expWorkflowGateType() )->execute( $process, null ) );
        $german = $this->instance( $object, $versionNo );
        self::assertNotNull( $german );
        self::assertSame( 'review', $german->stage );
        self::assertNotSame( $french->id, $german->id );

        $user = eZUser::currentUser();
        $engine = new expWorkflowEngine( new expWorkflowDbInstanceRepository(), new expWorkflowKernelStageEffects() );
        $fired = $engine->fire( $german, $this->review( 'expwf_source_review', 'Source review' ), 'approve', 'person', array(
            'userId' => self::ADMIN, 'access' => $user->hasAccessTo( 'expworkflow', 'transition' ),
            'userRoleIds' => $user->roleIDList(), 'facts' => array( 'class' => 'article' ) ) );
        self::assertTrue( $fired->ok, $fired->reason );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, ( new expWorkflowGateType() )->execute( $process, null ) );
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->sync();
        // Triggers off: the gate already ran for this version.
        eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectId, 'version' => $versionNo ), null, false );

        eZContentObject::clearCache( array( $objectId ) );
        self::assertSame( $versionNo, (int) eZContentObject::fetch( $objectId )->attribute( 'current_version' ) );
        $repository = new expWorkflowDbInstanceRepository();
        $germanAfter = $repository->newestFinishedForVersion( $objectId, $versionNo );
        self::assertSame( 'finished', $germanAfter->status );
        self::assertSame( 'published', $germanAfter->stage );

        $frenchAfter = $this->instance( $object, $fr );
        self::assertNotNull( $frenchAfter, 'French keeps waiting' );
        self::assertSame( $french->id, $frenchAfter->id );
        self::assertSame( 'review', $frenchAfter->stage );
        self::assertSame( eZContentObjectVersion::STATUS_PENDING, $this->versionStatus( $object, $fr ) );
    }
}
