<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Notification type workflow.request_refused. Loaded through the registry only; outward text has the label, counts, ids and a link, no names
 * or titles. D:add-notification-channels/14
 */
class expWorkflowRequestRefusedType extends expUserNotificationBaseType
{
    public function label()
    {
        return ezpI18n::tr( 'extension/expworkflow/notification', 'Request refused' );
    }

    public function title( $notification, expUserNotificationView $view )
    {
        return $this->label();
    }

    public function text( $notification, expUserNotificationView $view )
    {
        $data = is_object( $notification ) && method_exists( $notification, 'dataArray' ) ? (array) $notification->dataArray() : array();
        $object = (int) ( $data['objects'][0] ?? 0 );
        $operation = (string) ( $data['operation'] ?? '' );
        if ( $object > 0 && $view->state( $object ) === 'readable' )
            return ezpI18n::tr( 'extension/expworkflow/notification', 'Your request "%operation" for "%name" was refused.', null,
                                array( '%operation' => $operation, '%name' => $view->objectName( $object ) ) );
        return ezpI18n::tr( 'extension/expworkflow/notification', 'Your request "%operation" was refused.', null, array( '%operation' => $operation ) );
    }

    public function url( $notification, expUserNotificationView $view )
    {
        return '/expworkflow/dashboard';
    }

    /** @param array $event the kernel's outward event: recipientCount, data, adminUrl */
    public function outwardText( array $event )
    {
        $data = (array) ( $event['data'] ?? array() );
        return ezpI18n::tr( 'extension/expworkflow/notification', 'A request was refused (process %process, %count objects): %link', null,
                            array( '%process' => (int) ( $data['process'] ?? 0 ), '%count' => (int) ( $data['count'] ?? 0 ),
                                   '%link' => rtrim( (string) ( $event['adminUrl'] ?? '' ), '/' ) . '/expworkflow/dashboard' ) );
    }
}
