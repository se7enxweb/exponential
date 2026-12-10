<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The `callbacks` list of an outgoing webhook delivery: one entry per callback transition that leaves the stage the
 * instance is in and names this hook. Kernel-free. D:add-workflow-inbound-callbacks/4
 */
class expWorkflowCallbackOffer
{
    const DEFAULT_EXPIRES = 'P7D';

    /**
     * Same input, same list: `expires_at` is `entered` plus the duration, so a retry carries the same token.
     * D:add-workflow-inbound-callbacks/2
     * @param string $key   token key, at least 32 bytes
     * @return array[] `array( 'transition', 'url', 'token', 'expires_at' )` each; empty when nothing is offered
     */
    public static function forDelivery( expWorkflowDefinition $definition, expWorkflowInstance $instance, expWorkflowHook $hook,
                                        // An attribute on a line of its own is a comment to PHP 7.4
                                        #[\SensitiveParameter]
                                        string $key, string $baseUrl ): array
    {
        $baseUrl = rtrim( trim( $baseUrl ), '/' );
        if ( $baseUrl === '' || (string) $instance->uuid === '' )
            return array();
        $url = $baseUrl . '/expworkflow/callback/' . $instance->uuid;
        $offers = array();
        foreach ( $definition->transitions() as $transition )
        {
            if ( ( $transition['by'] ?? null ) !== 'callback' || ( $transition['hook'] ?? null ) !== $hook->name
                || ( $transition['from'] ?? null ) !== $instance->stage )
                continue;
            $id = (string) ( $transition['id'] ?? '' );
            $expiresAt = self::expiresAt( (int) $instance->entered, $transition['expires'] ?? self::DEFAULT_EXPIRES );
            if ( $id === '' || $expiresAt === null )
                continue;
            try
            {
                $token = expWorkflowCallbackToken::make( $key, (string) $instance->uuid, $id, (int) $instance->entered, $expiresAt );
            }
            catch ( InvalidArgumentException $e )
            {
                continue;
            }
            $offers[] = array( 'transition' => $id, 'url' => $url, 'token' => $token, 'expires_at' => $expiresAt );
        }
        return $offers;
    }

    /** @return int|null null for an invalid duration */
    public static function expiresAt( int $entered, $duration ): ?int
    {
        if ( !is_string( $duration ) )
            return null;
        try
        {
            return ( new DateTimeImmutable( '@' . $entered ) )->add( new DateInterval( $duration ) )->getTimestamp();
        }
        catch ( Exception $e )
        {
            return null;
        }
    }
}
