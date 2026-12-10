<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Notification type workflow.task_waiting. Loaded through the registry only; outward text has the label, counts, ids and a link, no names
 * or titles. D:add-notification-channels/14
 */
class expWorkflowTaskWaitingType extends expUserNotificationBaseType
{
    public function label()
    {
        return ezpI18n::tr( 'extension/expworkflow/notification', 'Task waiting for you' );
    }

    public function title( $notification, expUserNotificationView $view )
    {
        return $this->label();
    }

    public function text( $notification, expUserNotificationView $view )
    {
        $data = is_object( $notification ) && method_exists( $notification, 'dataArray' ) ? (array) $notification->dataArray() : array();
        $object = (int) ( $data['object'] ?? 0 );
        if ( $object > 0 && $view->state( $object ) === 'readable' )
            return ezpI18n::tr( 'extension/expworkflow/notification', 'A workflow task waits for you on "%name".', null, array( '%name' => $view->objectName( $object ) ) );
        return ezpI18n::tr( 'extension/expworkflow/notification', 'A workflow task waits for you.' );
    }

    public function url( $notification, expUserNotificationView $view )
    {
        return '/expworkflow/dashboard';
    }

    /** @param array $event the kernel's outward event: recipientCount, data, adminUrl */
    public function outwardText( array $event )
    {
        $data = (array) ( $event['data'] ?? array() );
        return ezpI18n::tr( 'extension/expworkflow/notification', 'A workflow task waits for %count people (instance %instance): %link', null,
                            array( '%count' => (int) ( $event['recipientCount'] ?? 0 ), '%instance' => (int) ( $data['instance'] ?? 0 ),
                                   '%link' => rtrim( (string) ( $event['adminUrl'] ?? '' ), '/' ) . '/expworkflow/dashboard' ) );
    }
}
