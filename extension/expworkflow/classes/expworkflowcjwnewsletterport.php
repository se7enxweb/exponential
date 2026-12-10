<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The real newsletter port: the only place expworkflow calls cjw_newsletter. It follows
 * CjwNewsletterScheduleRunner::execute() (copy, add the article, refuse an edition in process, approval, send object,
 * segment, creator, store, sendFormStored). D:add-workflow-newsletter-send-action/2
 *
 * Every public method starts with the availability check; the newsletter classes are only named inside methods, never
 * at load time. send() validates the whole request and the state of the content version before the first write, and
 * throws expQueueRetryableException only before that first write (a retry after the copy would copy twice).
 */
class expWorkflowCjwNewsletterPort implements expWorkflowNewsletterPort
{
    const MODE_NONE = 0;
    const MODE_SINGLE = 1;
    const MODE_WORKFLOW = 2;

    public function listExists( int $listId ): bool
    {
        $this->guard();
        return $this->lookupList( $listId );
    }

    public function editionBelongs( int $editionId, int $listId ): bool
    {
        $this->guard();
        return $listId > 0 && $this->lookupEditionList( $editionId ) === $listId;
    }

    public function segmentBelongs( int $segmentId, int $listId ): bool
    {
        $this->guard();
        return $listId > 0 && $this->lookupSegmentList( $segmentId ) === $listId;
    }

    public function send( array $request ): array
    {
        $this->guard();
        $this->validate( $request );
        return $this->makeSend( $request );
    }

    public function testMail( int $editionId, int $userId ): bool
    {
        $this->guard();
        $edition = eZContentObject::fetch( $editionId );
        $user = eZUser::fetch( $userId );
        if ( !$edition instanceof eZContentObject || $edition->attribute( 'class_identifier' ) !== 'cjw_newsletter_edition'
            || !$user instanceof eZUser || trim( (string) $user->attribute( 'email' ) ) === '' )
            return false;
        $mail = new CjwNewsletterMail();
        $result = $mail->sendNewsletterTestMail( $edition->attribute( 'current' ), trim( (string) $user->attribute( 'email' ) ) );
        if ( !is_array( $result ) || $result === array() )
            return false;
        foreach ( $result as $entry )
        {
            if ( is_array( $entry ) ? empty( $entry['send_result'] ) : !$entry )
                return false;
        }
        return true;
    }

    public function describe( array $request ): array
    {
        $this->guard();
        $names = array( 'list' => '', 'edition' => '', 'segment' => '', 'approval' => '' );
        // Names only for what belongs together, the checks of validate(): no name of an arbitrary object id.
        $listId = (int) ( $request['list'] ?? 0 );
        if ( $listId <= 0 || !$this->lookupList( $listId ) )
            return $names;
        $list = eZContentObject::fetch( $listId );
        if ( $list instanceof eZContentObject )
            $names['list'] = (string) $list->attribute( 'name' );
        $editionId = ( $request['source'] ?? '' ) === 'content' ? (int) ( $request['content_object'] ?? 0 ) : (int) ( $request['template'] ?? 0 );
        $edition = $editionId > 0 && $this->lookupEditionList( $editionId ) === $listId ? eZContentObject::fetch( $editionId ) : null;
        if ( $edition instanceof eZContentObject )
            $names['edition'] = (string) $edition->attribute( 'name' );
        $segmentId = (int) ( $request['segment'] ?? 0 );
        if ( $segmentId > 0 && $this->lookupSegmentList( $segmentId ) === $listId )
        {
            $segment = CjwNewsletterSegment::fetch( $segmentId );
            $names['segment'] = $segment ? (string) $segment->attribute( 'name' ) : '';
        }
        $kinds = array( self::MODE_NONE => 'none', self::MODE_SINGLE => 'single', self::MODE_WORKFLOW => 'workflow' );
        $names['approval'] = $kinds[self::approvalKind( CjwNewsletterApprovalFlow::mode( $listId ) )];
        return $names;
    }

    /** @return int 0 none, 1 single step, 2 workflow; any other value is single step, the newsletter's own rule (D5) */
    public static function approvalKind( $mode ): int
    {
        $mode = (int) $mode;
        return in_array( $mode, array( self::MODE_NONE, self::MODE_SINGLE, self::MODE_WORKFLOW ), true ) ? $mode : self::MODE_SINGLE;
    }

    protected function guard(): void
    {
        if ( !expWorkflowNewsletter::available() )
            throw new expQueuePermanentException( 'the newsletter extension is not active', 'newsletter_unavailable' );
    }

    /** Everything that can be known before the first write. */
    protected function validate( array $request ): void
    {
        $list = (int) ( $request['list'] ?? 0 );
        if ( $list <= 0 || !$this->lookupList( $list ) )
            throw new expQueuePermanentException( 'the newsletter list does not exist', 'newsletter_list_missing' );
        $content = ( $request['source'] ?? '' ) === 'content';
        $object = (int) ( $request['content_object'] ?? 0 );
        if ( $content && $this->lookupEditionList( $object ) !== $list )
            throw new expQueuePermanentException( 'the workflow content is not an edition of the list', 'newsletter_source_invalid' );
        // The version that goes out (the edition itself, or the article added to a copy) must be the published one.
        if ( $content || !empty( $request['add_content'] ) )
        {
            $state = $this->lookupVersionState( $object, (int) ( $request['content_version'] ?? 0 ) );
            if ( $state === 'draft' )
                throw new expQueueRetryableException( 'the content version is not published yet', 60, 'newsletter_version_unpublished' );
            if ( $state === 'superseded' )
                throw new expQueuePermanentException( 'the content version is not the current one any more', 'newsletter_version_superseded' );
            if ( $state !== 'published' )
                throw new expQueuePermanentException( 'the content version does not exist', 'newsletter_version_missing' );
            if ( !$content && !$this->lookupHasMainNode( $object ) )
                throw new expQueuePermanentException( 'the content has no location to add as an article', 'newsletter_add_failed' );
        }
        if ( $content )
        {
        }
        else if ( $this->lookupEditionList( (int) ( $request['template'] ?? 0 ) ) !== $list )
        {
            throw new expQueuePermanentException( 'the template is not an edition of the list', 'newsletter_template_missing' );
        }
        $segment = (int) ( $request['segment'] ?? 0 );
        if ( $segment > 0 && $this->lookupSegmentList( $segment ) !== $list )
            throw new expQueuePermanentException( 'the segment does not belong to the list', 'newsletter_segment_missing' );
    }

    /** @return int the list object id the content object is an edition of, 0 when it is none */
    protected function lookupEditionList( $editionId )
    {
        $object = eZContentObject::fetch( (int) $editionId );
        if ( !$object instanceof eZContentObject || $object->attribute( 'class_identifier' ) !== 'cjw_newsletter_edition' )
            return 0;
        $node = $object->attribute( 'main_node' );
        $parent = $node ? eZContentObjectTreeNode::fetch( (int) $node->attribute( 'parent_node_id' ) ) : null;
        return $parent ? (int) $parent->attribute( 'contentobject_id' ) : 0;
    }

    protected function lookupList( $listId )
    {
        return is_object( CjwNewsletterList::fetchByListObjectVersion( (int) $listId, 0 ) );
    }

    protected function lookupSegmentList( $segmentId )
    {
        $segment = CjwNewsletterSegment::fetch( (int) $segmentId );
        return $segment ? (int) $segment->attribute( 'list_contentobject_id' ) : 0;
    }

    protected function lookupHasMainNode( $objectId )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        return $object instanceof eZContentObject && $object->attribute( 'main_node' );
    }

    /** @return string published, draft (not published yet), superseded (published and replaced) or missing */
    protected function lookupVersionState( $objectId, $version )
    {
        $row = eZContentObjectVersion::fetchVersion( (int) $version, (int) $objectId );
        if ( !$row instanceof eZContentObjectVersion )
            return 'missing';
        $status = (int) $row->attribute( 'status' );
        if ( $status === eZContentObjectVersion::STATUS_PUBLISHED )
            return 'published';
        return in_array( $status, array( eZContentObjectVersion::STATUS_DRAFT, eZContentObjectVersion::STATUS_PENDING, eZContentObjectVersion::STATUS_QUEUED ), true ) ? 'draft' : 'superseded';
    }

    /** The writes, after validate(). */
    protected function makeSend( array $request )
    {
        $list = (int) $request['list'];
        $user = (int) ( $request['user'] ?? 0 );
        $scheduled = (int) ( $request['scheduled'] ?? 0 );
        $label = (string) ( $request['approval_label'] ?? '' );

        if ( $request['source'] === 'content' )
        {
            $edition = eZContentObject::fetch( (int) $request['content_object'] );
            if ( !$edition instanceof eZContentObject || (int) $edition->attribute( 'current_version' ) !== (int) ( $request['content_version'] ?? 0 ) )
                throw new expQueuePermanentException( 'the content version is not the current one any more', 'newsletter_version_superseded' );
        }
        else
        {
            $template = eZContentObject::fetch( (int) $request['template'] );
            $title = trim( (string) $template->attribute( 'name' ) . ' ' . date( 'Y-m-d' ) );
            $edition = CjwNewsletterEditionBuilder::copyEdition( $template, $list, $title );
            if ( !$edition )
                throw new expQueuePermanentException( 'the template edition could not be copied', 'newsletter_copy_failed' );
            if ( !empty( $request['add_content'] ) )
            {
                $source = eZContentObject::fetch( (int) $request['content_object'] );
                $node = $source instanceof eZContentObject ? $source->attribute( 'main_node' ) : null;
                if ( !$node || !CjwNewsletterEditionBuilder::addArticle( $edition, $node, CjwNewsletterEditionArticle::ADDED_BY_EDITOR ) )
                    throw new expQueuePermanentException( 'the content could not be added to the edition', 'newsletter_add_failed' );
            }
            $edition = eZContentObject::fetch( (int) $edition->attribute( 'id' ) );
        }

        $content = CjwNewsletterEditionBuilder::editionContent( $edition );
        if ( !$content )
            throw new expQueuePermanentException( 'the edition has no newsletter data', 'newsletter_edition_invalid' );
        if ( $content->isProcess() )
            throw new expQueuePermanentException( 'the edition is being sent already', 'newsletter_edition_in_process' );

        $version = (int) $edition->attribute( 'current_version' );
        $note = '';
        $kind = self::approvalKind( CjwNewsletterApprovalFlow::mode( $list ) );
        if ( $kind !== self::MODE_NONE && !CjwNewsletterApprovalFlow::isApprovedForMode( $edition->attribute( 'id' ), $version, $list ) )
        {
            if ( $kind === self::MODE_SINGLE )
            {
                if ( !CjwNewsletterApprovalFlow::request( $edition, $version, $user, 'Made by the workflow ' . $label . '.' ) )
                    throw new expQueuePermanentException( 'the approval could not be requested', 'newsletter_approval_failed' );
                $note = 'The send waits for the approval of the edition.';
            }
            else
            {
                if ( !CjwNewsletterApprovalFlow::approveByWorkflow( $edition, $version, $user, 'Approved by the workflow ' . $label . '.' ) )
                    throw new expQueuePermanentException( 'the approval could not be recorded', 'newsletter_approval_failed' );
            }
        }

        $send = $this->storeSend( $content, $request, $scheduled, $user );
        CjwNewsletterExtensionPoints::call( 'sendFormStored', array( $send, eZHTTPTool::instance(), $edition->attribute( 'current' ) ) );

        return array( 'send_id' => (int) $send->attribute( 'id' ), 'edition_id' => (int) $edition->attribute( 'id' ), 'note' => $note );
    }

    /** The send and its segment are stored in one transaction: the queue-create cron must not see one without the other. */
    protected function storeSend( $content, array $request, int $scheduled, int $user )
    {
        $db = $this->database();
        $db->begin();
        try
        {
            $send = $content->createNewsletterSendObject( $scheduled > 0 ? $scheduled : null );
            if ( !is_object( $send ) )
                throw new expQueuePermanentException( 'the send could not be made', 'newsletter_send_failed' );
            if ( (int) ( $request['segment'] ?? 0 ) > 0 )
                $send->setAttribute( 'segment_id', (int) $request['segment'] );
            if ( $user > 0 )
                $send->setAttribute( 'creator_id', $user );
            $send->store();
            $db->commit();
        }
        catch ( Throwable $e )
        {
            // Never leave the transaction open: later writes of the job would run inside it.
            $db->rollback();
            throw $e;
        }
        return $send;
    }

    protected function database()
    {
        return eZDB::instance();
    }
}
