<?php
/**
 * @description Make the public read key of a front end in one command: a role, a user group and a user that only read, then the key (shown once); list or revoke the public keys; a dry run unless --apply
 * @alias exp:graphql:public-key
 *
 * File containing the exp:graphql:public-key command (bin/php/expgraphqlpublickey.php); guide: doc/eng-us/guides/api-keys.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expgraphqlpublickey extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_ERRORS = 1;
    const EXIT_USAGE = 2;

    /** Added to the refusal of a public key by exp:graphql:keys and exp:graphql:enable. */
    const HINT = '; exp:graphql:public-key makes an owner that only reads, and the key';

    public function run()
    {
        $this->script( array( 'description' => "The public read key of a front end\n" .
                                               "A public read key (only graphql:read, only the siteaccesses of --siteaccess) needs an owner that\n" .
                                               "only reads. This command makes that owner once: the role \"GraphQL public reader\" (content/read as\n" .
                                               "the anonymous user of the siteaccesses reads, and apikey/create with the Scope graphql:read; no\n" .
                                               "user/login, so the owner cannot sign in), the hidden user group \"GraphQL public readers\" below the\n" .
                                               "user root node with the role, and the user graphql-public in it (a random password nobody is shown).\n" .
                                               "Then it makes the key and shows the token once. Run again, it reuses the role, the group and the\n" .
                                               "user, and makes no second key for the same siteaccesses unless --new. Making and revoking keys are\n" .
                                               "recorded in the audit (access.apikey.create, .revoke), the role in access.role.create.\n" .
                                               "Nothing is written without --apply.\n" .
                                               "\n" .
                                               "./console exp:graphql:public-key --siteaccess=site                  what would be made\n" .
                                               "./console exp:graphql:public-key --siteaccess=site,site_de --name='Shop front end' --apply\n" .
                                               "./console exp:graphql:public-key --siteaccess=site --new --days=30 --apply\n" .
                                               "./console exp:graphql:public-key --list\n" .
                                               "./console exp:graphql:public-key --revoke=expk_4f2a9c1d7e3b --apply\n" .
                                               "\n" .
                                               "Exit code: 0 done (or shown, or the key exists already); 1 the owner or the key could not be made,\n" .
                                               "or the key not revoked; 2 wrong options (no or an unknown siteaccess, an anonymous user that reads\n" .
                                               "nothing, a lifetime that is not offered, an unknown key, a user graphql-public of someone else).",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[siteaccess:][name:][days:][new][list][revoke:][apply]', '',
                                   array( 'siteaccess' => 'the siteaccesses the key works in, comma separated (required to make a key)',
                                          'name' => 'the name of the key (default: GraphQL public key)',
                                          'days' => 'the lifetime of the key in days (rest.ini [ApiKeySettings] ExpiryChoices[]; default DefaultExpiryDays, as on the key page)',
                                          'new' => 'make another key although an active public key for these siteaccesses exists',
                                          'list' => 'list the public read keys: prefix, status, siteaccesses, expiry, owner',
                                          'revoke' => 'revoke the public read key of this prefix (expk_...)',
                                          'apply' => 'write; without it nothing is changed' ) );
        $apply = !empty( $options['apply'] );
        $out = $this->cli();
        if ( !\expApiKey::enabled() )
            $this->usage( 'personal API keys are switched off (rest.ini [ApiKeySettings] ApiKeys)' );

        if ( !empty( $options['list'] ) )
        {
            $keys = \expGraphQLPublicKey::publicKeys();
            foreach ( $keys as $key )
                $out->output( self::row( $key ) );
            $out->output( 'PASS ' . count( $keys ) . ' public read keys' );
            $this->shutdown( self::EXIT_OK );
        }

        if ( isset( $options['revoke'] ) && $options['revoke'] !== false && $options['revoke'] !== '' )
            $this->revoke( (string)$options['revoke'], $apply );

        $siteAccesses = Expgraphqlenable::listOption( $options, 'siteaccess' );
        if ( !$siteAccesses )
            $this->usage( '--siteaccess=<siteaccess> is required: a public key works only in the siteaccesses it names' );
        $known = \expIniEditor::knownSiteAccesses();
        foreach ( $siteAccesses as $siteAccess )
        {
            if ( !in_array( $siteAccess, $known, true ) )
                $this->usage( "no siteaccess $siteAccess (" . implode( ', ', $known ) . ')' );
        }
        $days = isset( $options['days'] ) && $options['days'] !== false ? (string)$options['days'] : (string)\expApiKey::defaultExpiryDays();
        $expires = Expgraphqlkeys::expiry( $days );
        if ( $expires === false )
            $this->usage( '--days must be one of ' . implode( ', ', \expApiKey::expiryChoices() ) );
        $name = isset( $options['name'] ) && $options['name'] ? (string)$options['name'] : \expGraphQLPublicKey::DEFAULT_KEY_NAME;
        try
        {
            $readPolicies = \expGraphQLPublicKey::readPolicies( $siteAccesses );
        }
        catch ( \InvalidArgumentException $e )
        {
            $this->usage( $e->getMessage() );
        }

        $state = \expGraphQLPublicKey::state();
        $plan = \expGraphQLPublicKey::plan( $readPolicies, $state );
        if ( $plan['problem'] !== '' )
            $this->usage( $plan['problem'] );
        foreach ( $plan['warnings'] as $warning )
            $out->warning( "WARN $warning" );
        if ( (int)\eZUser::maxNumberOfFailedLogin() > 0 )
            $out->warning( 'WARN site.ini [UserSettings] MaxNumberOfFailedLogin locks an account after failed sign-ins; a locked '
                           . \expGraphQLPublicKey::USER_LOGIN . ' ends its keys until the account is unlocked' );

        if ( $state['user'] && !empty( $state['assigned'] ) && empty( $options['new'] )
             && ( $existing = \expGraphQLPublicKey::existingKey( $state['user'], $siteAccesses ) ) )
            $this->exists( $existing );

        if ( !$apply )
        {
            foreach ( $plan['steps'] as $step )
                $out->output( ( strpos( $step, 'reuse ' ) === 0 ? 'PASS ' : 'DRY RUN would ' ) . $step );
            $out->output( 'DRY RUN would make the public read key "' . $name . '" with ' . \expApiKey::PUBLIC_SCOPE . ', in the siteaccesses '
                          . implode( ', ', $siteAccesses ) . ( $expires ? ', valid until ' . date( 'Y-m-d', $expires ) : ', never expiring' )
                          . '; run again with --apply' );
            $this->shutdown( self::EXIT_OK );
        }

        try
        {
            $ensured = \expGraphQLPublicKey::ensure( $readPolicies );
        }
        catch ( \RuntimeException $e )
        {
            $out->error( 'FAIL the owner of the key could not be made: ' . $e->getMessage() );
            $this->shutdown( self::EXIT_ERRORS );
        }
        foreach ( $ensured['made'] as $made )
            $out->output( "PASS made $made" );
        $owner = $ensured['user'];
        $problem = \expGraphQLPublicKey::ownerProblem( $owner, $siteAccesses );
        if ( $problem !== '' )
        {
            $out->error( "FAIL $problem" );
            $this->shutdown( self::EXIT_ERRORS );
        }
        if ( empty( $options['new'] ) && ( $existing = \expGraphQLPublicKey::existingKey( $owner, $siteAccesses ) ) )
            $this->exists( $existing );

        $made = Expgraphqlkeys::make( $owner, $name, array( \expApiKey::PUBLIC_SCOPE ), $expires, $siteAccesses, true );
        if ( $made === null )
        {
            $out->error( 'FAIL the key could not be made (rest.ini [ApiKeySettings] ApiKeys, the table exp_api_key)' );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $out->output( 'PASS made the public read key ' . $made['prefix'] . ' "' . $name . '" of ' . \expGraphQLPublicKey::USER_LOGIN . ' ('
                      . \expApiKey::PUBLIC_SCOPE . ', ' . implode( ', ', $siteAccesses ) . ( $expires ? ', valid until ' . date( 'Y-m-d', $expires ) : '' )
                      . "). The token, shown this once:\n\n    " . $made['token'] . "\n\nSend it as: Authorization: Bearer <token>" );
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * @param array $key of expGraphQLPublicKey::publicKeys()
     * @return string one line of --list
     */
    public static function row( array $key )
    {
        return sprintf( '%-18s %-8s %-24s %-18s %-16s %s', $key['prefix'], $key['status'], implode( ',', $key['siteaccesses'] ),
                        $key['expires'] ? 'until ' . date( 'Y-m-d', $key['expires'] ) : 'never expires', $key['owner'], $key['name'] );
    }

    /**
     * @param string $prefix
     * @param bool $apply
     */
    protected function revoke( $prefix, $apply )
    {
        $out = $this->cli();
        $key = \expApiKey::fetchByPrefix( $prefix );
        if ( !$key instanceof \expApiKey || !$key->isPublic() )
            $this->usage( "no public read key $prefix" );
        if ( $key->attribute( 'revoked' ) )
        {
            $out->output( "PASS $prefix is revoked already" );
            $this->shutdown( self::EXIT_OK );
        }
        if ( !$apply )
        {
            $out->output( 'DRY RUN would revoke ' . $prefix . ' "' . $key->attribute( 'name' ) . '" of ' . $key->ownerLogin() . '; run again with --apply' );
            $this->shutdown( self::EXIT_OK );
        }
        if ( !Expgraphqlkeys::revoke( $key ) )
        {
            $out->error( "FAIL $prefix could not be revoked" );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $out->output( "PASS revoked $prefix; requests with it are refused from now on" );
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * @param \expApiKey $key the active public key there is already
     */
    protected function exists( \expApiKey $key )
    {
        $expires = (int)$key->attribute( 'expires' );
        $this->cli()->output( 'PASS the public read key ' . $key->attribute( 'key_prefix' ) . ' for ' . implode( ', ', $key->siteAccessList() )
                              . ' exists already' . ( $expires ? ' (valid until ' . date( 'Y-m-d', $expires ) . ')' : '' )
                              . '; its token was shown when it was made. No second key without --new' );
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * @param string $message
     */
    protected function usage( $message )
    {
        $this->cli()->error( "FAIL $message" );
        $this->shutdown( self::EXIT_USAGE );
    }
}

}
?>
