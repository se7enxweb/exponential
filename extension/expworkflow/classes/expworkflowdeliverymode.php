<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/** Whether an outward action really sends (live) or only goes to test targets (test). Immutable. */
class expWorkflowDeliveryMode
{
    const LIVE = 'live';
    const TEST = 'test';

    /** @var string */
    private $value;

    private function __construct( $value )
    {
        $this->value = $value;
    }

    public static function live()
    {
        return new self( self::LIVE );
    }

    public static function test()
    {
        return new self( self::TEST );
    }

    public function value()
    {
        return $this->value;
    }

    public function isLive()
    {
        return $this->value === self::LIVE;
    }

    public function isTest()
    {
        return $this->value === self::TEST;
    }
}
