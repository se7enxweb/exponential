<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The only way expWorkflowNewsletterSendAction talks to the newsletter. D:add-workflow-newsletter-send-action/2
 *
 * send() throws expQueueRetryableException ('newsletter_version_unpublished', retry after 60 s) while the content
 * version is not published yet, and expQueuePermanentException ('newsletter_*' error classes) otherwise.
 */
interface expWorkflowNewsletterPort
{
    public function listExists( int $listId ): bool;

    public function editionBelongs( int $editionId, int $listId ): bool;

    public function segmentBelongs( int $segmentId, int $listId ): bool;

    /**
     * @param array $request keys list, source (template|content), template, content_object, content_version,
     *                        add_content (bool), segment, scheduled (timestamp, 0 = now), user, approval_label
     * @return array keys send_id, edition_id, note
     */
    public function send( array $request ): array;

    public function testMail( int $editionId, int $userId ): bool;

    /** @return array names for preview() */
    public function describe( array $request ): array;
}
