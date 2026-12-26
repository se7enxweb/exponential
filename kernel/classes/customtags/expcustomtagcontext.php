<?php
/**
 * The output a custom tag is rendered for: web (the default), email (newsletters: static, no scripts), print
 * (PDF and print views: static), feed (RSS and Atom: HTML without scripts) or api (the HTML of the REST and GraphQL
 * APIs: without the tag's script and style links, which a headless front end brings itself).
 *
 * The context comes from, in this order: a context pushed by the code that renders (push()/run()), the siteaccess's
 * content.ini [CustomTagSettings] OutputContext (a newsletter siteaccess sets email), and web.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagContext
{
    /** @var string[] the contexts pushed, the current one last */
    protected static $stack = array();

    /**
     * The current output context.
     *
     * @return string
     */
    public static function current()
    {
        if ( self::$stack )
            return end( self::$stack );
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'content.ini' );
            if ( $ini->hasVariable( 'CustomTagSettings', 'OutputContext' ) )
            {
                $context = expCustomTagEscaper::lower( trim( (string)$ini->variable( 'CustomTagSettings', 'OutputContext' ) ) );
                if ( in_array( $context, expCustomTagCompiler::CONTEXTS, true ) )
                    return $context;
            }
        }
        return 'web';
    }

    /**
     * Renders for $context until pop().
     *
     * @param string $context
     * @return bool false for a context that does not exist (nothing is pushed)
     */
    public static function push( $context )
    {
        if ( !in_array( $context, expCustomTagCompiler::CONTEXTS, true ) )
            return false;
        self::$stack[] = $context;
        return true;
    }

    /**
     * Back to the context before the last push().
     */
    public static function pop()
    {
        array_pop( self::$stack );
    }

    /**
     * Runs $callback with $context as the current context and returns its result.
     *
     * @param string $context
     * @param callable $callback
     * @return mixed
     */
    public static function run( $context, $callback )
    {
        $pushed = self::push( $context );
        try
        {
            return call_user_func( $callback );
        }
        finally
        {
            if ( $pushed )
                self::pop();
        }
    }

    /**
     * Whether the context is static (no scripts, no interactive parts): email and print.
     *
     * @param string $context
     * @return bool
     */
    public static function isStatic( $context )
    {
        return $context === 'email' || $context === 'print';
    }

    /**
     * Whether the tag's scripts and style sheets are linked in the context (only web).
     *
     * @param string $context
     * @return bool
     */
    public static function linksAssets( $context )
    {
        return $context === 'web';
    }
}
