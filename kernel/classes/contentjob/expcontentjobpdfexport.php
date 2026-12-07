<?php
/**
 * File containing the expContentJobPdfExport class.
 *
 * The content job 'pdfexport': a node (and, for a tree, its children of the chosen classes) as PDF, drawn in the
 * background by the kernel's PDF export (expPDFExportGenerator::render(): the templates node/view/pdf.tpl and
 * execute_pdf.tpl, overridable per class, node or section as for Setup > PDF export), as the user who asked for it (the
 * worker runs as the job's owner, so the templates fetch what that user may read). The file lies next to the job
 * (var/<site>/jobs/content/<id>.pdf, no web access) and goes with the job when finished jobs are purged
 * ([ContentJobSettings] KeepDays). The API sets export and bulk hand out a short-lived signed address of it
 * (doc/eng-us/headless/pdf-export.md).
 *
 * Parameters: node_id, tree (bool: the children too), classes (class identifiers of the children a tree takes;
 * default: every class), title (the front page, optional: no front page without it). validate() needs content/pdf
 * on the node (eZContentObject::canPdf(), the rule of content/pdf/<node>).
 *
 * One batch: the PDF is drawn into a temporary file of the cluster and moved into the job store, so a job resumed after
 * a crash draws it again. The result: file, name, format (pdf), bytes, sha256.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentJobPdfExport implements expContentJobType
{
    /** The suffix of the PDF in the job store */
    const SUFFIX = '.pdf';

    /** The formats (as expContentJobContentExport::FORMATS: format => media type) */
    const FORMATS = array( 'pdf' => 'application/pdf' );

    /**
     * The PDF of a job.
     *
     * @param expContentJob|string $job
     * @return string
     */
    public static function file( $job )
    {
        return expContentJobStore::path( is_object( $job ) ? $job->id() : (string)$job, self::SUFFIX );
    }

    /**
     * The class ids of identifiers, as the PDF export keeps them ("1:16:23"; pure apart from the class lookup).
     *
     * @param string[] $identifiers
     * @return string
     */
    public static function classIds( array $identifiers )
    {
        $ids = array();
        foreach ( $identifiers as $identifier )
        {
            $class = eZContentClass::fetchByIdentifier( $identifier );
            if ( $class )
                $ids[] = (string)$class->attribute( 'id' );
        }
        return implode( ':', $ids );
    }

    public function validate( array $params, eZUser $user )
    {
        $nodeId = isset( $params['node_id'] ) ? (int)$params['node_id'] : 0;
        $node = $nodeId > 1 ? eZContentObjectTreeNode::fetch( $nodeId ) : null;
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            throw new expContentJobException( "There is no node $nodeId you may read." );
        $object = $node->attribute( 'object' );
        if ( !$object instanceof eZContentObject || !$object->canPdf() )
            throw new expContentJobException( "You may not export node $nodeId as PDF (content/pdf)." );
        $classes = array();
        foreach ( isset( $params['classes'] ) ? (array)$params['classes'] : array() as $identifier )
        {
            if ( !is_string( $identifier ) || !preg_match( '/^[a-z0-9_]{1,50}$/', $identifier ) )
                throw new expContentJobException( 'A class is a class identifier (a-z, 0-9, _).' );
            if ( !eZContentClass::fetchByIdentifier( $identifier ) )
                throw new expContentJobException( "There is no class $identifier." );
            $classes[] = $identifier;
        }
        $tree = !empty( $params['tree'] );
        $title = isset( $params['title'] ) ? trim( (string)$params['title'] ) : '';
        if ( mb_strlen( $title ) > 200 )
            throw new expContentJobException( 'The title is at most 200 characters.' );
        $count = 1;
        if ( $tree )
        {
            $fetch = array( 'Depth' => 1, 'DepthOperator' => 'eq' );
            if ( $classes )
                $fetch += array( 'ClassFilterType' => 'include', 'ClassFilterArray' => $classes );
            $count += (int)eZContentObjectTreeNode::subTreeCountByNodeID( $fetch, $nodeId );
        }
        return array( 'node_id' => $nodeId, 'path' => (string)$node->attribute( 'path_string' ), 'tree' => $tree,
                      'classes' => array_values( array_unique( $classes ) ), 'title' => $title, 'name' => (string)$object->attribute( 'name' ),
                      'total' => $count );
    }

    public function countNodes( array $params )
    {
        return isset( $params['total'] ) ? (int)$params['total'] : 1;
    }

    public function locks( array $params )
    {
        // reads only
        return array();
    }

    public function describe( array $params )
    {
        return sprintf( 'PDF of node %d%s', (int)$params['node_id'], !empty( $params['tree'] ) ? ' and its children' : '' );
    }

    /**
     * The PDF export the generator draws (not stored).
     *
     * @param array $params normalized
     * @param int $userId
     * @return eZPDFExport
     */
    public static function export( array $params, $userId )
    {
        $export = eZPDFExport::create( (int)$userId );
        $export->setAttribute( 'title', $params['title'] !== '' ? $params['title'] : (string)$params['name'] );
        $export->setAttribute( 'source_node_id', (int)$params['node_id'] );
        $export->setAttribute( 'export_structure', !empty( $params['tree'] ) ? 'tree' : 'node' );
        $export->setAttribute( 'export_classes', self::classIds( (array)$params['classes'] ) );
        $export->setAttribute( 'show_frontpage', $params['title'] !== '' ? 1 : 0 );
        $export->setAttribute( 'intro_text', $params['title'] );
        $export->setAttribute( 'pdf_filename', 'node-' . (int)$params['node_id'] . '.pdf' );
        return $export;
    }

    public function prepare( expContentJob $job )
    {
    }

    public function runBatch( expContentJob $job, $batchSize )
    {
        $params = $job->params();
        $file = self::file( $job );
        $partial = expPDFExportGenerator::temporaryPath();
        if ( !expPDFExportGenerator::render( self::export( $params, $job->userID() ), $partial ) )
        {
            expPDFExportGenerator::discard( $partial );
            throw new expContentJobException( 'The PDF of node ' . (int)$params['node_id'] . ' could not be drawn (is the node gone?).' );
        }
        $handler = eZClusterFileHandler::instance( $partial );
        $pdf = (string)$handler->fetchContents();
        expPDFExportGenerator::discard( $partial );
        if ( strncmp( $pdf, '%PDF-', 5 ) !== 0 )
            throw new expContentJobException( 'The PDF export did not write a PDF.' );
        if ( @file_put_contents( $file, $pdf ) !== strlen( $pdf ) )
            throw new expContentJobException( "The PDF $file could not be written (disk full?)." );
        @chmod( $file, eZFile::fileMode( 0660 ) );
        expContentJobStore::fixOwner( $file );
        $total = (int)$params['total'];
        return array( 'done' => $total, 'finished' => true, 'done_total' => $total, 'message' => sprintf( '%d bytes', strlen( $pdf ) ) );
    }

    public function afterBatch( expContentJob $job )
    {
    }

    public function finish( expContentJob $job )
    {
        $params = $job->params();
        $file = self::file( $job );
        $job->setResult( 'file', basename( $file ) );
        $job->setResult( 'name', 'node-' . (int)$params['node_id'] . '.pdf' );
        $job->setResult( 'format', 'pdf' );
        $job->setResult( 'bytes', is_file( $file ) ? (int)filesize( $file ) : 0 );
        $job->setResult( 'sha256', is_file( $file ) ? hash_file( 'sha256', $file ) : '' );
    }
}

?>
