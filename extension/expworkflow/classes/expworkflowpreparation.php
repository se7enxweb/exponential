<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Pages in preparation: a hidden node whose object has the site data row `expai-page-prepared-<object id>`, written
 * with the page by expai (its value is the remote id prefix `expai-page-` plus a key). The row is the proof and the
 * only mark: a remote id can be set and changed through other interfaces (services, imports, tools) and a site data
 * row cannot, so changing the remote id later neither makes a page nor frees one.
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
     *              and every such page is bound to a workflow, so that its release is reviewed
     */
    public static function passes( eZContentObject $object, eZContentObjectVersion $version )
    {
        $pages = array();
        $marked = self::isPreparedObject( $object );
        $objectId = (int) $object->attribute( 'id' );
        foreach ( $object->assignedNodes( false ) as $row )
            $pages[] = static::preparationPages( (string) $row['path_string'] );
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
            $found = static::preparationPages( (string) $parent['path_string'] );
            if ( !$found && $marked && (int) $assignment->attribute( 'is_hidden' ) === 1 )
                $found = array( $objectId );
            $pages[] = $found;
        }
        return static::pagesPass( $pages ) && self::passAllowed();
    }

    /**
     * @param array $locationPages per location the object ids of the pages in preparation it lies below (see preparationPages())
     * @return bool there is a location, each lies below a page in preparation, and each such page is bound to a workflow:
     *              an unbound page is shown without a review, so what passed below it would never be reviewed
     */
    public static function pagesPass( array $locationPages )
    {
        if ( !$locationPages )
            return false;
        $bound = array();
        foreach ( $locationPages as $pages )
        {
            if ( !$pages )
                return false;
            foreach ( $pages as $pageId )
            {
                if ( !isset( $bound[(int) $pageId] ) )
                    $bound[(int) $pageId] = static::pageBound( (int) $pageId );
                if ( !$bound[(int) $pageId] )
                    return false;
            }
        }
        return true;
    }

    /**
     * Listener of the kernel filter content/relocate, asked before a node is moved or the object gets another location:
     * what passed the gate below a page in preparation must not leave the page before its release, or it would go live
     * without a review. Moving the page itself, and anything within the page, is allowed.
     * @param bool $allowed
     * @param eZContentObjectTreeNode $node the node that is moved, or the node a location is added from
     * @param eZContentObjectTreeNode $newParent the new parent
     * @return bool
     */
    public static function mayRelocate( $allowed, $node, $newParent )
    {
        try
        {
            if ( $allowed && $node instanceof eZContentObjectTreeNode && $newParent instanceof eZContentObjectTreeNode && self::reviewRelease() )
                return static::relocationAllowed( (string) $node->attribute( 'path_string' ), (string) $newParent->attribute( 'path_string' ) );
        }
        catch ( \Throwable $e )
        {
            // fail closed: an error must not let a node out of a page in preparation
            eZDebug::writeError( get_class( $e ) . ': ' . $e->getMessage(), __METHOD__ );
            return false;
        }
        return $allowed;
    }

    /** @return bool the node is not below a page in preparation, or the new parent lies below a page in preparation as well */
    protected static function relocationAllowed( $nodePath, $newParentPath )
    {
        $parentOfNode = preg_replace( '#[^/]+/$#', '', rtrim( $nodePath, '/' ) . '/' );
        // below a page: a page in preparation among the ancestors (the node itself is the page when only it is hidden and proven)
        if ( !static::preparationPages( $parentOfNode ) )
            return true;
        return (bool) static::preparationPages( $newParentPath );
    }

    /** @return bool showing this node is held for review: it is hidden, its object is a page in preparation (prefix and proof), ReviewRelease is on */
    public static function isHeldRelease( eZContentObjectTreeNode $node )
    {
        if ( (int) $node->attribute( 'is_hidden' ) !== 1 || !self::reviewRelease() )
            return false;
        $object = $node->object();
        return $object instanceof eZContentObject && self::isPreparedObject( $object );
    }

    /** @return bool the object has the site data row that proves a page in preparation (see the class comment) */
    public static function isPreparedObject( eZContentObject $object )
    {
        return static::proven( (int) $object->attribute( 'id' ) );
    }

    /** @return bool the proof row of the object exists and holds a remote id of a page in preparation */
    protected static function proven( $objectId )
    {
        if ( $objectId <= 0 )
            return false;
        $value = static::proofValue( $objectId );
        return $value !== null && strpos( $value, self::PAGE_PREFIX ) === 0;
    }

    /** @return string|null the value of the proof row of the object, null without one */
    protected static function proofValue( $objectId )
    {
        $proof = eZSiteData::fetchByName( self::PROOF_PREFIX . (int) $objectId );
        return $proof instanceof eZSiteData ? (string) $proof->attribute( 'value' ) : null;
    }

    /** @return int[] object ids of the proven pages in preparation among the nodes of the path (the node itself included) that are hidden */
    protected static function preparationPages( $pathString )
    {
        $ids = array_filter( array_map( 'intval', explode( '/', trim( $pathString, '/' ) ) ) );
        if ( !$ids )
            return array();
        $rows = eZDB::instance()->arrayQuery( 'SELECT DISTINCT contentobject_id AS id FROM ezcontentobject_tree'
            . ' WHERE node_id IN ( ' . implode( ', ', $ids ) . ' ) AND is_hidden = 1' );
        $pages = array();
        foreach ( $rows as $row )
        {
            if ( static::proven( (int) $row['id'] ) )
                $pages[] = (int) $row['id'];
        }
        return $pages;
    }

    /** @return bool a workflow is bound to the page, as the release gate resolves it (published version, class, locations, section) */
    protected static function pageBound( $objectId )
    {
        $page = eZContentObject::fetch( (int) $objectId );
        $version = $page instanceof eZContentObject ? $page->currentVersion() : false;
        if ( !$version )
            return false;
        $store = new expWorkflowDefinitionStore();
        $facts = expWorkflowKernelBindingFacts::forVersion( $page, $version, '' );
        $rule = ( new expWorkflowBindingResolver() )->resolve( ( new expWorkflowBindingStore() )->listRules(), $facts,
            static function ( $identifier ) use ( $store ) { return $store->fetch( $identifier ) !== null; } );
        return $rule !== null;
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
