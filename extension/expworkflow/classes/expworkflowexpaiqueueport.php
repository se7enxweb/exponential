<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The real request port: expAiQueue::request(). D:add-workflow-integrations/5
 */
class expWorkflowExpAiQueuePort implements expWorkflowExpAiRequestPort
{
    public function request( $alias, array $request, array $options )
    {
        // expAiQueue::request() refuses an unknown applier with the generic "not configured" message; a retry does not
        // help, the INI must change.
        $apply = (string) ( $options['apply'] ?? '' );
        if ( $apply !== '' && !expAiQueue::applier( $apply ) )
            throw new expQueuePermanentException( "the expai applier '$apply' is not registered: expai.ini [QueueSettings] Appliers[$apply] is missing"
                . ' (an "Appliers[]" line in an expai.ini loaded after expworkflow\'s settings removes it)', 'expai_no_applier' );
        $result = expAiQueue::request( $alias, $request, $options );
        return (string) $result['job']->attribute( 'uuid' );
    }
}
