<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Resolves a webhook secret reference: a key of expworkflow.ini [Webhook] Secrets[], or env:<VARIABLE> under
 * [Webhook] SecretEnvPrefix.
 * Kernel-free: the INI secrets come in as an array. Unresolvable is null, never an empty string.
 * D:add-workflow-webhooks-and-importers/3
 */
class expWorkflowWebhookSecret
{
    const MASK = '***';

    /** @var array<string,string> */
    private $iniSecrets;

    /** @var string `[Webhook] SecretEnvPrefix`; empty switches env: off */
    private $envPrefix;

    public function __construct( array $iniSecrets = array(), string $envPrefix = 'EXPWF_' )
    {
        $this->iniSecrets = $iniSecrets;
        $this->envPrefix = $envPrefix;
    }

    public function envPrefix(): string
    {
        return $this->envPrefix;
    }

    /** @return bool the environment variable may be read as a secret: it starts with the prefix and is longer than it */
    public function envNameAllowed( string $name ): bool
    {
        return $this->envPrefix !== '' && strpos( $name, $this->envPrefix ) === 0 && strlen( $name ) > strlen( $this->envPrefix );
    }

    public static function fromIni(): self
    {
        $secrets = array();
        $prefix = 'EXPWF_';
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'expworkflow.ini' );
            if ( $ini->hasVariable( 'Webhook', 'Secrets' ) )
                $secrets = (array) $ini->variable( 'Webhook', 'Secrets' );
            if ( $ini->hasVariable( 'Webhook', 'SecretEnvPrefix' ) )
                $prefix = (string) $ini->variable( 'Webhook', 'SecretEnvPrefix' );
        }
        return new self( $secrets, $prefix );
    }

    public function resolve( string $ref ): ?string
    {
        if ( !preg_match( expWorkflowHookRules::SECRET_REF_PATTERN, $ref ) )
            return null;
        if ( strpos( $ref, 'env:' ) === 0 )
        {
            $name = substr( $ref, 4 );
            // Only names under the configured prefix: no access to other process variables. D:fix-workflow-security-hardening/1
            $value = $this->envNameAllowed( $name ) ? getenv( $name ) : false;
            return ( $value === false || $value === '' ) ? null : (string) $value;
        }
        $value = $this->iniSecrets[$ref] ?? '';
        return ( is_string( $value ) && $value !== '' ) ? $value : null;
    }

    public function mask( string $text, string $secret ): string
    {
        return $secret === '' ? $text : str_replace( $secret, self::MASK, $text );
    }

    /** For expWorkflowHookRules as its secret resolver. */
    public function resolver(): callable
    {
        return function ( $ref ) { return $this->resolve( (string) $ref ); };
    }
}
