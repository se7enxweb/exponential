{* Editing a REST application: oauthadmin/edit/<id>. The form, its fields (Name, Description, RedirectURIs, and for a new one ClientType and ClientIdentifier) and its
   buttons (StoreButton, DiscardButton) are those of the old page. A new application gets its client identifier and
   secret when it is first stored. Styles: parts/style.tpl. *}
{include uri='design:oauthadmin/parts/style.tpl'}
{def $modified = cond( $application.updated|ne(0), $application.updated, $application.created )
     $owner_name = '?'}
{if $application.owner}{set $owner_name = $application.owner.contentobject.name}{/if}

<form action={concat( 'oauthadmin/edit/', $application.id )|ezurl} method="post" id="ClassEdit" name="ApplicationEdit">

<div class="context-block exp-oauth">

<div class="box-header"><div class="box-ml">
<h1 class="context-title">{if $is_new}{'New REST application'|i18n( 'extension/oauthadmin' )}{else}{'Edit application <%application_name>'|i18n( 'extension/oauthadmin',, hash( '%application_name', $application.name ) )|wash}{/if}</h1>
</div></div>

<div class="box-bc"><div class="box-ml"><div class="box-content">

{include uri='design:oauthadmin/parts/tabs.tpl' current='applications'}

{if $is_new}
<p class="exp-intro">{'Name the application, choose its type and give the addresses it receives users back at after they authorized it. Its client identifier and, for a confidential client, its secret are made when you store it, and shown on its page.'|i18n( 'design/admin/oauthadmin' )}</p>
{else}
<p class="exp-intro">{'Last modified: %modified by %owner'|i18n( 'extension/oauthadmin',, hash( '%modified', $modified|l10n( shortdatetime ), '%owner', $owner_name ) )|wash}</p>
{/if}

{if $errors|count|gt(0)}
<div class="exp-feedback is-bad" role="alert">
    <strong>{'The application was not stored:'|i18n( 'design/admin/oauthadmin' )}</strong>
    <ul>{foreach $errors as $error}<li>{$error|wash}</li>{/foreach}</ul>
</div>
{/if}

<div class="exp-form">
    <div class="exp-field">
        <label for="ApplicationName">{'Name'|i18n( 'extension/oauthadmin' )}</label>
        <input type="text" id="ApplicationName" name="Name" maxlength="100" required="required" value="{$application.name|wash}" aria-describedby="ApplicationNameHint" />
        <span class="exp-hint" id="ApplicationNameHint">{'Shown to users when the application asks for their authorization.'|i18n( 'design/admin/oauthadmin' )}</span>
    </div>
    <div class="exp-field">
        <label for="ApplicationDescription">{'Description'|i18n( 'extension/oauthadmin' )}</label>
        <textarea id="ApplicationDescription" name="Description" rows="3">{$application.description|wash}</textarea>
    </div>
    {if $is_new}
    <fieldset class="exp-field">
        <legend>{'Client type'|i18n( 'design/admin/oauthadmin' )}</legend>
        <ul class="exp-radios">
            <li><label><input type="radio" name="ClientType" value="confidential"{if $client_type|ne('public')} checked="checked"{/if} aria-describedby="ClientTypeHint" /><span>{'Confidential: a server application that keeps a client secret'|i18n( 'design/admin/oauthadmin' )}</span></label></li>
            <li><label><input type="radio" name="ClientType" value="public"{if $client_type|eq('public')} checked="checked"{/if} aria-describedby="ClientTypeHint" /><span>{'Public: a mobile, desktop or browser application without a secret'|i18n( 'design/admin/oauthadmin' )}</span></label></li>
        </ul>
        <span class="exp-hint" id="ClientTypeHint">{'A public client has no secret and must sign users in with PKCE (S256). Choose it for apps installed on devices and for single-page web applications. The type cannot be changed later.'|i18n( 'design/admin/oauthadmin' )}</span>
    </fieldset>
    <div class="exp-field">
        <label for="ApplicationClientId">{'Client identifier'|i18n( 'extension/oauthadmin' )}</label>
        <input type="text" id="ApplicationClientId" name="ClientIdentifier" maxlength="64" value="{$client_identifier|wash}" pattern="[A-Za-z0-9._\-]{3,64}" placeholder="exponential-app" aria-describedby="ApplicationClientIdHint" spellcheck="false" autocomplete="off" />
        <span class="exp-hint" id="ApplicationClientIdHint">{'Leave empty for a random identifier. A public application that is the same everywhere, such as the Exponential App, uses a fixed one (exponential-app): 3 to 64 letters, digits, dots, hyphens or underscores.'|i18n( 'design/admin/oauthadmin' )}</span>
    </div>
    {/if}
    <div class="exp-field">
        <label for="ApplicationRedirectUris">{'Redirect URIs'|i18n( 'design/admin/oauthadmin' )}</label>
        <textarea id="ApplicationRedirectUris" name="RedirectURIs" rows="4" spellcheck="false" placeholder="https://app.example.com/oauth/callback" aria-describedby="ApplicationRedirectUrisHint">{$redirect_uris|wash}</textarea>
        <span class="exp-hint" id="ApplicationRedirectUrisHint">{'One address per line. Authorization codes and tokens are only ever sent to one of these addresses, compared exactly; an http address on 127.0.0.1 or [::1] matches with any port (desktop applications). A public client may use https, a loopback address or a scheme in reverse domain order, such as com.example.app:/oauth/callback.'|i18n( 'design/admin/oauthadmin' )}</span>
    </div>
</div>

<div class="exp-bar" id="controlbar-bottom">
    <span class="exp-meta">{if $is_new}{'Cancel removes this new application again.'|i18n( 'design/admin/oauthadmin' )}{else}{'Cancel leaves the application as it was.'|i18n( 'design/admin/oauthadmin' )}{/if}</span>
    <div class="exp-actions">
        <button class="exp-btn" type="submit" name="DiscardButton" value="{'Cancel'|i18n( 'design/admin/class/edit' )}" formnovalidate="formnovalidate" title="{'Discard all changes and exit from edit mode.'|i18n( 'design/admin/class/edit' )|wash}">{'Cancel'|i18n( 'design/admin/class/edit' )}</button>
        <button class="exp-btn exp-btn-primary" type="submit" name="StoreButton" value="{'OK'|i18n( 'extension/oauthadmin' )}" title="{'Store changes and exit from edit mode.'|i18n( 'design/admin/class/edit' )|wash}">{'OK'|i18n( 'extension/oauthadmin' )}</button>
    </div>
</div>

</div></div></div>

</div>

</form>
{undef $modified $owner_name}
