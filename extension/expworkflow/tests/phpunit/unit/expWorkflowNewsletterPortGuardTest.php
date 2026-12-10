<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/**
 * The real port without a newsletter installation: unavailable throws, and a request is validated before any write.
 * D:add-workflow-newsletter-send-action/2
 */
class expWorkflowNewsletterPortGuardTest extends TestCase
{
    protected function tearDown(): void
    {
        expWorkflowNewsletter::$active = null;
    }

    protected function request( array $over = array() ): array
    {
        return $over + array( 'list' => 5, 'source' => 'template', 'template' => 6, 'content_object' => 7,
            'content_version' => 1, 'add_content' => false, 'segment' => 0, 'scheduled' => 0, 'user' => 14,
            'approval_label' => 'wf, stage Live' );
    }

    protected function assertUnavailable( callable $call ): void
    {
        try
        {
            $call();
            $this->fail( 'expected newsletter_unavailable' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'newsletter_unavailable', $e->errorClass );
        }
    }

    public function testEveryPublicMethodThrowsWithoutTheNewsletter(): void
    {
        expWorkflowNewsletter::$active = false;
        $port = new expWorkflowCjwNewsletterPort();
        $this->assertInstanceOf( 'expWorkflowNewsletterPort', $port );
        $this->assertUnavailable( function () use ( $port ) { $port->listExists( 5 ); } );
        $this->assertUnavailable( function () use ( $port ) { $port->editionBelongs( 6, 5 ); } );
        $this->assertUnavailable( function () use ( $port ) { $port->segmentBelongs( 1, 5 ); } );
        $this->assertUnavailable( function () use ( $port ) { $port->send( $this->request() ); } );
        $this->assertUnavailable( function () use ( $port ) { $port->testMail( 6, 14 ); } );
        $this->assertUnavailable( function () use ( $port ) { $port->describe( $this->request() ); } );
    }

    public function testMissingListIsRefusedBeforeAnyWrite(): void
    {
        expWorkflowNewsletter::$active = true;
        $port = new expWorkflowSeamNewsletterPort();
        $port->lists = array();
        try
        {
            $port->send( $this->request() );
            $this->fail( 'expected newsletter_list_missing' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'newsletter_list_missing', $e->errorClass );
        }
        $this->assertSame( array(), $port->writes );
    }

    public function testMissingTemplateIsRefusedBeforeAnyWrite(): void
    {
        expWorkflowNewsletter::$active = true;
        $port = new expWorkflowSeamNewsletterPort();
        $port->lists = array( 5 );
        $port->editions = array();
        try
        {
            $port->send( $this->request() );
            $this->fail( 'expected newsletter_template_missing' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'newsletter_template_missing', $e->errorClass );
        }
        $this->assertSame( array(), $port->writes );
    }

    public function testSegmentOfAnotherListIsRefusedBeforeAnyWrite(): void
    {
        expWorkflowNewsletter::$active = true;
        $port = new expWorkflowSeamNewsletterPort();
        $port->lists = array( 5 );
        $port->editions = array( 6 => 5 );
        $port->segments = array( 9 => 8 );
        try
        {
            $port->send( $this->request( array( 'segment' => 9 ) ) );
            $this->fail( 'expected newsletter_segment_missing' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'newsletter_segment_missing', $e->errorClass );
        }
        $this->assertSame( array(), $port->writes );
    }

    public function testUnpublishedVersionIsRetryableBeforeAnyWrite(): void
    {
        expWorkflowNewsletter::$active = true;
        $port = new expWorkflowSeamNewsletterPort();
        $port->lists = array( 5 );
        $port->editions = array( 7 => 5 );
        $port->versionState = 'draft';
        try
        {
            $port->send( $this->request( array( 'source' => 'content', 'template' => 0 ) ) );
            $this->fail( 'expected a retryable error' );
        }
        catch ( expQueueRetryableException $e )
        {
            $this->assertSame( 'newsletter_version_unpublished', $e->errorClass );
            $this->assertSame( 60, $e->retryAfter );
        }
        $this->assertSame( array(), $port->writes );
    }

    public function testAddedContentMustBePublishedBeforeAnyWrite(): void
    {
        expWorkflowNewsletter::$active = true;
        $port = new expWorkflowSeamNewsletterPort();
        $port->lists = array( 5 );
        $port->editions = array( 6 => 5 );
        $port->versionState = 'draft';
        try
        {
            $port->send( $this->request( array( 'add_content' => true ) ) );
            $this->fail( 'expected a retryable error' );
        }
        catch ( expQueueRetryableException $e )
        {
            $this->assertSame( 'newsletter_version_unpublished', $e->errorClass );
        }
        $this->assertSame( array(), $port->writes );
    }

    public function testAddedContentWithoutLocationIsRefusedBeforeAnyWrite(): void
    {
        expWorkflowNewsletter::$active = true;
        $port = new expWorkflowSeamNewsletterPort();
        $port->lists = array( 5 );
        $port->editions = array( 6 => 5 );
        $port->hasMainNode = false;
        try
        {
            $port->send( $this->request( array( 'add_content' => true ) ) );
            $this->fail( 'expected newsletter_add_failed' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'newsletter_add_failed', $e->errorClass );
        }
        $this->assertSame( array(), $port->writes );
    }

    public function testContentThatIsNotAnEditionOfTheListIsRefused(): void
    {
        expWorkflowNewsletter::$active = true;
        $port = new expWorkflowSeamNewsletterPort();
        $port->lists = array( 5 );
        try
        {
            $port->send( $this->request( array( 'source' => 'content' ) ) );
            $this->fail( 'expected newsletter_source_invalid' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'newsletter_source_invalid', $e->errorClass );
        }
        $this->assertSame( array(), $port->writes );
    }

    public function testSupersededVersionIsPermanent(): void
    {
        expWorkflowNewsletter::$active = true;
        $port = new expWorkflowSeamNewsletterPort();
        $port->lists = array( 5 );
        $port->editions = array( 7 => 5 );
        $port->versionState = 'superseded';
        try
        {
            $port->send( $this->request( array( 'source' => 'content', 'template' => 0 ) ) );
            $this->fail( 'expected newsletter_version_superseded' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'newsletter_version_superseded', $e->errorClass );
        }
        $this->assertSame( array(), $port->writes );
    }

    public function testThrowingSendObjectRollsTheTransactionBack(): void
    {
        $port = new expWorkflowTransactionPort();
        $port->db = new expWorkflowFakeTransaction();
        $content = new class {
            public function createNewsletterSendObject( $scheduled ) { throw new RuntimeException( 'boom' ); }
        };
        try
        {
            $port->store( $content, $this->request() );
            $this->fail( 'expected the exception to pass on' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertSame( 'boom', $e->getMessage() );
        }
        $this->assertSame( array( 'begin', 'rollback' ), $port->db->calls );
    }

    public function testMissingSendObjectIsPermanentAndRolledBack(): void
    {
        $port = new expWorkflowTransactionPort();
        $port->db = new expWorkflowFakeTransaction();
        $content = new class {
            public function createNewsletterSendObject( $scheduled ) { return false; }
        };
        try
        {
            $port->store( $content, $this->request() );
            $this->fail( 'expected newsletter_send_failed' );
        }
        catch ( expQueuePermanentException $e )
        {
            $this->assertSame( 'newsletter_send_failed', $e->errorClass );
        }
        $this->assertSame( array( 'begin', 'rollback' ), $port->db->calls );
    }

    public function testApprovalModeNormalisation(): void
    {
        $this->assertSame( 0, expWorkflowCjwNewsletterPort::approvalKind( 0 ) );
        $this->assertSame( 1, expWorkflowCjwNewsletterPort::approvalKind( 1 ) );
        $this->assertSame( 2, expWorkflowCjwNewsletterPort::approvalKind( 2 ) );
        $this->assertSame( 1, expWorkflowCjwNewsletterPort::approvalKind( 7 ) );
        $this->assertSame( 1, expWorkflowCjwNewsletterPort::approvalKind( '3' ) );
    }
}

/** Seam subclass: answers the lookups from arrays and records every write instead of making one. */
class expWorkflowSeamNewsletterPort extends expWorkflowCjwNewsletterPort
{
    public $lists = array();
    public $editions = array();
    public $segments = array();
    public $versionState = 'published';
    public $writes = array();
    public $hasMainNode = true;

    protected function lookupHasMainNode( $objectId )
    {
        return $this->hasMainNode;
    }

    protected function lookupList( $listId )
    {
        return in_array( $listId, $this->lists, true );
    }

    protected function lookupEditionList( $editionId )
    {
        return $this->editions[$editionId] ?? 0;
    }

    protected function lookupSegmentList( $segmentId )
    {
        return $this->segments[$segmentId] ?? 0;
    }

    protected function lookupVersionState( $objectId, $version )
    {
        return $this->versionState;
    }

    protected function makeSend( array $request )
    {
        $this->writes[] = 'makeSend';
        return array( 'send_id' => 1, 'edition_id' => 1, 'note' => '' );
    }
}

class expWorkflowFakeTransaction
{
    public $calls = array();
    public function begin() { $this->calls[] = 'begin'; }
    public function commit() { $this->calls[] = 'commit'; }
    public function rollback() { $this->calls[] = 'rollback'; }
}

class expWorkflowTransactionPort extends expWorkflowCjwNewsletterPort
{
    public $db;
    protected function database() { return $this->db; }
    public function store( $content, array $request ) { return $this->storeSend( $content, $request, 0, 14 ); }
}
