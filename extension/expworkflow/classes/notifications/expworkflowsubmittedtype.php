<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Notification type workflow.submitted: the one-time notice an author gets after sending content into review. Browser
 * channel only, so it is stored unlisted and never reaches the bell, the list or a mail. D:fix-workflow-browser-findings/5
 */
class expWorkflowSubmittedType extends expUserNotificationBaseType
{
    public function label()
    {
        return ezpI18n::tr( 'extension/expworkflow/notification', 'Sent into review' );
    }

    public function title( $notification, expUserNotificationView $view )
    {
        return $this->label();
    }

    public function text( $notification, expUserNotificationView $view )
    {
        $data = $this->data( $notification );
        $object = (int) ( $data['object'] ?? 0 );
        $name = $object > 0 ? (string) $view->objectName( $object ) : '';
        return ezpI18n::tr( 'extension/expworkflow/notification', 'In review: %title', null,
                            array( '%title' => expWorkflowTaskLogic::title( $name, (string) ( $data['stage'] ?? '' ) ) ) );
    }

    /** @return string the content's Workflow tab, or '' where the object has no node yet */
    public function url( $notification, expUserNotificationView $view )
    {
        $node = (int) ( $this->data( $notification )['node'] ?? 0 );
        return $node > 0 ? '/content/view/full/' . $node . '#workflow' : '';
    }

    /** Never sent outward (browser channel only); the text names nobody in case a site adds a channel. */
    public function outwardText( array $event )
    {
        return $this->label();
    }

    private function data( $notification )
    {
        return is_object( $notification ) && method_exists( $notification, 'dataArray' ) ? (array) $notification->dataArray() : array();
    }
}
