{* oauth/logout, the OpenID Connect end-session end point: confirm the sign-out, the signed out notice, or an error *}
<div class="attribute-header">
    <h1>{"Sign out"|i18n( 'extension/oauth/logout' )}</h1>
</div>

{if eq( $mode, 'error' )}
    <div class="message-error">
        <p>{$error|wash}</p>
    </div>
{elseif eq( $mode, 'confirm' )}
    {if $application}
        <p>{"The application %application_name% asks to sign you out of this website."|i18n( 'extension/oauth/logout',, hash( '%application_name%', $application.name ) )|wash}</p>
    {else}
        <p>{"An application asks to sign you out of this website."|i18n( 'extension/oauth/logout' )}</p>
    {/if}

    <form method="post" action={$module.functions.logout.uri|ezurl}>
        {foreach $httpParameters as $name => $value}
            <input type="hidden" name="{$name|wash}" value="{$value|wash}" />
        {/foreach}
        <div class="buttonblock">
            <input type="submit" id="LogoutButton" class="defaultbutton" name="LogoutButton" value="{"Sign out"|i18n( 'extension/oauth/logout' )}" />
            <input type="submit" id="CancelButton" class="button" name="CancelButton" value="{"Stay signed in"|i18n( 'extension/oauth/logout' )}" />
        </div>
    </form>
{elseif $signed_in}
    <p>{"You are still signed in to this website."|i18n( 'extension/oauth/logout' )}</p>
{else}
    <p>{"You are signed out of this website."|i18n( 'extension/oauth/logout' )}</p>
{/if}
