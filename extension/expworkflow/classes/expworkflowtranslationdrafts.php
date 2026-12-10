<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Kernel side of the sweep's translation step: reads the translation rows of expai_draft_log, decides whether a draft
 * has a binding and sends it for publishing as its creator, so the gate starts the review. The watermark lives in
 * ezsite_data. D:add-workflow-integrations/7
 */
class expWorkflowTranslationDrafts
{
    const SITE_DATA = 'expwf_translation_draft_id';

    /** @var eZDBInterface */
    protected $db;
    /** @var expWorkflowInstanceRepository */
    protected $repository;

    public function __construct( $db, expWorkflowInstanceRepository $repository )
    {
        $this->db = $db;
        $this->repository = $repository;
    }

    public function rows( $afterId, $limit )
    {
        return $this->db->arrayQuery( 'SELECT id, contentobject_id AS object_id, version, language_code AS language FROM expai_draft_log'
            . " WHERE source = 'translation' AND id > " . (int) $afterId . ' ORDER BY id', array( 'limit' => max( 1, (int) $limit ) ) );
    }

    /** eZTableList() only knows the prefix `ez`, so expai_draft_log is asked for directly. D:add-workflow-integrations/7 */
    public static function tableExists( $db, $table = 'expai_draft_log' )
    {
        return (bool) $db->arrayQuery( "SHOW TABLES LIKE '" . addslashes( $table ) . "'" );
    }

    /** @return bool the gate event is in the content/publish/before workflow; without it a publish would skip the review */
    public static function gateWired( array $facts )
    {
        return expWorkflowGateInstallerLogic::action( $facts ) === expWorkflowGateInstallerLogic::ACTION_NONE;
    }

    /** First run: starts at the newest row, so old drafts are not published retroactively. D:add-workflow-integrations/7 */
    public function watermark()
    {
        $row = eZSiteData::fetchByName( self::SITE_DATA );
        if ( $row )
            return (int) $row->attribute( 'value' );
        $max = $this->db->arrayQuery( 'SELECT MAX(id) AS m FROM expai_draft_log' );
        $start = $max && isset( $max[0]['m'] ) ? (int) $max[0]['m'] : 0;
        $this->setWatermark( $start );
        return $start;
    }

    public function setWatermark( $id )
    {
        $row = eZSiteData::fetchByName( self::SITE_DATA );
        if ( !$row )
            $row = eZSiteData::create( self::SITE_DATA, '' );
        $row->setAttribute( 'value', (string) (int) $id );
        $row->store();
    }

    /** Still a draft, no running instance, and a published definition is bound to it. */
    public function eligible( array $row )
    {
        // Without the gate the publish would go live unreviewed. D:add-workflow-integrations/7
        if ( !self::gateWired( expWorkflowGateInstaller::facts() ) )
        {
            eZDebug::writeError( 'the workflow gate is not wired into content/publish: translation drafts are not published', __METHOD__ );
            return false;
        }
        $object = eZContentObject::fetch( (int) $row['object_id'] );
        $version = $object ? $object->version( (int) $row['version'] ) : false;
        if ( !$version || (int) $version->attribute( 'status' ) !== eZContentObjectVersion::STATUS_DRAFT
            || $this->repository->runningForVersion( (int) $row['object_id'], (int) $row['version'] ) )
            return false;
        $paths = array();
        foreach ( $object->assignedNodes() as $node )
            $paths[] = $node->attribute( 'path_string' );
        $facts = array( 'class' => $object->attribute( 'class_identifier' ), 'section' => (int) $object->attribute( 'section_id' ),
                        'paths' => $paths, 'language' => (string) $row['language'] );
        $store = new expWorkflowDefinitionStore();
        $rule = ( new expWorkflowBindingResolver() )->resolve( ( new expWorkflowBindingStore() )->listRules(), $facts,
            static function ( $identifier ) use ( $store ) { return $store->fetch( $identifier ) !== null; } );
        return $rule !== null;
    }

    /** As the draft's creator; the gate then starts the instance and submits. */
    public function publish( array $row )
    {
        $object = eZContentObject::fetch( (int) $row['object_id'] );
        $version = $object ? $object->version( (int) $row['version'] ) : false;
        $creator = $version ? eZUser::fetch( (int) $version->attribute( 'creator_id' ) ) : null;
        if ( !$creator )
            return false;
        $previous = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( $creator, $creator->attribute( 'contentobject_id' ) );
        try
        {
            eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => (int) $row['object_id'], 'version' => (int) $row['version'] ) );
        }
        catch ( Throwable $e )
        {
            // The sweep stops at a failed row and retries it next run. D:add-workflow-integrations/7
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
            return false;
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $previous, $previous->attribute( 'contentobject_id' ) );
        }
        return true;
    }
}
