<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Pages in preparation: a hidden node whose object carries the remote id prefix `expai-page-` and a site data row
 * `expai-page-prepared-<object id>` holding that remote id. expai writes both when it creates the page; the row is the
 * proof, because a remote id can be set through other interfaces (services, imports, tools) and a site data row cannot.
 * Publications into such a page pass the publish gate; showing the page is the step the gate reviews
 * (`[PublishGate] PassHiddenPreparation`, `ReviewRelease`).
 */
class expWorkflowPreparation
{
    const PAGE_PREFIX = 'expai-page-';

    /** Name prefix of the site data row that proves a page in preparation; its value is the page's remote id. */
    const PROOF_PREFIX = 'expai-page-prepared-';

    /** @return bool showing a hidden page in preparation waits for the bound workflow */
    public static function reviewRelease()
    {
        return self::enabled( 'ReviewRelease' );
    }

    /**
     * Passing is allowed only when the release is reviewed for sure: both settings, the hide operation with triggers
     * and the gate in the content/hide/before workflow. Otherwise the tree would go live unreviewed.
     */
    public static function passAllowed()
    {
        return self::enabled( 'PassHiddenPreparation' ) && self::reviewRelease()
            && eZOperationHandler::operationIsAvailable( 'content_hide' )
            && expWorkflowGateInstallerLogic::gateCount( expWorkflowGateInstaller::releaseEvents() ) > 0;
    }

    /**
     * @return bool the publication passes the gate: every location it has or gets lies in the subtree of a hidden
     *              page in preparation (the page itself: its new location is hidden and its object is proven, see isPreparedObject())
     */
    public static function passes( eZContentObject $object, eZContentObjectVersion $version )
    {
        $pathsOk = array();
        $marked = self::isPreparedObject( $object );
        $objectId = (int) $object->attribute( 'id' );
        $locations = 0;
        foreach ( $object->assignedNodes( false ) as $row )
        {
            $locations++;
            $pathsOk[] = self::inPreparation( (string) $row['path_string'] );
        }
        foreach ( $version->attribute( 'node_assignments' ) as $assignment )
        {
            if ( in_array( (int) $assignment->attribute( 'op_code' ), array( eZNodeAssignment::OP_CODE_REMOVE, eZNodeAssignment::OP_CODE_REMOVE_NOP ), true ) )
                continue;
            $parentNodeId = (int) $assignment->attribute( 'parent_node' );
            if ( eZContentObjectTreeNode::fetchNode( $objectId, $parentNodeId ) instanceof eZContentObjectTreeNode )
                continue; // an existing location, checked above
            $parent = eZContentObjectTreeNode::fetch( $parentNodeId, false, false );
            if ( !is_array( $parent ) )
                return false;
            $locations++;
            $pathsOk[] = self::inPreparation( (string) $parent['path_string'] )
                || ( $marked && (int) $assignment->attribute( 'is_hidden' ) === 1 );
        }
        if ( $locations === 0 || in_array( false, $pathsOk, true ) )
            return false;
        return self::passAllowed();
    }

    /** @return bool showing this node is held for review: it is hidden, its object is a page in preparation (prefix and proof), ReviewRelease is on */
    public static function isHeldRelease( eZContentObjectTreeNode $node )
    {
        if ( (int) $node->attribute( 'is_hidden' ) !== 1 || !self::reviewRelease() )
            return false;
        $object = $node->object();
        return $object instanceof eZContentObject && self::isPreparedObject( $object );
    }

    /** @return bool the object carries the prefix and the site data row that proves it (see the class comment) */
    public static function isPreparedObject( eZContentObject $object )
    {
        return self::proven( (int) $object->attribute( 'id' ), (string) $object->attribute( 'remote_id' ) );
    }

    /** @return bool the remote id carries the prefix and the proof row of the object holds exactly that remote id */
    protected static function proven( $objectId, $remoteId )
    {
        if ( $objectId <= 0 || strpos( $remoteId, self::PAGE_PREFIX ) !== 0 )
            return false;
        $proof = eZSiteData::fetchByName( self::PROOF_PREFIX . (int) $objectId );
        return $proof instanceof eZSiteData && (string) $proof->attribute( 'value' ) === $remoteId;
    }

    /** @return bool a node of the path (the node itself included) is hidden and its object is a proven page in preparation */
    protected static function inPreparation( $pathString )
    {
        $ids = array_filter( array_map( 'intval', explode( '/', trim( $pathString, '/' ) ) ) );
        if ( !$ids )
            return false;
        $rows = eZDB::instance()->arrayQuery( 'SELECT o.id, o.remote_id FROM ezcontentobject_tree t, ezcontentobject o'
            . ' WHERE t.node_id IN ( ' . implode( ', ', $ids ) . ' ) AND t.is_hidden = 1 AND o.id = t.contentobject_id'
            . " AND o.remote_id LIKE '" . self::PAGE_PREFIX . "%'" );
        // LIKE may ignore case; the mark and its proof are checked exactly, as in isHeldRelease().
        foreach ( $rows as $row )
        {
            if ( self::proven( (int) $row['id'], (string) $row['remote_id'] ) )
                return true;
        }
        return false;
    }

    /**
     * Listener of the kernel filter content/show (site.ini [Event] Listeners[]), asked by the ways that show a hidden
     * node without the hide operation (the edit form, the content job reveal): a page in preparation stays hidden, its
     * showing is the reviewed hide operation.
     * @return bool whether the node may be shown that way
     */
    public static function mayShow( $allowed, $node )
    {
        try
        {
            if ( $allowed && $node instanceof eZContentObjectTreeNode && self::isHeldRelease( $node ) )
            {
                eZDebug::writeWarning( 'Node ' . (int) $node->attribute( 'node_id' ) . ' is a page in preparation: it is shown by its reviewed release only.', __METHOD__ );
                return false;
            }
        }
        catch ( \Throwable $e )
        {
            // fail closed: an error must not show a page in preparation unreviewed
            eZDebug::writeError( get_class( $e ) . ': ' . $e->getMessage(), __METHOD__ );
            return false;
        }
        return $allowed;
    }

    /** A missing setting counts as disabled: the gate then behaves as before. */
    protected static function enabled( $name )
    {
        $ini = eZINI::instance( 'expworkflow.ini' );
        return $ini->hasVariable( 'PublishGate', $name ) && $ini->variable( 'PublishGate', $name ) === 'enabled';
    }
}
