<?php
/**
 * File containing the expUserNotificationMessage class.
 *
 * The Notifier notification of one event: the type, the recipients that remain after the filters, the event data and
 * the context the channels need (source, reference, event key, the service and the result they report to). It
 * carries ids and numbers, never a rendered text. The chat, SMS and push messages carry the reduced outward text only
 * (context key outwardText, see expUserNotificationOutward), never the text a user sees.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\PushMessage;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Component\Notifier\Notification\ChatNotificationInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Notification\PushNotificationInterface;
use Symfony\Component\Notifier\Notification\SmsNotificationInterface;
use Symfony\Component\Notifier\Recipient\RecipientInterface;

class expUserNotificationMessage extends Notification implements ChatNotificationInterface, SmsNotificationInterface, PushNotificationInterface
{
    /** @var string */
    protected $type;
    /** @var int[] */
    protected $recipients;
    /** @var array */
    protected $data;
    /** @var array */
    protected $context;

    /**
     * @param string $type the notification type identifier
     * @param int[] $recipients user ids
     * @param array $data the event data
     * @param array $context keys source, reference, eventKey, contentObjectId, service, result, json, outward (true
     *                       when the source lets the event leave the site), outwardText (set when an outward row is sent)
     * @param string[] $channels the channel names of the subscription
     */
    public function __construct( $type, array $recipients, array $data, array $context, array $channels )
    {
        parent::__construct( (string)$type, $channels );
        $this->type = (string)$type;
        $this->recipients = array_values( $recipients );
        $this->data = $data;
        $this->context = $context;
    }

    public function type()
    {
        return $this->type;
    }

    /** @return int[] */
    public function recipients()
    {
        return $this->recipients;
    }

    public function data()
    {
        return $this->data;
    }

    /** @return string the event data as stored in the data column */
    public function json()
    {
        return isset( $this->context['json'] ) ? (string)$this->context['json'] : '{}';
    }

    public function source()
    {
        return isset( $this->context['source'] ) ? (string)$this->context['source'] : '';
    }

    public function reference()
    {
        return isset( $this->context['reference'] ) ? (string)$this->context['reference'] : '';
    }

    public function eventKey()
    {
        return isset( $this->context['eventKey'] ) ? (string)$this->context['eventKey'] : '';
    }

    public function contentObjectId()
    {
        return isset( $this->context['contentObjectId'] ) ? (int)$this->context['contentObjectId'] : 0;
    }

    /** @return expUserNotificationService|null */
    public function service()
    {
        return isset( $this->context['service'] ) ? $this->context['service'] : null;
    }

    /** @return expUserNotificationResult|null */
    public function result()
    {
        return isset( $this->context['result'] ) ? $this->context['result'] : null;
    }

    /** @return bool true only when the source passed a true outward option */
    public function outwardAllowed()
    {
        return !empty( $this->context['outward'] );
    }

    /** @return string the reduced outward text, empty unless an outward row is being sent */
    public function outwardText()
    {
        return isset( $this->context['outwardText'] ) ? (string)$this->context['outwardText'] : '';
    }

    public function asChatMessage( RecipientInterface $recipient, ?string $transport = null ): ?ChatMessage
    {
        return new ChatMessage( $this->outwardText() );
    }

    /** Widened to RecipientInterface; Notifier's SmsChannel passes an SMS recipient. */
    public function asSmsMessage( RecipientInterface $recipient, ?string $transport = null ): ?SmsMessage
    {
        return new SmsMessage( method_exists( $recipient, 'getPhone' ) ? (string)$recipient->getPhone() : '', $this->outwardText() );
    }

    public function asPushMessage( RecipientInterface $recipient, ?string $transport = null ): ?PushMessage
    {
        return new PushMessage( (string)expUserNotificationTypeRegistry::call( $this->type, 'label' ), $this->outwardText() );
    }
}
