<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Answers at enqueue time whether the current publish belongs to a bulk path, so an outward job is born suppressed.
 * First match wins: explicit scope, kernel frame on the stack, listed CLI script. D:add-workflow-outward-action-safeguards/6
 */
class expWorkflowBulk
{
    /** @var string[] open scopes, innermost last; a nestable counter */
    private static $scopes = array();

    /** Kernel frames that mark a bulk path: "Class" or "Class::method" => reason */
    const FRAMES = array(
        'expContentJobWorker' => 'content job',
        'eZContentObjectPackageHandler::installContentObjects' => 'package install',
        'Exponential\View\Kernel\Content\Restore' => 'restore',
    );

    /** Runs $code with $reason active; nests, and the innermost reason wins. The scope closes on exceptions too. */
    public static function during( $reason, callable $code )
    {
        self::$scopes[] = (string) $reason;
        try
        {
            return call_user_func( $code );
        }
        finally
        {
            array_pop( self::$scopes );
        }
    }

    /**
     * @param array|null    $frames  debug_backtrace() frames (class, function); null reads the real stack
     * @param array|null    $argv    null reads $_SERVER['argv']
     * @param string[]|null $scripts basenames; null reads `[Outward] BulkScripts[]`
     * @return string|null
     */
    public static function reason( ?array $frames = null, ?array $argv = null, ?array $scripts = null )
    {
        if ( self::$scopes )
            return end( self::$scopes );
        // Computed only when an outward job is about to be enqueued, never per publish.
        foreach ( $frames ?? debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame )
        {
            $class = $frame['class'] ?? null;
            if ( $class === null )
                continue;
            $method = $class . '::' . ( $frame['function'] ?? '' );
            if ( isset( self::FRAMES[$method] ) )
                return self::FRAMES[$method];
            if ( isset( self::FRAMES[$class] ) )
                return self::FRAMES[$class];
        }
        $argv = $argv ?? ( $_SERVER['argv'] ?? array() );
        if ( !empty( $argv[0] ) )
        {
            $name = basename( (string) $argv[0] );
            if ( $name !== '' && in_array( $name, $scripts ?? self::listedScripts(), true ) )
                return 'script ' . $name;
        }
        return null;
    }

    /** @return string[] */
    private static function listedScripts()
    {
        if ( !class_exists( 'eZINI' ) )
            return array();
        $ini = eZINI::instance( 'expworkflow.ini' );
        return $ini->hasVariable( 'Outward', 'BulkScripts' ) ? array_values( array_filter( (array) $ini->variable( 'Outward', 'BulkScripts' ), 'strlen' ) ) : array();
    }
}
