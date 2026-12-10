<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The `expai.translation.check` action: queues the translation of the published version into each target language. D7 describes the flow.
 * D:add-workflow-integrations/7
 */
class expWorkflowTranslationCheckAction implements expWorkflowAction, expWorkflowActionParameters
{
    protected $port;

    /** @var callable|null expWorkflowInstance => expWorkflowDefinition|null */
    protected $definitionOf;

    public function __construct( ?expWorkflowTranslationPort $port = null, ?callable $definitionOf = null )
    {
        $this->port = $port;
        $this->definitionOf = $definitionOf;
    }

    /** The languages of the join transition leaving the instance's stage; empty without a join. D:add-workflow-translation-join/6 */
    protected function joinLanguages( expWorkflowInstance $instance )
    {
        if ( $this->definitionOf !== null )
            $definition = call_user_func( $this->definitionOf, $instance );
        elseif ( (int) $instance->definitionId > 0 && class_exists( 'eZDB' ) )
        {
            $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
            $definition = $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        }
        else
            $definition = null;
        return $definition ? expWorkflowJoin::expectedLanguages( $definition, (string) $instance->stage ) : array();
    }

    public function validate( array $params, array $definition )
    {
        return expWorkflowExpAi::translationAvailable() ? null : 'expai_not_active';
    }

    /**
     * Param `_user`: the user the translations are queued for (handler).
     *
     * @return expQueueResult defer until published; done; fail when every language failed
     */
    public function run( expWorkflowInstance $instance, array $params )
    {
        $port = $this->port ?? new expWorkflowExpAiTranslationPort();
        $object = (int) $instance->objectId;
        // plan() translates from the published version, so wait until this one is it.
        $published = (int) $port->publishedVersion( $object );
        if ( $published > (int) $instance->version )
            return expQueueResult::done( array( 'queued' => array(), 'skipped' => array(), 'failed' => array() ), 'a newer version is published' );
        if ( $published !== (int) $instance->version )
            return expQueueResult::defer( 60, 'waiting for the version to be published' );
        if ( isset( $params['languages'] ) && is_array( $params['languages'] ) )
            $languages = $params['languages'];
        else
        {
            // A stage with a join waits for exactly these languages. D:add-workflow-translation-join/6
            $languages = $this->joinLanguages( $instance );
            if ( !$languages )
                $languages = $port->targetLanguages( $object );
        }
        $mode = isset( $params['mode'] ) && is_string( $params['mode'] ) ? $params['mode'] : '';
        $user = (int) ( $params['_user'] ?? 0 );
        $queued = array();
        $skipped = array();
        $failed = array();
        foreach ( $languages as $language )
        {
            if ( $port->hasActiveJob( $object, $language, (int) $instance->version ) )
            {
                $skipped[] = $language;
                continue;
            }
            try
            {
                $port->approve( $object, $language, $mode, array( 'user_id' => $user ?: null ) );
                $queued[] = $language;
            }
            catch ( Throwable $e )
            {
                $failed[$language] = $e->getMessage();
                if ( class_exists( 'eZDebug', false ) )
                    eZDebug::writeWarning( "translation into $language not queued: " . $e->getMessage(), __METHOD__ );
            }
        }
        if ( $failed && !$queued && !$skipped )
            return expQueueResult::fail( 'translation failed for all languages: ' . json_encode( $failed ), 'expai_translation_failed' );
        return expQueueResult::done( array( 'queued' => $queued, 'skipped' => $skipped, 'failed' => $failed ) );
    }

    public function parameterFields()
    {
        return array(
            array( 'name' => 'languages', 'type' => 'checkbox', 'options' => '@languages' ),
            array( 'name' => 'mode', 'type' => 'radio', 'options' => array( 'patch', 'full' ) ),
        );
    }

    public function isOutward()
    {
        return false;
    }

    public function isJob()
    {
        return false;
    }

    public function label()
    {
        return 'Translation check';
    }
}
