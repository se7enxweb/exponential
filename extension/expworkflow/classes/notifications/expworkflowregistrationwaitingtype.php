<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Notification type workflow.registration_waiting. Loaded through the registry only; outward text has the label, counts, ids and a link, no names
 * or titles. D:add-notification-channels/14
 */
class expWorkflowRegistrationWaitingType extends expUserNotificationBaseType
{
    public function label()
    {
        return ezpI18n::tr( 'extension/expworkflow/notification', 'Registration waiting for approval' );
    }

    public function title( $notification, expUserNotificationView $view )
    {
        return $this->label();
    }

    public function text( $notification, expUserNotificationView $view )
    {
        return ezpI18n::tr( 'extension/expworkflow/notification', 'A registration waits for your approval.' );
    }

    public function url( $notification, expUserNotificationView $view )
    {
        return '/expworkflow/dashboard';
    }

    /** @param array $event the kernel's outward event: recipientCount, data, adminUrl */
    public function outwardText( array $event )
    {
        $data = (array) ( $event['data'] ?? array() );
        return ezpI18n::tr( 'extension/expworkflow/notification', 'A registration waits for approval by %count people (instance %instance): %link', null,
                            array( '%count' => (int) ( $event['recipientCount'] ?? 0 ), '%instance' => (int) ( $data['instance'] ?? 0 ),
                                   '%link' => rtrim( (string) ( $event['adminUrl'] ?? '' ), '/' ) . '/expworkflow/dashboard' ) );
    }
}
