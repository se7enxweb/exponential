<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The `expai.draft` action: queues an expai request built from the prompt attribute; the applier writes the answer
 * into the draft and the watcher follows the expai job. D:add-workflow-integrations/5
 */
class expWorkflowExpAiDraftAction implements expWorkflowAction, expWorkflowActionParameters
{
    protected $port;
    protected $reader;

    public function __construct( ?expWorkflowExpAiRequestPort $port = null, ?expWorkflowDraftReader $reader = null )
    {
        $this->port = $port;
        $this->reader = $reader;
    }

    public function validate( array $params, array $definition )
    {
        if ( !expWorkflowExpAi::available() )
            return 'expai_not_active';
        $has = static function ( $key ) use ( $params ) { return isset( $params[$key] ) && is_string( $params[$key] ) && trim( $params[$key] ) !== ''; };
        return $has( 'prompt_attribute' ) || $has( 'prompt' ) ? null : 'expai_no_prompt';
    }

    /**
     * Params `_job_uuid` and `_user`: the action job's uuid and user (handler), for the idempotency key and the request's user.
     *
     * @return array follow => uuid of the expai job
     * @throws expQueuePermanentException expai_no_prompt, expai_no_target, expai_no_job
     */
    public function run( expWorkflowInstance $instance, array $params )
    {
        $reader = $this->reader ?? new expWorkflowKernelDraftReader();
        $attribute = isset( $params['prompt_attribute'] ) && is_string( $params['prompt_attribute'] ) ? trim( $params['prompt_attribute'] ) : '';
        $text = $attribute !== '' ? trim( (string) $reader->text( $instance, $attribute ) ) : trim( (string) ( $params['prompt'] ?? '' ) );
        if ( $text === '' )
            throw new expQueuePermanentException( 'the prompt is empty', 'expai_no_prompt' );
        $target = isset( $params['target_attribute'] ) && is_string( $params['target_attribute'] ) ? trim( $params['target_attribute'] ) : '';
        if ( $target === '' )
            $target = $reader->firstXmlTextAttribute( $instance, $attribute );
        if ( $target === '' )
            throw new expQueuePermanentException( 'the class has no ezxmltext attribute for the draft', 'expai_no_target' );
        $request = array( 'messages' => array( array( 'role' => 'user', 'content' => $text ) ) );
        if ( (int) ( $params['max_tokens'] ?? 0 ) > 0 )
            $request['max_tokens'] = (int) $params['max_tokens'];
        // Without the job uuid the key would be shared by every job. D:add-workflow-integrations/5
        if ( empty( $params['_job_uuid'] ) )
            throw new expQueuePermanentException( 'the action job has no uuid', 'expai_no_job' );
        $port = $this->port ?? new expWorkflowExpAiQueuePort();
        $uuid = $port->request( (string) ( $params['alias'] ?? 'default' ), $request, array(
            'purpose' => 'workflow.draft', 'apply' => 'expworkflow_draft',
            'apply_params' => array( 'instance' => $instance->uuid, 'object' => (int) $instance->objectId, 'version' => (int) $instance->version,
                                    'language' => $instance->language, 'target_attribute' => $target ),
            'objects' => array( (int) $instance->objectId ),
            'idempotency_key' => 'expwf-draft:' . $params['_job_uuid'],
            'user_id' => (int) ( $params['_user'] ?? 0 ) ?: null ) );
        return array( 'follow' => $uuid );
    }

    public function parameterFields()
    {
        return array(
            array( 'name' => 'prompt_attribute', 'type' => 'radio', 'options' => '@textAttributes' ),
            array( 'name' => 'prompt', 'type' => 'text' ),
            array( 'name' => 'target_attribute', 'type' => 'radio', 'options' => '@xmlAttributes' ),
            array( 'name' => 'alias', 'type' => 'text' ),
        );
    }

    public function isOutward()
    {
        return false;
    }

    public function isJob()
    {
        return true;
    }

    public function label()
    {
        return 'AI draft';
    }
}
