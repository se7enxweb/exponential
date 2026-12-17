{* The encryption/userkeys view: the signed-in user's public keys.
   Variables: keys (id, driver, kind, algorithm, owner, status, label, fingerprint, created), drivers (name, label),
   messages, installed. *}
<div class="a4-page a4-encryption" id="exp-encryption-userkeys">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title context-title">{'My encryption keys'|i18n( 'design/admin/encryption' )}</h1>
        <p class="a4-pagehead-sub">{'Your public keys: mail and values for you are encrypted to them, and only you can read them with your private key.'|i18n( 'design/admin/encryption' )}</p>
    </div>
</div>

{foreach $messages as $m}
<div class="a4-notice is-{if eq( $m.kind, 'ok' )}ok{elseif eq( $m.kind, 'warn' )}warn{else}bad{/if}" role="{if eq( $m.kind, 'bad' )}alert{else}status{/if}"><p>{$m.text|wash}</p></div>
{/foreach}

<form method="post" action={'encryption/userkeys'|ezurl}>
<section class="a4-card is-flush a4-section" aria-labelledby="userkeys-list">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="userkeys-list">{'Keys'|i18n( 'design/admin/encryption' )}</h2></div>
    {if $keys|count}
    <div class="a4-table-wrap" role="region" aria-labelledby="userkeys-list" tabindex="0">
    <table class="a4-table">
        <thead><tr><th scope="col">{'Key'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Driver'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Fingerprint'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'State'|i18n( 'design/admin/encryption' )}</th><th scope="col"><span class="a4-sr-only">{'Revoke'|i18n( 'design/admin/encryption' )}</span></th></tr></thead>
        <tbody>
        {foreach $keys as $k}
        <tr>
            <td><code class="a4-code">{$k.id|wash}</code>{if $k.label}<br /><span class="a4-meta">{$k.label|wash}</span>{/if}</td>
            <td>{$k.driver|wash}</td>
            <td><code class="a4-code">{$k.fingerprint|wash}</code></td>
            <td>{if eq( $k.status, 'active' )}<span class="a4-badge is-ok">{'active'|i18n( 'design/admin/encryption' )}</span>{else}<span class="a4-badge is-bad">{'revoked'|i18n( 'design/admin/encryption' )}</span>{/if}</td>
            <td>{if eq( $k.status, 'active' )}<button type="submit" class="a4-btn a4-btn-small a4-btn-outline-danger" name="RevokeKeyButton[{$k.id|wash}]" value="1">{'Revoke'|i18n( 'design/admin/encryption' )}<span class="a4-sr-only"> {$k.id|wash}</span></button>{/if}</td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {else}
    <div class="a4-card-body"><p class="a4-empty">{'You have no key yet.'|i18n( 'design/admin/encryption' )}</p></div>
    {/if}
</section>
</form>

{if $installed}
<form method="post" action={'encryption/userkeys'|ezurl} class="a4-form" autocomplete="off">
<section class="a4-card a4-section" aria-labelledby="userkeys-add">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="userkeys-add">{'Add a public key'|i18n( 'design/admin/encryption' )}</h2>
        <p>{'An OpenPGP public key block, an SSH public key line (ssh-ed25519 or ssh-rsa) or an X.509 certificate (PEM). Never a private key.'|i18n( 'design/admin/encryption' )}</p></div>
    <div class="a4-card-body a4-grid">
        <div class="a4-field">
            <label class="a4-label" for="userkey-driver">{'Kind'|i18n( 'design/admin/encryption' )}</label>
            <select class="a4-input" id="userkey-driver" name="KeyDriver">{foreach $drivers as $d}<option value="{$d.name|wash}">{$d.label|wash}</option>{/foreach}</select>
        </div>
        <div class="a4-field">
            <label class="a4-label" for="userkey-label">{'Label'|i18n( 'design/admin/encryption' )}</label>
            <input class="a4-input" id="userkey-label" name="KeyLabel" maxlength="120" value="" />
        </div>
        <div class="a4-field a4-field-wide">
            <label class="a4-label" for="userkey-text">{'Public key'|i18n( 'design/admin/encryption' )}</label>
            <textarea class="a4-input" id="userkey-text" name="KeyText" rows="8" spellcheck="false"></textarea>
        </div>
    </div>
    <div class="a4-card-foot a4-actions"><button type="submit" class="a4-btn a4-btn-primary" name="AddKeyButton" value="1">{'Add the key'|i18n( 'design/admin/encryption' )}</button></div>
</section>
</form>
{/if}

</div>
