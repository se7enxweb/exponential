<?php
/**
 * File containing the expSearchAlertNotificationType class.
 *
 * The notification type search.saved_matched: a saved search with an alert found new hits (expSearchAlert, the cronjob
 * searchalerts.php). The stored data are ids and a number only (savedId, count, nodeIds); the name of the saved search
 * is read when the notification is shown, from the viewer's own bookmark, and is never sent outward.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expSearchAlertNotificationType extends expUserNotificationBaseType
{
    public function label()
    {
        return ezpI18n::tr( 'kernel/usernotification', 'New hits for a saved search' );
    }

    public function title( $notification, expUserNotificationView $view )
    {
        $bookmark = $this->bookmark( $notification, $view );
        if ( $bookmark === null )
            return $this->label();
        return ezpI18n::tr( 'kernel/usernotification', 'New hits for "%name"', null, array( '%name' => (string)$bookmark->attribute( 'name' ) ) );
    }

    public function text( $notification, expUserNotificationView $view )
    {
        $data = $this->data( $notification );
        $count = isset( $data['count'] ) ? (int)$data['count'] : 0;
        if ( $count === 1 )
            return ezpI18n::tr( 'kernel/usernotification', 'One new hit was published since the last look.' );
        return ezpI18n::tr( 'kernel/usernotification', '%count new hits were published since the last look.', null,
                            array( '%count' => $count ) );
    }

    public function url( $notification, expUserNotificationView $view )
    {
        $bookmark = $this->bookmark( $notification, $view );
        if ( $bookmark === null )
            return null;
        $uris = expBookmarkView::urisForUser( $view->viewerId() );
        $id = (int)$bookmark->attribute( 'id' );
        // a saved search kept in the form before 6.0.15 (?SearchText=) is linked as view parameters, the form the
        // search page takes
        return isset( $uris[$id] ) ? '/' . ltrim( expContentSearchFilters::viewAddress( $uris[$id] ), '/' ) : null;
    }

    public function outwardText( array $event )
    {
        return ezpI18n::tr( 'kernel/usernotification', 'New hits for a saved search: %count', null,
                            array( '%count' => isset( $event['count'] ) ? (int)$event['count'] : 0 ) );
    }

    /**
     * @return array the stored data of the notification
     */
    protected function data( $notification )
    {
        return is_object( $notification ) && method_exists( $notification, 'dataArray' ) ? (array)$notification->dataArray() : array();
    }

    /**
     * @return eZContentBrowseBookmark|null the saved search, when it still is one of the viewer
     */
    protected function bookmark( $notification, expUserNotificationView $view )
    {
        $data = $this->data( $notification );
        if ( empty( $data['savedId'] ) || !class_exists( 'eZContentBrowseBookmark' ) )
            return null;
        $bookmark = eZContentBrowseBookmark::fetch( (int)$data['savedId'] );
        return $bookmark && (int)$bookmark->attribute( 'user_id' ) === (int)$view->viewerId() ? $bookmark : null;
    }
}

?>
