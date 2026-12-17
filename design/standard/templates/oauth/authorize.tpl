
<div class="attribute-header">
    <h1>{"Application authorization"|i18n( 'extension/oauth' )}</h1>
</div>

<p>{"The application %application_name% has requested access to this website on your behalf."|i18n(
    'extension/oauth', null, hash( '%application_name%', $application.name|wash ) )}</p>

{* where the user is sent after authorizing: a web host, or an app on this device (a loopback address or a private-use
   scheme); every public client is confirmed here on each sign-in *}
<p>{"After you authorize it, you are sent back to %target."|i18n( 'extension/oauth',, hash( '%target', cond( $redirect_target|ne( '' ), $redirect_target, "an app on this device"|i18n( 'extension/oauth' ) ) ) )|wash}</p>

<form method="post" action={$module.functions.authorize.uri|ezurl}>
    {foreach $httpParameters as $name => $value}
        <input type="hidden" name="{$name}" value="{$value|wash}" />
    {/foreach}

    <div>
        <p>{'Click on "Authorize" to grant the requested access'|i18n( 'extension/oauth/authorize' )}</p>
        <p>{'Click on "Deny" to refuse the requested access'|i18n( 'extension/oauth/authorize' )}</p>
    </div>
    <div class="buttonblock">
        <input type="submit" id="AuthorizeButton" class="defaultbutton authorizebutton" name="AuthorizeButton" value="{"Authorize"|i18n( 'extension/oauth/authorize' )}" />
        <input type="submit" id="DenyButton" class="button" name="DenyButton" value="{"Deny"|i18n( 'extension/oauth/authorize' )}" />
    </div>
</form>