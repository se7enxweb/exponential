<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Whether the expai extension is active and usable. Looked up at the call, never at load time, so expworkflow
 * works without expai. D:add-workflow-integrations/6
 */
class expWorkflowExpAi
{
    /** @return bool */
    public static function available()
    {
        return class_exists( 'expAiQueue', true ) && expAiQueue::available();
    }

    /** @return bool True when the translation sync is usable as well. */
    public static function translationAvailable()
    {
        return self::available() && class_exists( 'expAiTranslationSync', true );
    }
}
