<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Recording port for the newsletter send action: later tests assert "no send" through $calls.
 * D:add-workflow-newsletter-send-action/2
 */
class expWorkflowFakeNewsletterPort implements expWorkflowNewsletterPort
{
    /** @var int[] */
    public $lists = array();
    /** @var array editionId => listId */
    public $editions = array();
    /** @var array segmentId => listId */
    public $segments = array();
    /** @var array list of array( method, args ) */
    public $calls = array();
    /** @var Throwable|null */
    public $throwOnSend = null;
    /** @var array */
    public $sendResult = array( 'send_id' => 11, 'edition_id' => 21, 'note' => '' );
    /** @var bool */
    public $testMailResult = true;
    /** @var array */
    public $describeResult = array();

    public function listExists( int $listId ): bool
    {
        $this->calls[] = array( 'listExists', func_get_args() );
        return in_array( $listId, $this->lists, true );
    }

    public function editionBelongs( int $editionId, int $listId ): bool
    {
        $this->calls[] = array( 'editionBelongs', func_get_args() );
        return isset( $this->editions[$editionId] ) && $this->editions[$editionId] === $listId;
    }

    public function segmentBelongs( int $segmentId, int $listId ): bool
    {
        $this->calls[] = array( 'segmentBelongs', func_get_args() );
        return isset( $this->segments[$segmentId] ) && $this->segments[$segmentId] === $listId;
    }

    public function send( array $request ): array
    {
        $this->calls[] = array( 'send', func_get_args() );
        if ( $this->throwOnSend !== null )
        {
            throw $this->throwOnSend;
        }
        return $this->sendResult;
    }

    public function testMail( int $editionId, int $userId ): bool
    {
        $this->calls[] = array( 'testMail', func_get_args() );
        return $this->testMailResult;
    }

    public function describe( array $request ): array
    {
        $this->calls[] = array( 'describe', func_get_args() );
        return $this->describeResult;
    }
}
