<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package expworkflow
 */

/**
 * Publishes the version of an instance that sits in a `published` stage while no kernel publish process waits for it.
 *
 * The publish gate only finishes a publish whose process it deferred. An instance moved into `published` by a fire
 * outside that process (the Workflow tab, the dashboard, fire.php, a job or a timer after the gate had sent the
 * version back to draft) has no process, so nothing would publish it. The cron part `expworkflow` calls this port:
 * the publish operation runs as the version's creator, and the gate accepts it because the stage is `published`.
 * Used by expWorkflowSweep.
 */
class expWorkflowStagePublisher
{
    /** @var eZDBInterface */
    protected $db;

    /** @var callable expWorkflowInstance => expWorkflowDefinition|null */
    protected $definitionOf;

    public function __construct( callable $definitionOf, $db = null )
    {
        $this->definitionOf = $definitionOf;
        $this->db = $db ?: eZDB::instance();
    }

    /**
     * Instances in a `published` stage whose version is a draft or pending, newest first, without a kernel process
     * for the version and without a newer published version of the object.
     *
     * @param int $limit
     * @return expWorkflowInstance[]
     */
    public function candidates( $limit )
    {
        // The stage kind lives in the definition body: read in pages until enough are found, so instances in other
        // stages never hide one. D:fix-workflow-runtime-robustness/9
        $limit = max( 1, (int) $limit );
        $page = $limit * 5;
        $out = array();
        for ( $offset = 0; ; $offset += $page )
        {
            // Publish lookups see publish instances only; change gates use runningForOperation(). D:add-workflow-content-change-gates/3
            $rows = $this->db->arrayQuery( 'SELECT i.* FROM expwf_instance i, ezcontentobject_version v'
                . ' WHERE v.contentobject_id = i.object_id AND v.version = i.obj_version'
                . " AND i.operation = 'publish' AND i.status IN ( 'running', 'finished' )"
                . ' AND v.status IN ( ' . (int) eZContentObjectVersion::STATUS_DRAFT . ', ' . (int) eZContentObjectVersion::STATUS_PENDING . ' )'
                . ' ORDER BY i.modified DESC, i.id DESC', array( 'offset' => $offset, 'limit' => $page ) );
            foreach ( $rows ?: array() as $row )
            {
                $instance = expWorkflowInstance::fromRow( $row );
                if ( self::isPublishedStage( call_user_func( $this->definitionOf, $instance ), $instance->stage )
                    && !$this->hasProcess( $instance ) && !$this->hasNewerPublishedVersion( $instance ) )
                    $out[] = $instance;
                if ( count( $out ) >= $limit )
                    return $out;
            }
            if ( !$rows || count( $rows ) < $page )
                return $out;
        }
    }

    /** @return bool the stage of the definition has the kind `published` */
    public static function isPublishedStage( $definition, $stageId )
    {
        if ( !$definition instanceof expWorkflowDefinition )
            return false;
        $stage = $definition->stage( (string) $stageId );
        return $stage !== null && ( $stage['kind'] ?? null ) === 'published';
    }

    /**
     * Runs the kernel's publish operation for the instance's version as the version's creator.
     *
     * @return bool the version is published afterwards
     */
    public function publish( expWorkflowInstance $instance )
    {
        $object = eZContentObject::fetch( (int) $instance->objectId );
        $version = $object ? $object->version( (int) $instance->version ) : false;
        $creator = $version ? eZUser::fetch( (int) $version->attribute( 'creator_id' ) ) : null;
        if ( !$creator )
        {
            eZDebug::writeError( 'instance ' . $instance->uuid . ': version ' . (int) $instance->version . ' of object '
                . (int) $instance->objectId . ' or its creator is missing; not published', __METHOD__ );
            return false;
        }
        $previous = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( $creator, $creator->attribute( 'contentobject_id' ) );
        try
        {
            eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => (int) $instance->objectId, 'version' => (int) $instance->version ) );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'instance ' . $instance->uuid . ': ' . $e->getMessage(), __METHOD__ );
            return false;
        }
        finally
        {
            eZUser::setCurrentlyLoggedInUser( $previous, $previous->attribute( 'contentobject_id' ) );
        }
        eZContentObject::clearCache( array( (int) $instance->objectId ) );
        $after = eZContentObjectVersion::fetchVersion( (int) $instance->version, (int) $instance->objectId );
        $published = $after && (int) $after->attribute( 'status' ) === eZContentObjectVersion::STATUS_PUBLISHED;
        if ( !$published )
            eZDebug::writeError( 'instance ' . $instance->uuid . ': the publish operation did not publish version '
                . (int) $instance->version . ' of object ' . (int) $instance->objectId, __METHOD__ );
        return $published;
    }

    /** A kernel workflow process of the version (the gate's deferred one or another workflow) finishes it itself. */
    protected function hasProcess( expWorkflowInstance $instance )
    {
        $where = 'content_id = ' . (int) $instance->objectId . ' AND content_version = ' . (int) $instance->version;
        if ( (int) $instance->processId > 0 )
            $where = '( ' . $where . ' ) OR id = ' . (int) $instance->processId;
        $rows = $this->db->arrayQuery( 'SELECT id FROM ezworkflow_process WHERE ' . $where, array( 'limit' => 1 ) );
        return (bool) $rows;
    }

    /** Publishing an older version would replace the live one. */
    protected function hasNewerPublishedVersion( expWorkflowInstance $instance )
    {
        $rows = $this->db->arrayQuery( 'SELECT version FROM ezcontentobject_version WHERE contentobject_id = ' . (int) $instance->objectId
            . ' AND status = ' . (int) eZContentObjectVersion::STATUS_PUBLISHED . ' AND version > ' . (int) $instance->version, array( 'limit' => 1 ) );
        return (bool) $rows;
    }
}
