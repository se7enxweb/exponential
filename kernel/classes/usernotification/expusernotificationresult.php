<?php
/**
 * File containing the expUserNotificationResult class.
 *
 * What expUserNotificationService::notify() did: the ids of the stored notifications, the number of queued deliveries
 * and the recipients that were skipped, each with a reason.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationResult
{
    /** @var int[] */
    protected $storedIds = array();
    /** @var array user id => id of the notification stored for that user */
    protected $storedByUser = array();
    /** @var int */
    protected $queued = 0;
    /** @var array of array( 'userId' => int|null, 'reason' => string ) */
    protected $skipped = array();

    /** @return int[] ids of the stored notifications */
    public function storedIds()
    {
        return $this->storedIds;
    }

    /** @return int number of deliveries queued for other channels */
    public function queued()
    {
        return $this->queued;
    }

    /** @return array of array( 'userId' => int|null, 'reason' => string ); kept in memory only, never to be logged */
    public function skipped()
    {
        return $this->skipped;
    }

    /** @return bool whether nothing was stored and nothing queued */
    public function isEmpty()
    {
        return $this->storedIds === array() && $this->queued === 0;
    }

    /** @return int the id of the notification stored for the user, 0 when none was stored */
    public function storedIdFor( $userId )
    {
        return isset( $this->storedByUser[(int)$userId] ) ? $this->storedByUser[(int)$userId] : 0;
    }

    public function addStored( $id, $userId = null )
    {
        $this->storedIds[] = (int)$id;
        if ( $userId !== null )
            $this->storedByUser[(int)$userId] = (int)$id;
        return $this;
    }

    public function addQueued( $count = 1 )
    {
        $this->queued += (int)$count;
        return $this;
    }

    public function addSkipped( $userId, $reason )
    {
        $this->skipped[] = array( 'userId' => $userId === null ? null : (int)$userId, 'reason' => (string)$reason );
        return $this;
    }
}
