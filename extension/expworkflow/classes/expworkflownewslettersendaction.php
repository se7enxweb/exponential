<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The `newsletter.send` action: sends an edition of a newsletter list. Parameters and validation D:add-workflow-newsletter-send-action/3,
 * outward contract D:add-workflow-newsletter-send-action/4.
 */
class expWorkflowNewsletterSendAction implements expWorkflowAction, expWorkflowActionParameters, expWorkflowOutwardAction
{
    const MAX_DELAY_MINUTES = 10080;

    /** @var expWorkflowNewsletterPort|null */
    protected $port;

    /** @var callable|null fn(): bool, test seam for expWorkflowNewsletter::available() */
    protected $available;

    /** @var callable|null fn(): int, test seam for the current time */
    protected $clock;

    /** @var callable|null fn( expWorkflowInstance, array ): string, test seam for the approval label */
    protected $labelOf;

    /** @var callable|null fn(): int, test seam for `[Runtime] SystemUserID` */
    protected $systemUserId;

    public function __construct( ?expWorkflowNewsletterPort $port = null, ?callable $available = null, ?callable $clock = null,
                                 ?callable $labelOf = null, ?callable $systemUserId = null )
    {
        $this->port = $port;
        $this->available = $available;
        $this->clock = $clock;
        $this->labelOf = $labelOf;
        $this->systemUserId = $systemUserId;
    }

    public function validate( array $params, array $definition )
    {
        $available = $this->available !== null ? (bool) call_user_func( $this->available ) : expWorkflowNewsletter::available();
        $port = $available ? $this->port() : null;
        if ( $port === null )
            return 'newsletter_unavailable';

        $list = self::positiveInt( $params['list'] ?? null );
        if ( $list === null || !$port->listExists( $list ) )
            return 'newsletter_list_missing';

        $source = (string) ( $params['source'] ?? '' );
        if ( $source === '' )
            $source = 'template'; // empty means template. D:add-workflow-newsletter-send-action/3
        if ( !in_array( $source, array( 'template', 'content' ), true ) )
            return 'newsletter_source_invalid';
        if ( $source === 'template' )
        {
            $template = self::positiveInt( $params['template'] ?? null );
            if ( $template === null || !$port->editionBelongs( $template, $list ) )
                return 'newsletter_template_missing';
        }

        $segment = $params['segment'] ?? '';
        if ( $segment !== '' && $segment !== null )
        {
            $segmentId = self::positiveInt( $segment );
            if ( $segmentId === null || !$port->segmentBelongs( $segmentId, $list ) )
                return 'newsletter_segment_missing';
        }

        $delay = $params['delay_minutes'] ?? '';
        if ( $delay !== '' && $delay !== null )
        {
            $minutes = self::wholeNumber( $delay );
            if ( $minutes === null || $minutes < 0 || $minutes > self::MAX_DELAY_MINUTES )
                return 'newsletter_delay_invalid';
        }
        return null;
    }

    public function parameterFields()
    {
        return array(
            array( 'name' => 'list', 'type' => 'text' ),
            array( 'name' => 'source', 'type' => 'radio', 'options' => array( 'template', 'content' ) ),
            array( 'name' => 'template', 'type' => 'text' ),
            array( 'name' => 'add_content', 'type' => 'checkbox', 'options' => array( 'yes' ) ),
            array( 'name' => 'segment', 'type' => 'text' ),
            array( 'name' => 'delay_minutes', 'type' => 'text' ),
        );
    }

    public function isOutward()
    {
        return true;
    }

    public function isJob()
    {
        return false;
    }

    public function sendsMail()
    {
        return true;
    }

    public function repeatSafe()
    {
        return false;
    }

    public function recipients( expWorkflowInstance $instance, array $params )
    {
        return array( 'list:' . (int) ( $params['list'] ?? 0 ) );
    }

    /**
     * Live: one send to the list. Test: one test mail to the tester. A permanent port error is a failed delivery, a
     * retryable one (version not published yet) is rethrown; the handler turns it into a retry of the job. D:add-workflow-newsletter-send-action/4
     */
    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        $port = $this->port();
        if ( $port === null )
            return expWorkflowDeliveryResult::failed( 'the newsletter extension is not active' );
        $recipient = (string) $recipient;
        try
        {
            if ( $mode->isTest() )
            {
                if ( strpos( $recipient, 'user:' ) !== 0 )
                    return expWorkflowDeliveryResult::delivered( 'test: nothing sent' );
                $request = $this->request( $instance, $params, false );
                $edition = $request['source'] === 'template' ? $request['template'] : $request['content_object'];
                if ( !$port->testMail( (int) $edition, (int) substr( $recipient, 5 ) ) )
                    return expWorkflowDeliveryResult::failed( 'the test mail was not sent' );
                return expWorkflowDeliveryResult::delivered( 'test mail of edition ' . $edition );
            }
            if ( strpos( $recipient, 'list:' ) !== 0 || (int) substr( $recipient, 5 ) !== (int) ( $params['list'] ?? 0 ) )
                return expWorkflowDeliveryResult::failed( 'the recipient is not the list of the action' );
            // Validation ran at publishing; a changed or hand-edited definition must still not send blindly.
            $delay = $params['delay_minutes'] ?? '';
            $minutes = $delay === '' || $delay === null ? 0 : self::wholeNumber( $delay );
            if ( self::positiveInt( $params['list'] ?? null ) === null || $minutes === null || $minutes < 0 || $minutes > self::MAX_DELAY_MINUTES
                || ( ( $params['segment'] ?? '' ) !== '' && ( $params['segment'] ?? null ) !== null && self::positiveInt( $params['segment'] ) === null ) )
                return expWorkflowDeliveryResult::failed( 'the parameters of the action are invalid' );
            $result = $port->send( $this->request( $instance, $params ) );
        }
        catch ( expQueuePermanentException $e )
        {
            return expWorkflowDeliveryResult::failed( $e->getMessage() );
        }
        return expWorkflowDeliveryResult::delivered( 'send ' . (int) ( $result['send_id'] ?? 0 ) . ' of edition ' . (int) ( $result['edition_id'] ?? 0 ) );
    }

    /** @return array the port's description of the send (names), with the computed `scheduled` */
    public function preview( expWorkflowInstance $instance, array $params, $recipient )
    {
        $port = $this->port();
        if ( $port === null )
            return array();
        $request = $this->request( $instance, $params );
        return array( 'scheduled' => $request['scheduled'] ) + $port->describe( $request );
    }

    public function run( expWorkflowInstance $instance, array $params )
    {
        throw new expQueuePermanentException( 'newsletter.send is outward', 'not_outward_path' );
    }

    public function label()
    {
        return 'Send a newsletter';
    }

    /** @return array the port request for this instance and these params (design D2) */
    protected function request( expWorkflowInstance $instance, array $params, $withLabel = true )
    {
        $source = (string) ( $params['source'] ?? '' );
        $minutes = (int) ( $params['delay_minutes'] ?? 0 );
        $scheduled = $minutes > 0 ? $this->now() + $minutes * 60 : 0;
        $user = self::positiveInt( $params['_user'] ?? null );
        return array(
            'list' => (int) ( $params['list'] ?? 0 ),
            'source' => $source === 'content' ? 'content' : 'template',
            'template' => (int) ( $params['template'] ?? 0 ),
            'content_object' => (int) $instance->objectId,
            'content_version' => (int) $instance->version,
            'add_content' => self::checked( $params['add_content'] ?? null ),
            'segment' => (int) ( $params['segment'] ?? 0 ),
            'scheduled' => $scheduled,
            'user' => $user ?? $this->systemUser(),
            'approval_label' => $withLabel ? $this->approvalLabel( $instance, $params ) : '',
        );
    }

    /** The editor stores a checkbox as a list of the checked options. */
    protected static function checked( $value )
    {
        if ( is_array( $value ) )
            return in_array( 'yes', $value, true );
        return in_array( $value, array( 'yes', true, '1', 1 ), true );
    }

    protected function now()
    {
        return $this->clock !== null ? (int) call_user_func( $this->clock ) : time();
    }

    protected function systemUser()
    {
        if ( $this->systemUserId !== null )
            return (int) call_user_func( $this->systemUserId );
        return (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );
    }

    /** "<workflow name>, stage <stage name>" for the approval history. */
    protected function approvalLabel( expWorkflowInstance $instance, array $params )
    {
        if ( $this->labelOf !== null )
            return (string) call_user_func( $this->labelOf, $instance, $params );
        $definition = $params['_preview']['definition'] ?? null;
        if ( !$definition instanceof expWorkflowDefinition )
        {
            $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
            $definition = $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        }
        if ( !$definition instanceof expWorkflowDefinition )
            return 'workflow, stage ' . $instance->stage;
        $stage = $definition->stage( (string) $instance->stage );
        return $definition->name() . ', stage ' . ( is_array( $stage ) && ( $stage['name'] ?? '' ) !== '' ? $stage['name'] : $instance->stage );
    }

    protected function port()
    {
        if ( $this->port !== null )
            return $this->port;
        return class_exists( 'expWorkflowCjwNewsletterPort' ) ? new expWorkflowCjwNewsletterPort() : null;
    }

    protected static function wholeNumber( $value )
    {
        if ( is_int( $value ) )
            return $value;
        if ( is_string( $value ) && preg_match( '/^-?\d+$/', trim( $value ) ) )
            return (int) trim( $value );
        return null;
    }

    protected static function positiveInt( $value )
    {
        $n = self::wholeNumber( $value );
        return $n !== null && $n > 0 ? $n : null;
    }
}
