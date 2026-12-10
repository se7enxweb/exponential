<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowOverview::buildKernel() on plain arrays. D:add-workflow-admin-ui/8
 */
class expWorkflowOverviewKernelTest extends \PHPUnit\Framework\TestCase
{
    private function trigger( array $events ): array
    {
        $rows = array();
        foreach ( $events as $i => $e )
            $rows[] = array( 'id' => 10 + $i, 'type' => $e[0], 'sections' => $e[1] ?? '' );
        return array( array( 'module' => 'content', 'function' => 'publish', 'connect_type' => 'b',
                             'workflow_id' => 1, 'workflow' => 'W', 'events' => $rows ) );
    }

    private function rule( array $v = array() ): expWorkflowBinding
    {
        return new expWorkflowBinding( $v + array( 'id' => 5, 'definition' => 'news', 'class' => 'article' ) );
    }

    public function testDoubleApprovalWithoutSectionFilter(): void
    {
        $r = expWorkflowOverview::buildKernel(
            $this->trigger( array( array( 'event_ezapprove', '-1' ), array( 'event_expworkflowgate' ) ) ), array(), array( $this->rule() ) );

        self::assertSame( array( 'approve', 'gate' ), array_column( $r['triggers'][0]['events'], 'mark' ) );
        self::assertSame( array( array( 'key' => 'double_approval', 'target_type' => 'rule', 'target_id' => '5',
                                        'params' => array( 'class' => 'article', 'event' => 10 ) ) ), $r['warnings'] );
    }

    public function testSectionFilterExcludingTheRuleReportsNothing(): void
    {
        $r = expWorkflowOverview::buildKernel(
            $this->trigger( array( array( 'event_ezapprove', '2,3' ), array( 'event_expworkflowgate' ) ) ), array(),
            array( $this->rule( array( 'section' => 1 ) ) ) );
        self::assertSame( array(), $r['warnings'] );
    }

    public function testRuleWithoutSectionAndDisabledRule(): void
    {
        $r = expWorkflowOverview::buildKernel(
            $this->trigger( array( array( 'event_ezapprove', '2' ), array( 'event_expworkflowgate' ) ) ), array(),
            array( $this->rule(), $this->rule( array( 'id' => 6, 'enabled' => false ) ), $this->rule( array( 'id' => 7, 'section' => 2 ) ) ) );
        self::assertSame( array( '5', '7' ), array_column( $r['warnings'], 'target_id' ) );
    }

    public function testNoApprovalWithoutGate(): void
    {
        $r = expWorkflowOverview::buildKernel( $this->trigger( array( array( 'event_ezapprove', '-1' ) ) ),
            array( 'gate-missing' => 'x' ), array( $this->rule() ) );
        self::assertSame( array( 'gate_missing' ), array_column( $r['warnings'], 'key' ) );
    }

    public function testMissingGateWithoutTrigger(): void
    {
        $r = expWorkflowOverview::buildKernel( array(), array( 'gate-missing' => 'x' ), array() );
        self::assertSame( array(), $r['triggers'] );
        self::assertSame( 'gate_missing', $r['warnings'][0]['key'] );
    }

    public function testDoubledGate(): void
    {
        $r = expWorkflowOverview::buildKernel(
            $this->trigger( array( array( 'event_expworkflowgate' ), array( 'event_ezmultiplexer' ), array( 'event_expworkflowgate' ) ) ),
            array( 'gate-twice' => 'x' ), array() );
        self::assertSame( array( 'gate_twice' ), array_column( $r['warnings'], 'key' ) );
        self::assertSame( array( 'count' => 2 ), $r['warnings'][0]['params'] );
        self::assertSame( 'multiplexer', $r['triggers'][0]['events'][1]['mark'] );
    }
}
