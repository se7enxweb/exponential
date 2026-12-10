<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * What the translation check needs from expai; the port keeps expWorkflowTranslationCheckAction free of expai.
 * D:add-workflow-integrations/7
 */
interface expWorkflowTranslationPort
{
    /** @return int|null Published version of the object, null when none. */
    public function publishedVersion( $objectId );

    /** @return string[] Language codes to translate into. */
    public function targetLanguages( $objectId );

    /** @return bool True when an active expai job already translates this version into the language. */
    public function hasActiveJob( $objectId, $language, $toVersion );

    /**
     * @throws Exception when expai refuses (no service, data policy)
     */
    public function approve( $objectId, $language, $mode, array $options );
}
