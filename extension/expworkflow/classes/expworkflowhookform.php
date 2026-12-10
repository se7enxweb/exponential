<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The webhook form of the admin: reads the posted fields into a hook array and sorts check findings by field.
 * Kernel-free; the views do the HTTP and the storing. D:add-workflow-webhooks-and-importers/10
 */
class expWorkflowHookForm
{
    /** @var string[] The fields a finding can target. */
    const FIELDS = array( 'name', 'url', 'secret_ref', 'events', 'payload_tpl' );

    /**
     * @param array $post Posted values: name, url, secret_ref, events (JSON text), payload_tpl, enabled.
     * @return array Keys of expWorkflowHookRules::check(); events stay the posted text, so a bad JSON is shown again as typed.
     */
    public static function fromPost( array $post )
    {
        $hook = array();
        foreach ( array( 'name', 'url', 'secret_ref', 'payload_tpl' ) as $key )
            $hook[$key] = is_string( $post[$key] ?? null ) ? $post[$key] : '';
        $hook['name'] = trim( $hook['name'] );
        $hook['url'] = trim( $hook['url'] );
        $hook['secret_ref'] = trim( $hook['secret_ref'] );
        $events = is_string( $post['events'] ?? null ) ? trim( $post['events'] ) : '';
        $hook['events'] = $events === '' ? array() : $events;
        $hook['enabled'] = !empty( $post['enabled'] );
        return $hook;
    }

    /**
     * @param array $check Result of expWorkflowHookRules::check().
     * @return array<string,array{errors: array, warnings: array}> Per field; each finding as key and params.
     */
    public static function byField( array $check )
    {
        $out = array();
        foreach ( self::FIELDS as $field )
            $out[$field] = array( 'errors' => array(), 'warnings' => array() );
        foreach ( array( 'errors', 'warnings' ) as $kind )
            foreach ( $check[$kind] ?? array() as $finding )
            {
                $field = (string) $finding->targetId;
                if ( !isset( $out[$field] ) )
                    $field = 'name';
                $out[$field][$kind][] = array( 'key' => $finding->key, 'params' => $finding->params );
            }
        return $out;
    }

    /** @return bool the check found at least one error */
    public static function hasErrors( array $check )
    {
        return !empty( $check['errors'] );
    }

    /** @return string The events as pretty JSON for the text field. */
    public static function eventsText( $events )
    {
        return is_string( $events ) ? $events : ( $events ? json_encode( $events, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) : '[]' );
    }
}
