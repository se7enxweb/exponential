<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Whether the newsletter extension is active and new enough to be driven by a workflow action. Looked up at the call,
 * never at load time, so expworkflow works without it. D:add-workflow-newsletter-send-action/2
 */
class expWorkflowNewsletter
{
    /** @var bool|null Test seam: overrides the whole check. */
    public static $active = null;

    /** @var string[]|null Test seam: replaces eZExtension::activeExtensions(). */
    public static $extensions = null;

    /** @return bool */
    public static function available()
    {
        if ( self::$active !== null )
        {
            return self::$active;
        }
        $extensions = self::$extensions;
        if ( $extensions === null )
        {
            if ( !class_exists( 'eZExtension' ) )
            {
                return false;
            }
            $extensions = eZExtension::activeExtensions();
        }
        if ( !in_array( 'cjw_newsletter', $extensions, true ) )
        {
            return false;
        }
        // An older newsletter without the workflow approval mode cannot be driven: not available.
        return class_exists( 'CjwNewsletterEditionSend' )
            && method_exists( 'CjwNewsletterApprovalFlow', 'approveByWorkflow' );
    }
}
