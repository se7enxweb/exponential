{* The encryption/setup view: Setup > Encryption (expEncryption).
   Variables: status (enabled, tables, secret_store, drivers, default_driver, keys, site_key, backup_notice,
   encrypted_attributes, cache_mode, audit_log), drivers, keys, attributes, checks, checks_failed, messages, tables_ok,
   kinds. Never a value, a secret part or an envelope. *}
<div class="a4-page a4-encryption" id="exp-encryption-setup">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title context-title">{'Encryption'|i18n( 'design/admin/encryption' )}</h1>
        <p class="a4-pagehead-sub">{'Class attributes, form submissions and values of extensions stored encrypted, readable only with the policy encryption/decrypt. The keys live in the secret store.'|i18n( 'design/admin/encryption' )}</p>
    </div>
    <div class="a4-pagehead-actions"><a class="a4-btn" href={'encryption/shop'|ezurl}>{'Shop encryption'|i18n( 'design/admin/encryption' )}</a> <a class="a4-btn" href={'encryption/userkeys'|ezurl}>{'My encryption keys'|i18n( 'design/admin/encryption' )}</a> <a class="a4-btn" href={'encryption/audit'|ezurl}>{'Audit'|i18n( 'design/admin/encryption' )}</a></div>
</div>

{foreach $messages as $m}
<div class="a4-notice is-{if eq( $m.kind, 'ok' )}ok{elseif eq( $m.kind, 'warn' )}warn{else}bad{/if}" role="{if eq( $m.kind, 'bad' )}alert{else}status{/if}"><p>{$m.text|wash}</p></div>
{/foreach}

{if $status.backup_notice}
<div class="a4-notice is-warn" role="status">
    <p class="a4-notice-title">{'Back up the secret store key'|i18n( 'design/admin/encryption' )}</p>
    <p>{'The key %key was made automatically. Every encrypted value depends on the secret store key (EXP_SECRET_KEY or var/secrets/exp_secret.key): keep a copy of it with every database backup, in a safe place of its own.'|i18n( 'design/admin/encryption',, hash( '%key', $status.backup_notice.key ) )|wash}</p>
    <form method="post" action={'encryption/setup'|ezurl}><button type="submit" class="a4-btn" name="BackupDoneButton" value="1">{'The key is backed up'|i18n( 'design/admin/encryption' )}</button></form>
</div>
{/if}

<section class="a4-card a4-section" aria-labelledby="encryption-state">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="encryption-state">{'State'|i18n( 'design/admin/encryption' )}</h2></div>
    <div class="a4-card-body a4-stack">
        <dl class="a4-facts is-rows">
            <dt>{'Encryption'|i18n( 'design/admin/encryption' )}</dt>
            <dd>{if $status.enabled}<span class="a4-badge is-ok">{'on'|i18n( 'design/admin/encryption' )}</span>{else}<span class="a4-badge is-warn">{'off: nothing new is encrypted'|i18n( 'design/admin/encryption' )}</span>{/if}</dd>
            <dt>{'Default driver'|i18n( 'design/admin/encryption' )}</dt><dd><code class="a4-code">{$status.default_driver|wash}</code></dd>
            <dt>{'Site key'|i18n( 'design/admin/encryption' )}</dt><dd>{if $status.site_key}<code class="a4-code">{$status.site_key|wash}</code>{else}<span class="a4-meta">{'made on the first encryption'|i18n( 'design/admin/encryption' )}</span>{/if}</dd>
            <dt>{'Secret store'|i18n( 'design/admin/encryption' )}</dt><dd>{if $status.secret_store.installed}<span class="a4-badge is-ok">{'ready'|i18n( 'design/admin/encryption' )}</span> {if eq( $status.secret_store.key_source, 'env' )}EXP_SECRET_KEY{else}{'key file'|i18n( 'design/admin/encryption' )}{/if}{else}<span class="a4-badge is-bad">{'missing'|i18n( 'design/admin/encryption' )}</span>{/if}</dd>
            <dt>{'Pages with decrypted values'|i18n( 'design/admin/encryption' )}</dt>
            <dd>{if eq( $status.cache_mode, 'never' )}{'kept by no cache'|i18n( 'design/admin/encryption' )}{elseif eq( $status.cache_mode, 'private' )}{'kept by the browser only'|i18n( 'design/admin/encryption' )}{else}{'cached like any page'|i18n( 'design/admin/encryption' )}{/if}</dd>
            <dt>{'Audit'|i18n( 'design/admin/encryption' )}</dt><dd><code class="a4-code">{$status.audit_log|wash}</code> {'and the table exp_encryption_audit'|i18n( 'design/admin/encryption' )}</dd>
        </dl>
        {if $tables_ok|not}
        <div class="a4-notice is-warn" role="status">
            <p class="a4-notice-title">{'Tables are missing'|i18n( 'design/admin/encryption' )}</p>
            <p>{'The encryption system needs its tables and the secret store. ./console exp:upgrade --apply creates them, or:'|i18n( 'design/admin/encryption' )}</p>
            <form method="post" action={'encryption/setup'|ezurl}><button type="submit" class="a4-btn a4-btn-primary" name="InstallTablesButton" value="1">{'Create the tables'|i18n( 'design/admin/encryption' )}</button></form>
        </div>
        {/if}
    </div>
    <form method="post" action={'encryption/setup'|ezurl} class="a4-card-foot a4-actions">
        <button type="submit" class="a4-btn a4-btn-primary" name="SelfTestButton" value="1">{'Run the self-test'|i18n( 'design/admin/encryption' )}</button>
    </form>
</section>

{if $checks|count}
<section class="a4-card is-flush a4-section" aria-labelledby="encryption-selftest">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="encryption-selftest">{'Self-test'|i18n( 'design/admin/encryption' )}</h2>
        <p>{if $checks_failed}<span class="a4-badge is-bad">{'%count checks failed'|i18n( 'design/admin/encryption',, hash( '%count', $checks_failed ) )|wash}</span>{else}<span class="a4-badge is-ok">{'Every check passed'|i18n( 'design/admin/encryption' )}</span>{/if}</p></div>
    <div class="a4-table-wrap" role="region" aria-labelledby="encryption-selftest" tabindex="0">
    <table class="a4-table">
        <thead><tr><th scope="col">{'Check'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Result'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Time'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Detail'|i18n( 'design/admin/encryption' )}</th></tr></thead>
        <tbody>
        {foreach $checks as $c}
        <tr><td>{$c.name|wash}</td><td>{if $c.ok}<span class="a4-badge is-ok">{'pass'|i18n( 'design/admin/encryption' )}</span>{else}<span class="a4-badge is-bad">{'fail'|i18n( 'design/admin/encryption' )}</span>{/if}</td><td>{$c.ms|wash} ms</td><td>{$c.detail|wash}</td></tr>
        {/foreach}
        </tbody>
    </table>
    </div>
</section>
{/if}

<section class="a4-card is-flush a4-section" aria-labelledby="encryption-drivers">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="encryption-drivers">{'Drivers'|i18n( 'design/admin/encryption' )}</h2></div>
    <div class="a4-table-wrap" role="region" aria-labelledby="encryption-drivers" tabindex="0">
    <table class="a4-table">
        <thead><tr><th scope="col">{'Driver'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'State'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Uses'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Does'|i18n( 'design/admin/encryption' )}</th></tr></thead>
        <tbody>
        {foreach $drivers as $d}
        <tr>
            <td><code class="a4-code">{$d.name|wash}</code><br /><span class="a4-meta">{$d.label|wash}</span></td>
            <td>{if $d.available}<span class="a4-badge is-ok">{'available'|i18n( 'design/admin/encryption' )}</span>{else}<span class="a4-badge is-bad">{'not available'|i18n( 'design/admin/encryption' )}</span> <span class="a4-meta">{$d.reason|wash}</span>{/if}</td>
            <td>{if $d.native}{'PHP'|i18n( 'design/admin/encryption' )}{/if}{if $d.binary} <code class="a4-code">{$d.binary|wash}</code>{/if} <span class="a4-meta">{$d.version|wash}</span></td>
            <td>{$d.capability_list|wash}</td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
</section>

<form method="post" action={'encryption/setup'|ezurl}>
<section class="a4-card is-flush a4-section" aria-labelledby="encryption-keys">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="encryption-keys">{'Keys'|i18n( 'design/admin/encryption' )}</h2>
        <p>{'Secret parts are in the secret store and never shown. A retired key still decrypts what it encrypted.'|i18n( 'design/admin/encryption' )}</p></div>
    {if $keys|count}
    <div class="a4-table-wrap" role="region" aria-labelledby="encryption-keys" tabindex="0">
    <table class="a4-table">
        <thead><tr>
            <th scope="col">{'Key'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Driver'|i18n( 'design/admin/encryption' )}</th>
            <th scope="col">{'Kind'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Owner'|i18n( 'design/admin/encryption' )}</th>
            <th scope="col">{'State'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Made'|i18n( 'design/admin/encryption' )}</th>
            <th scope="col"><span class="a4-sr-only">{'Retire'|i18n( 'design/admin/encryption' )}</span></th>
        </tr></thead>
        <tbody>
        {foreach $keys as $k}
        <tr>
            <td><code class="a4-code">{$k.id|wash}</code>{if $k.label}<br /><span class="a4-meta">{$k.label|wash}</span>{/if}</td>
            <td>{$k.driver|wash} <span class="a4-meta">{$k.algorithm|wash}</span></td>
            <td>{$k.kind|wash}</td>
            <td>{$k.owner|wash}</td>
            <td>{if eq( $k.status, 'active' )}<span class="a4-badge is-ok">{'active'|i18n( 'design/admin/encryption' )}</span>{elseif eq( $k.status, 'retired' )}<span class="a4-badge is-info">{'retired'|i18n( 'design/admin/encryption' )}</span>{else}<span class="a4-badge is-bad">{'revoked'|i18n( 'design/admin/encryption' )}</span>{/if}</td>
            <td>{if $k.created}{$k.created|l10n( 'shortdatetime' )}{/if}</td>
            <td>{if eq( $k.status, 'active' )}
                <details class="a4-confirm">
                    <summary class="a4-btn a4-btn-small">{'Retire'|i18n( 'design/admin/encryption' )}<span class="a4-sr-only"> {$k.id|wash}</span></summary>
                    <div class="a4-fold-body is-warn">
                        <label class="a4-check"><input type="checkbox" name="ConfirmRetire[{$k.id|wash}]" value="1" /> {'Yes, retire %id'|i18n( 'design/admin/encryption',, hash( '%id', $k.id ) )|wash}</label>
                        <button type="submit" class="a4-btn a4-btn-small" name="RetireKeyButton[{$k.id|wash}]" value="1">{'Retire'|i18n( 'design/admin/encryption' )}</button>
                    </div>
                </details>{/if}</td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {else}
    <div class="a4-card-body"><p class="a4-empty">{'No key yet. The site key is made on the first encryption.'|i18n( 'design/admin/encryption' )}</p></div>
    {/if}
</section>
</form>

{if $tables_ok}
<form method="post" action={'encryption/setup'|ezurl} class="a4-form" autocomplete="off">
<section class="a4-card a4-section" aria-labelledby="encryption-generate">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="encryption-generate">{'Make a key'|i18n( 'design/admin/encryption' )}</h2>
        <p>{'Secret: encrypts and decrypts (the site key). Key pair: anyone with the public part encrypts, only this site decrypts. Signing: signatures.'|i18n( 'design/admin/encryption' )}</p></div>
    <div class="a4-card-body a4-grid">
        <div class="a4-field">
            <label class="a4-label" for="key-driver">{'Driver'|i18n( 'design/admin/encryption' )}</label>
            <select class="a4-input" id="key-driver" name="KeyDriver">{foreach $drivers as $d}{if $d.available}<option value="{$d.name|wash}"{if eq( $d.name, $status.default_driver )} selected="selected"{/if}>{$d.name|wash}</option>{/if}{/foreach}</select>
        </div>
        <div class="a4-field">
            <label class="a4-label" for="key-kind">{'Kind'|i18n( 'design/admin/encryption' )}</label>
            <select class="a4-input" id="key-kind" name="KeyKind">
                <option value="secret">{'Secret'|i18n( 'design/admin/encryption' )}</option>
                <option value="box">{'Key pair'|i18n( 'design/admin/encryption' )}</option>
                <option value="sign">{'Signing'|i18n( 'design/admin/encryption' )}</option>
            </select>
        </div>
        <div class="a4-field a4-field-wide">
            <label class="a4-label" for="key-label">{'Label'|i18n( 'design/admin/encryption' )}</label>
            <input class="a4-input" id="key-label" name="KeyLabel" maxlength="120" value="" />
        </div>
    </div>
    <div class="a4-card-foot a4-actions"><button type="submit" class="a4-btn a4-btn-primary" name="GenerateKeyButton" value="1">{'Make the key'|i18n( 'design/admin/encryption' )}</button></div>
</section>
</form>
{/if}

<section class="a4-card is-flush a4-section" aria-labelledby="encryption-attributes">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="encryption-attributes">{'Encrypted class attributes'|i18n( 'design/admin/encryption' )}</h2>
        <p>{'Turned on with the Encrypt checkbox of the class edit. ./console exp:encryption:reencrypt --class-attribute=<id> --apply encrypts the values stored before.'|i18n( 'design/admin/encryption' )|wash}</p></div>
    {if $attributes|count}
    <div class="a4-table-wrap" role="region" aria-labelledby="encryption-attributes" tabindex="0">
    <table class="a4-table">
        <thead><tr><th scope="col">{'Class'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Attribute'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Id'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Search'|i18n( 'design/admin/encryption' )}</th></tr></thead>
        <tbody>
        {foreach $attributes as $a}
        <tr>
            <td>{if $a.class_id}<a href={concat( 'class/view/', $a.class_id )|ezurl}>{$a.class_name|wash}</a>{/if}</td>
            <td>{$a.name|wash} <span class="a4-meta">({$a.identifier|wash})</span></td>
            <td><code class="a4-code">{$a.id|wash}</code></td>
            <td>{if eq( $a.search, 'none' )}{'not indexed'|i18n( 'design/admin/encryption' )}{elseif eq( $a.search, 'blind' )}{'exact match only'|i18n( 'design/admin/encryption' )}{else}{'plain text'|i18n( 'design/admin/encryption' )}{/if}</td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {else}
    <div class="a4-card-body"><p class="a4-empty">{'No class attribute is encrypted yet.'|i18n( 'design/admin/encryption' )}</p></div>
    {/if}
</section>

</div>
