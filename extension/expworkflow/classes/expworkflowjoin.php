<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Translation round of a source instance waiting in a `join` stage (kernel-free, pure functions).
 * D:add-workflow-translation-join/4, /5
 */
class expWorkflowJoin
{
    /**
     * @return string[] languages of the join transition leaving the stage; empty when there is none
     */
    public static function expectedLanguages( expWorkflowDefinition $definition, $stageId )
    {
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['from'] ?? null ) === $stageId && ( $transition['by'] ?? null ) === 'join' )
            {
                $languages = array();
                foreach ( (array) ( $transition['languages'] ?? array() ) as $language )
                {
                    if ( is_string( $language ) && $language !== '' )
                        $languages[] = $language;
                }
                return $languages;
            }
        }
        return array();
    }

    /**
     * The waiting instance a new instance on $version in $language becomes a child of: among the running ones on
     * another version and in another language whose stage expects $language, the one that entered last (ties: lower id).
     *
     * @param expWorkflowInstance[] $running running instances of the content object
     * @param callable $definitionById callable( definition row id ): expWorkflowDefinition|null
     * @return expWorkflowInstance|null
     */
    public static function parentFor( array $running, callable $definitionById, $language, $version )
    {
        $chosen = null;
        foreach ( $running as $candidate )
        {
            if ( !$candidate->isRunning() || (int) $candidate->version === (int) $version || $candidate->language === $language )
                continue;
            $definition = call_user_func( $definitionById, $candidate->definitionId );
            if ( !$definition || !in_array( $language, self::expectedLanguages( $definition, (string) $candidate->stage ), true ) )
                continue;
            if ( $chosen === null || (int) $candidate->entered > (int) $chosen->entered
                || ( (int) $candidate->entered === (int) $chosen->entered && $candidate->id < $chosen->id ) )
                $chosen = $candidate;
        }
        return $chosen;
    }

    /**
     * Whether every language has a finished child; cancelled and running children do not count, so a later child of the
     * same language stands in for a cancelled one, and several children per language are fine.
     *
     * @param string[] $languages
     * @param expWorkflowInstance[] $children
     * @return bool
     */
    public static function complete( array $languages, array $children )
    {
        if ( !$languages )
            return false;
        $finished = array();
        foreach ( $children as $child )
        {
            if ( $child->status === 'finished' )
                $finished[$child->language] = true;
        }
        foreach ( $languages as $language )
        {
            if ( !isset( $finished[$language] ) )
                return false;
        }
        return true;
    }
}
