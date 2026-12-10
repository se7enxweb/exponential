<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * One validation finding: where (target type and id), what (message key) and the parameters of the text.
 * The text comes from the translation context extension/expworkflow, not from here. D:add-workflow-definitions/2
 */
class expWorkflowFinding
{
    const TARGET_DEFINITION = 'definition';
    const TARGET_STAGE = 'stage';
    const TARGET_TRANSITION = 'transition';
    const TARGET_BINDING = 'binding';

    /** @var string */
    public $targetType;

    /** @var string */
    public $targetId;

    /** @var string */
    public $key;

    /** @var array */
    public $params;

    /**
     * @param string $targetType One of the TARGET_* constants.
     * @param string $targetId   Stage or transition id; empty for the definition itself.
     * @param string $key        Message key, e.g. 'unknown_role'.
     * @param array  $params     Values for the placeholders of the message.
     */
    public function __construct( $targetType, $targetId, $key, array $params = array() )
    {
        $this->targetType = $targetType;
        $this->targetId = (string) $targetId;
        $this->key = $key;
        $this->params = $params;
    }

    /** @return array */
    public function toArray()
    {
        return array(
            'target_type' => $this->targetType,
            'target_id' => $this->targetId,
            'key' => $this->key,
            'params' => $this->params,
        );
    }
}
