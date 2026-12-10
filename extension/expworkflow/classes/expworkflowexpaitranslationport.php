<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The real translation port: expAiTranslationSync. D:add-workflow-integrations/7
 */
class expWorkflowExpAiTranslationPort implements expWorkflowTranslationPort
{
    protected function object( $objectId )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        if ( !$object )
            throw new RuntimeException( 'object ' . (int) $objectId . ' not found' );
        return $object;
    }

    public function publishedVersion( $objectId )
    {
        $object = eZContentObject::fetch( (int) $objectId );
        return $object && (int) $object->attribute( 'current_version' ) > 0 ? (int) $object->attribute( 'current_version' ) : null;
    }

    public function targetLanguages( $objectId )
    {
        return array_values( (array) $this->sync()->targetLanguages( $this->object( $objectId ) ) );
    }

    public function hasActiveJob( $objectId, $language, $toVersion )
    {
        $state = $this->state( (int) $objectId, $language );
        return (int) ( $state['to_version'] ?? 0 ) === (int) $toVersion && $this->jobActive( (string) ( $state['job_uuid'] ?? '' ) );
    }

    public function approve( $objectId, $language, $mode, array $options )
    {
        $this->sync()->approve( $this->object( $objectId ), $language, $mode, $options );
    }

    protected function sync()
    {
        return new expAiTranslationSync();
    }

    protected function state( $objectId, $language )
    {
        return expAiTranslationSync::state( $objectId, $language );
    }

    protected function jobActive( $uuid )
    {
        return expAiTranslationSync::jobActive( $uuid );
    }
}
