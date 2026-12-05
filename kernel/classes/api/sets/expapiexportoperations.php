<?php
/**
 * The set export (doc/eng-us/headless/pdf-export.md): content as PDF, drawn in the background by the kernel's PDF
 * export (the content job pdfexport, expContentJobPdfExport: the templates node/view/pdf.tpl and execute_pdf.tpl, as
 * content/pdf/<node> and Setup > PDF export use them), handed out as a short-lived signed download, with the job and
 * download machinery of the set bulk:
 *
 *   POST /api/content/v1/export/pdf                 exportPdf          dryRun: the plan (nodes, description), no job;
 *                                                                      else the job is created and its worker started
 *   GET  /api/content/v1/export/pdf/{id}            exportPdfJob       the job: state and progress
 *   GET  /api/content/v1/export/pdf/{id}/download   exportPdfDownload  a signed address of the finished PDF
 *   GET  /api/content/v1/export/pdf/{id}/file       (no operation)     the PDF itself, for a valid signed address
 *
 * Policy content/pdf, checked again per node (eZContentObject::canPdf(): its Class, Section ... limitations), for
 * signed-in users only (a job has an owner). A job is seen by its owner and content/jobs, as in the set bulk; its
 * progress is in the job events of the set bulk (job.started ... job.finished) where that set is on.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiExportOperations implements expApiOperationProvider
{
    const TYPE = 'pdfexport';

    public function set()
    {
        return 'export';
    }

    public function description()
    {
        return 'Content as PDF: a background job of the kernel\'s PDF export, handed out as a signed download.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expContentJob' ) && class_exists( 'expPDFExportGenerator' ) && isset( expContentJob::types()[self::TYPE] );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $int = array( 'type' => 'integer' );
        return array(
            'ExportPdfJob' => array(
                'type' => 'object', 'required' => array( 'id', 'state', 'nodeId', 'tree', 'mine', 'created', 'finished', 'done', 'total', 'percent', 'error', 'bytes' ),
                'properties' => array(
                    'id' => $string,
                    'state' => array( 'type' => 'string', 'enum' => array( 'queued', 'running', 'done', 'failed', 'cancelled' ) ),
                    'nodeId' => $int, 'tree' => array( 'type' => 'boolean' ),
                    'mine' => array( 'type' => 'boolean' ),
                    'created' => array( 'type' => 'string', 'description' => 'ISO 8601.' ), 'finished' => $nullableString,
                    'done' => $int, 'total' => $int, 'percent' => $int,
                    'error' => $nullableString,
                    'bytes' => array( 'type' => array( 'integer', 'null' ), 'description' => 'The size of the PDF once it is done.' ),
                ),
            ),
            'ExportPdfPlan' => array(
                'type' => 'object', 'required' => array( 'description', 'nodes', 'nodeId', 'tree', 'classes', 'title' ),
                'properties' => array( 'description' => $string, 'nodes' => array( 'type' => 'integer', 'description' => 'The nodes the PDF draws.' ),
                                       'nodeId' => $int, 'tree' => array( 'type' => 'boolean' ),
                                       'classes' => array( 'type' => 'array', 'items' => $string ), 'title' => $string ),
            ),
            'ExportPdfStart' => array(
                'type' => 'object', 'required' => array( 'dryRun', 'plan', 'job', 'spawned' ),
                'properties' => array(
                    'dryRun' => array( 'type' => 'boolean' ),
                    'plan' => array( '$ref' => '#/components/schemas/ExportPdfPlan' ),
                    'job' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/ExportPdfJob' ), array( 'type' => 'null' ) ) ),
                    'spawned' => array( 'type' => 'boolean', 'description' => 'The worker was started; otherwise the cronjob starts it.' ),
                ),
            ),
            'ExportPdfDownload' => array(
                'type' => 'object', 'required' => array( 'url', 'expires', 'name', 'bytes', 'sha256' ),
                'properties' => array(
                    'url' => array( 'type' => 'string', 'description' => 'The PDF, without signing in, until expires: a capability, do not share it.' ),
                    'expires' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                    'name' => $string, 'bytes' => $int, 'sha256' => $string,
                ),
            ),
        );
    }

    public function operations()
    {
        $id = array( 'id' => array( 'type' => 'string', 'pattern' => '^[0-9a-z][0-9a-z-]{5,63}$' ) );
        $common = array( 'policy' => array( 'content', 'pdf' ), 'internal' => true );
        return array(
            array( 'id' => 'export.pdf', 'kind' => 'mutation', 'http' => array( 'POST', '/pdf' ),
                   'summary' => 'Plans a PDF of a node (dryRun: nothing written) or starts the job that draws it.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'nodeId' ), 'properties' => array(
                       'nodeId' => array( 'type' => 'integer', 'minimum' => 2 ),
                       'tree' => array( 'type' => 'boolean', 'default' => false, 'description' => 'The children too (one level), as a tree export of Setup > PDF export.' ),
                       'classes' => array( 'type' => 'array', 'maxItems' => 50, 'items' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]{1,50}$' ),
                                           'description' => 'The classes of the children a tree takes (default: every class).' ),
                       'title' => array( 'type' => 'string', 'maxLength' => 200, 'description' => 'A front page with this title (default: none).' ),
                       'dryRun' => array( 'type' => 'boolean', 'default' => false ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/ExportPdfStart' ), 'events' => array( 'job.started', 'job.finished' ),
                   'handler' => array( __CLASS__, 'pdf' ) ) + $common,
            array( 'id' => 'export.pdfJob', 'http' => array( 'GET', '/pdf/{id}' ), 'summary' => 'A PDF job: its state and progress.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => $id ),
                   'output' => array( '$ref' => '#/components/schemas/ExportPdfJob' ), 'handler' => array( __CLASS__, 'job' ) ) + $common,
            array( 'id' => 'export.pdfDownload', 'http' => array( 'GET', '/pdf/{id}/download' ),
                   'summary' => 'A short-lived signed address of the finished PDF, for the user who asked for it or content/jobs.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => $id ),
                   'output' => array( '$ref' => '#/components/schemas/ExportPdfDownload' ), 'handler' => array( __CLASS__, 'download' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ handlers

    /**
     * @return array the parameters of the job type from the input (pure)
     */
    public static function params( array $input )
    {
        return array( 'node_id' => (int)$input['nodeId'], 'tree' => !empty( $input['tree'] ),
                      'classes' => isset( $input['classes'] ) ? array_values( (array)$input['classes'] ) : array(),
                      'title' => isset( $input['title'] ) ? (string)$input['title'] : '' );
    }

    public static function pdf( array $input, expApiOperationCall $call )
    {
        if ( !$call->user->isRegistered() )
            throw new expApiProblem( 401, 'Sign in to export a PDF: the job belongs to a user.', 'unauthorized' );
        $params = self::params( $input );
        try
        {
            $handler = expContentJob::handler( self::TYPE );
            $normalized = $handler->validate( $params, $call->user );
            $plan = array( 'description' => (string)$handler->describe( $normalized ), 'nodes' => (int)$handler->countNodes( $normalized ),
                           'nodeId' => (int)$normalized['node_id'], 'tree' => (bool)$normalized['tree'], 'classes' => $normalized['classes'],
                           'title' => (string)$normalized['title'] );
            if ( !empty( $input['dryRun'] ) )
                return array( 'dryRun' => true, 'plan' => $plan, 'job' => null, 'spawned' => false );
            $params['mode'] = 'job';
            $job = expContentJob::create( self::TYPE, $params, $call->user );
        }
        catch ( expContentJobException $e )
        {
            throw new expApiProblem( (int)$e->getCode() === 409 ? 409 : 422, $e->getMessage(), (int)$e->getCode() === 409 ? 'locked' : 'refused' );
        }
        $spawned = expApiBulkOperations::spawn( $job );
        $fresh = expContentJob::fetch( $job->id() );
        return array( 'dryRun' => false, 'plan' => $plan, 'job' => self::answer( $fresh ? $fresh : $job, $call->user ), 'spawned' => $spawned );
    }

    /**
     * @return expContentJob a PDF job the user may see; 404 otherwise, as for an unknown one
     */
    protected static function pdfJob( $id, eZUser $user )
    {
        $job = expApiBulkOperations::visibleJob( (string)$id, $user );
        if ( $job->type() !== self::TYPE )
            throw new expApiProblem( 404, "There is no PDF job $id you may see." );
        return $job;
    }

    public static function job( array $input, expApiOperationCall $call )
    {
        return self::answer( self::pdfJob( $input['id'], $call->user ), $call->user );
    }

    public static function download( array $input, expApiOperationCall $call )
    {
        $answer = expApiBulkOperations::signedDownload( self::pdfJob( $input['id'], $call->user ), $call, '/export/pdf/' );
        unset( $answer['format'] );
        return $answer;
    }

    /**
     * @return array a PDF job as the contract shows it
     */
    public static function answer( expContentJob $job, eZUser $user )
    {
        $iso = function ( $time ) { return $time > 0 ? gmdate( 'Y-m-d\TH:i:s\Z', (int)$time ) : null; };
        $params = $job->params();
        $progress = $job->progress();
        $result = $job->result();
        return array( 'id' => $job->id(), 'state' => $job->state(), 'nodeId' => (int)( $params['node_id'] ?? 0 ), 'tree' => !empty( $params['tree'] ),
                      'mine' => $job->userID() === (int)$user->attribute( 'contentobject_id' ),
                      'created' => (string)$iso( $job->created() ), 'finished' => $iso( $job->finished() ),
                      'done' => (int)$progress['done'], 'total' => (int)$progress['total'], 'percent' => (int)$progress['percent'],
                      'error' => $job->error() !== '' ? $job->error() : null,
                      'bytes' => $job->state() === 'done' && isset( $result['bytes'] ) ? (int)$result['bytes'] : null );
    }
}

?>
