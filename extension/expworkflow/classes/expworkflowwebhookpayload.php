<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The event a webhook reports: a snapshot taken when the delivery is enqueued, its JSON body and the rendering of a
 * `payload_tpl`. Kernel-free. D:add-workflow-webhooks-and-importers/7
 */
class expWorkflowWebhookPayload
{
    const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    /**
     * @return array The snapshot for the job payload; `note` only when the definition shares notes.
     */
    public static function snapshot( expWorkflowInstance $instance, expWorkflowDefinition $definition, $definitionVersion, expWorkflowHistoryEntry $entry )
    {
        $snapshot = array(
            'instance' => (string) $instance->uuid,
            'definition' => $definition->identifier(),
            'definition_version' => (int) $definitionVersion,
            'transition' => $entry->transition,
            'from' => $entry->fromStage,
            'to' => $entry->toStage,
            'fired_by' => $entry->firedBy,
            'user_id' => (int) $entry->userId,
            'object_id' => (int) $instance->objectId,
            'version' => (int) $instance->version,
            'language' => (string) $instance->language,
            'time' => gmdate( 'c', (int) $entry->created ),
        );
        if ( $definition->shareNotes() )
            $snapshot['note'] = $entry->note;
        return $snapshot;
    }

    /** @return string the JSON body: the snapshot (with `callbacks` when offered) plus `delivery` (the job uuid) */
    public static function body( array $snapshot, $deliveryUuid )
    {
        $snapshot['delivery'] = (string) $deliveryUuid;
        return json_encode( $snapshot, self::JSON_FLAGS );
    }

    /** @return string the template with every placeholder replaced by the JSON encoding of its value */
    public static function render( $template, array $snapshot, $deliveryUuid )
    {
        $values = array_merge( array_fill_keys( array_keys( expWorkflowHookRules::SAMPLE_VALUES ), null ), $snapshot );
        $values['delivery'] = (string) $deliveryUuid;
        // `{{callbacks}}` is the offered list or null. D:add-workflow-inbound-callbacks/4
        $replace = array();
        foreach ( $values as $key => $value )
            $replace['{{' . $key . '}}'] = json_encode( $value, self::JSON_FLAGS );
        return strtr( (string) $template, $replace );
    }

    /**
     * The request headers, shared by the queue handler and the test button. The signature is over the body exactly as
     * sent. D:add-workflow-webhooks-and-importers/9, /8
     * @return string[]
     */
    public static function headers( $body, $secret, $deliveryUuid, $event )
    {
        return array(
            'Content-Type: application/json',
            'User-Agent: Exponential-expworkflow',
            'X-Expworkflow-Signature: sha256=' . hash_hmac( 'sha256', $body, $secret ),
            'X-Expworkflow-Delivery: ' . $deliveryUuid,
            'X-Expworkflow-Event: ' . $event,
        );
    }
}
