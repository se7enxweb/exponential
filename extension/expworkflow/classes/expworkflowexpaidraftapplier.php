<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The expai applier `expworkflow_draft`: writes the answer into the draft the workflow instance runs for.
 * Registered in settings/expai.ini.append.php. D:add-workflow-integrations/5
 *
 * Idempotent: a rerun writes the same text into the same draft again.
 */
class expWorkflowExpAiDraftApplier implements expAiRequestApplier
{
    public function apply( expQueueJob $job, array $answer, array $params, expQueueContext $context )
    {
        $objectId = (int) ( $params['object'] ?? 0 );
        $version = (int) ( $params['version'] ?? 0 );
        $target = isset( $params['target_attribute'] ) ? trim( (string) $params['target_attribute'] ) : '';
        if ( $objectId < 1 || $version < 1 || $target === '' )
            throw new expQueuePermanentException( 'object, version and target_attribute are required', 'params' );
        $text = isset( $answer['text'] ) ? trim( (string) $answer['text'] ) : '';
        if ( $text === '' )
            throw new expQueuePermanentException( 'the answer is empty', 'answer' );
        // Published or discarded: writeDraft() would silently open a new version instead. D:add-workflow-integrations/5
        if ( !$this->isDraft( $objectId, $version ) )
            throw new expQueuePermanentException( 'version ' . $version . ' of object ' . $objectId . ' is no longer a draft of the job user', 'draft_gone' );
        $context->heartbeat();
        $language = (string) ( $params['language'] ?? '' );
        $options = array( 'source' => 'workflow', 'job_uuid' => (string) $job->uuid, 'reuse_version' => $version,
                          'model' => isset( $answer['model'] ) ? (string) $answer['model'] : '',
                          'prompt_summary' => 'Workflow draft into ' . $target )
                 + ( !empty( $answer['provider'] ) ? array( 'provider' => (string) $answer['provider'] ) : array() );
        try
        {
            $result = $this->write( $objectId, $language, $target, self::toHtml( $text ), $options );
        }
        catch ( expAiException $e )
        {
            throw new expQueuePermanentException( $e->getMessage(), 'write' );
        }
        if ( (int) $result['version'] !== $version )
            throw new expQueuePermanentException( 'the draft of version ' . $version . ' could not be reused (another user\'s draft)', 'draft_gone' );
        if ( !in_array( $target, (array) $result['written'], true ) )
            throw new expQueuePermanentException( 'the attribute ' . $target . ' was not written: '
                . (string) ( $result['errors'][$target] ?? $result['skipped'][$target] ?? 'unknown reason' ), 'write' );
        return array( 'object' => $objectId, 'version' => $version, 'attribute' => $target );
    }

    /** The answer as HTML: text without tags becomes paragraphs. */
    public static function toHtml( $text )
    {
        if ( preg_match( '/<\s*(p|br|h[1-6]|ul|ol|li|div)\b/i', $text ) )
            return $text;
        $html = '';
        foreach ( preg_split( '/\R{2,}/', trim( $text ) ) as $paragraph )
            $html .= '<p>' . nl2br( htmlspecialchars( trim( $paragraph ), ENT_QUOTES, 'UTF-8' ), false ) . '</p>';
        return $html;
    }

    /** @return bool true when the version is a draft */
    protected function isDraft( $objectId, $version )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        $v = $object ? $object->version( (int) $version ) : false;
        // Only the current user's draft is reused by writeDraft(); another's would silently become a new version.
        return $v && (int) $v->attribute( 'status' ) === eZContentObjectVersion::STATUS_DRAFT
            && (int) $v->attribute( 'creator_id' ) === (int) eZUser::currentUser()->attribute( 'contentobject_id' );
    }

    /** @return array expAiDiff::writeDraft() result */
    protected function write( $objectId, $language, $target, $html, array $options )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        if ( !$object )
            throw new expQueuePermanentException( 'object ' . $objectId . ' does not exist', 'draft_gone' );
        $xml = ( new expAiContentWriter() )->richTextToXml( $object, $html );
        if ( $xml === false )
            throw new expQueuePermanentException( 'the answer could not be converted to rich text', 'answer' );
        return expAiDiff::writeDraft( $object, $language, array( $target => $xml ), array( $target => 'ezxmltext' ), $options );
    }
}
