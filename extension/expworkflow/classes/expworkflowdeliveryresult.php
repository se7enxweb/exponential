<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/** Outcome of one expWorkflowOutwardAction::deliver(). Immutable. */
class expWorkflowDeliveryResult
{
    /** @var bool */
    private $delivered;

    /** @var string */
    private $message;

    /** @var bool */
    private $retryable;

    private function __construct( $delivered, $message, $retryable = false )
    {
        $this->delivered = $delivered;
        $this->message = $message;
        $this->retryable = $retryable;
    }

    /** @param string $message optional note for the ledger (e.g. why nothing was sent) */
    public static function delivered( $message = '' )
    {
        return new self( true, (string) $message );
    }

    /**
     * @param bool $retryable True when nothing was sent and a later try may succeed (a mail transport that is down).
     *                        A non-repeat-safe action's other failure ends the job; a retryable one retries it. D:add-workflow-newsletter-send-action/7
     */
    public static function failed( $message, $retryable = false )
    {
        return new self( false, (string) $message, (bool) $retryable );
    }

    public function isRetryable()
    {
        return $this->retryable;
    }

    public function isDelivered()
    {
        return $this->delivered;
    }

    public function message()
    {
        return $this->message;
    }
}
