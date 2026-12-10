<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The one gate every outward delivery passes (D:add-workflow-outward-action-safeguards/2).
 * Order: test run, suppression captured at enqueue, site switch, ledger. The answer is recorded by the caller.
 */
class expWorkflowOutwardGate
{
    const DELIVER = 'deliver';
    const OFF = 'off';
    const TEST = 'test';
    const SKIP = 'skip';
    const SUPPRESSED = 'suppressed:';

    /** @var expWorkflowOutwardLedger */
    private $ledger;
    /** @var callable returns true when `[Outward] Delivery` is enabled; read per call, in the worker (D3) */
    private $switch;

    public function __construct( expWorkflowOutwardLedger $ledger, ?callable $switch = null )
    {
        $this->ledger = $ledger;
        $this->switch = $switch ?: array( __CLASS__, 'switchFromIni' );
    }

    /** @return bool `[Outward] Delivery=enabled`; anything else, or no kernel, is off */
    public static function switchFromIni()
    {
        if ( !class_exists( 'eZINI' ) )
            return false;
        $ini = eZINI::instance( 'expworkflow.ini' );
        return $ini->hasVariable( 'Outward', 'Delivery' ) && $ini->variable( 'Outward', 'Delivery' ) === 'enabled';
    }

    /**
     * @param int    $instanceId
     * @param string $actionRef
     * @param string $recipient
     * @param array  $context mode (expWorkflowDeliveryMode, default live), suppressed (reason captured at enqueue,
     *                        '' or absent for none), jobUuid (the delivering job; needed to tell a retry of the same
     *                        job from another job's row)
     * @return string deliver, off, suppressed:<reason>, test or skip
     */
    public function decide( $instanceId, $actionRef, $recipient, array $context = array() )
    {
        $mode = $context['mode'] ?? null;
        // A wrong type must not fall through to live delivery.
        if ( $mode !== null && !( $mode instanceof expWorkflowDeliveryMode ) )
            throw new InvalidArgumentException( 'context mode must be an expWorkflowDeliveryMode' );
        if ( $mode !== null && $mode->isTest() )
            return self::TEST;

        $reason = (string) ( $context['suppressed'] ?? '' );
        if ( $reason !== '' )
            return self::SUPPRESSED . $reason;

        if ( !call_user_func( $this->switch ) )
            return self::OFF;

        $row = $this->ledger->row( $instanceId, $actionRef, $recipient );
        // A delivered row, or a row of another job, is final. The same job's claimed or failed row is left to
        // claim(), which applies the repeat-safe rule. D:add-workflow-outward-action-safeguards/4
        if ( $row !== null && ( $row['state'] === expWorkflowOutwardLedger::STATE_DELIVERED
            || ( $row['job_uuid'] ?? '' ) !== (string) ( $context['jobUuid'] ?? '' ) ) )
            return self::SKIP;

        return self::DELIVER;
    }
}
