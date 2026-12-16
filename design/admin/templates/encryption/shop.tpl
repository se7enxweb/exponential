{* The encryption/shop view: the shop encryption of each shop siteaccess.
   Variables: rows (name, settings: enabled, fields, search, mail, retention, key), selected, settings, fields,
   field_columns, keys, messages, needs_password. *}
<div class="a4-page a4-encryption" id="exp-encryption-shop">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title context-title">{'Shop encryption'|i18n( 'design/admin/encryption' )}</h1>
        <p class="a4-pagehead-sub">{'The personal data of the orders of a shop siteaccess stored encrypted under its own key. Off by default; one switch per siteaccess.'|i18n( 'design/admin/encryption' )}</p>
    </div>
    <div class="a4-pagehead-actions"><a class="a4-btn" href={'encryption/setup'|ezurl}>{'Encryption'|i18n( 'design/admin/encryption' )}</a></div>
</div>

{foreach $messages as $m}
<div class="a4-notice is-{if eq( $m.kind, 'ok' )}ok{elseif eq( $m.kind, 'warn' )}warn{else}bad{/if}" role="{if eq( $m.kind, 'bad' )}alert{else}status{/if}"><p>{$m.text|wash}</p></div>
{/foreach}

<section class="a4-card is-flush a4-section" aria-labelledby="shop-siteaccesses">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="shop-siteaccesses">{'Siteaccesses'|i18n( 'design/admin/encryption' )}</h2></div>
    <div class="a4-table-wrap" role="region" aria-labelledby="shop-siteaccesses" tabindex="0">
    <table class="a4-table">
        <thead><tr><th scope="col">{'Siteaccess'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'State'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Search'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Order mails'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Retention'|i18n( 'design/admin/encryption' )}</th></tr></thead>
        <tbody>
        {foreach $rows as $r}
        <tr>
            <td><a href={concat( 'encryption/shop/(siteaccess)/', $r.name )|ezurl}{if eq( $r.name, $selected )} aria-current="page"{/if}><code class="a4-code">{$r.name|wash}</code></a></td>
            <td>{if $r.settings.enabled}<span class="a4-badge is-ok">{'on'|i18n( 'design/admin/encryption' )}</span>{else}<span class="a4-badge is-info">{'off'|i18n( 'design/admin/encryption' )}</span>{/if}</td>
            <td>{if eq( $r.settings.search, 'blind' )}{'exact match only'|i18n( 'design/admin/encryption' )}{else}{'not indexed'|i18n( 'design/admin/encryption' )}{/if}</td>
            <td>{if eq( $r.settings.mail, 'plain' )}{'as rendered'|i18n( 'design/admin/encryption' )}{else}{'encrypted or notice'|i18n( 'design/admin/encryption' )}{/if}</td>
            <td>{if $r.settings.retention}{'%days days'|i18n( 'design/admin/encryption',, hash( '%days', $r.settings.retention ) )|wash}{else}{'kept'|i18n( 'design/admin/encryption' )}{/if}</td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
</section>

{if $selected}
<form method="post" action={concat( 'encryption/shop/(siteaccess)/', $selected )|ezurl} class="a4-form" autocomplete="off">
<section class="a4-card a4-section" aria-labelledby="shop-edit">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="shop-edit">{'Shop encryption of %siteaccess'|i18n( 'design/admin/encryption',, hash( '%siteaccess', $selected ) )|wash}</h2>
        <p>{'Switching on encrypts the existing orders too, in the background when the job queue runs. Payment gateways and order mails get the order before it is stored.'|i18n( 'design/admin/encryption' )}</p></div>
    <div class="a4-card-body a4-stack">
        <label class="a4-check"><input type="checkbox" name="ShopEncryptionEnabled" value="1"{if $settings.enabled} checked="checked"{/if} /> {'Encrypt the orders of this siteaccess'|i18n( 'design/admin/encryption' )}</label>
        <fieldset class="a4-fieldset">
            <legend>{'Fields'|i18n( 'design/admin/encryption' )}</legend>
            {foreach $fields as $f}
            <label class="a4-check"><input type="checkbox" name="ShopEncryptionFields[]" value="{$f|wash}"{if $settings.fields|contains( $field_columns[$f] )} checked="checked"{/if} /> {if eq( $f, 'account' )}{'Account data: name, e-mail, addresses, phone, company, VAT id'|i18n( 'design/admin/encryption' )}{else}{'Extra data of the account handler'|i18n( 'design/admin/encryption' )}{/if}</label>
            {/foreach}
            <label class="a4-check"><input type="checkbox" name="ShopEncryptionFields[]" value="item_options"{if $settings.extras|contains( 'item_options' )} checked="checked"{/if} /> {'Option texts of basket and order items (e.g. an engraving)'|i18n( 'design/admin/encryption' )}</label>
        </fieldset>
        <div class="a4-grid">
            <div class="a4-field">
                <label class="a4-label" for="shop-search">{'E-mail search'|i18n( 'design/admin/encryption' )}</label>
                <select class="a4-input" id="shop-search" name="ShopEncryptionSearch">
                    <option value="blind"{if eq( $settings.search, 'blind' )} selected="selected"{/if}>{'Exact match only (customer list and lookups keep working)'|i18n( 'design/admin/encryption' )}</option>
                    <option value="none"{if eq( $settings.search, 'none' )} selected="selected"{/if}>{'Not kept'|i18n( 'design/admin/encryption' )}</option>
                </select>
            </div>
            <div class="a4-field">
                <label class="a4-label" for="shop-mail">{'Order mails to receivers without a key'|i18n( 'design/admin/encryption' )}</label>
                <select class="a4-input" id="shop-mail" name="ShopEncryptionMail">
                    <option value="notice"{if eq( $settings.mail, 'notice' )} selected="selected"{/if}>{'A notice with a link'|i18n( 'design/admin/encryption' )}</option>
                    <option value="plain"{if eq( $settings.mail, 'plain' )} selected="selected"{/if}>{'As rendered'|i18n( 'design/admin/encryption' )}</option>
                </select>
            </div>
            <div class="a4-field">
                <label class="a4-label" for="shop-retention">{'Remove personal data after (days, 0: keep)'|i18n( 'design/admin/encryption' )}</label>
                <input class="a4-input" id="shop-retention" name="ShopEncryptionRetention" type="number" min="0" value="{$settings.retention|wash}" />
            </div>
            <div class="a4-field">
                <label class="a4-label" for="shop-key">{'Key'|i18n( 'design/admin/encryption' )}</label>
                <select class="a4-input" id="shop-key" name="ShopEncryptionKey">
                    <option value="">{'The siteaccess’s own key (made on first use)'|i18n( 'design/admin/encryption' )}</option>
                    {foreach $keys as $k}<option value="{$k.id|wash}"{if eq( $k.id, $settings.key )} selected="selected"{/if}>{$k.id|wash} ({$k.owner|wash})</option>{/foreach}
                </select>
            </div>
        </div>
        {if $settings.enabled}
        <label class="a4-check"><input type="checkbox" name="ConfirmDisable" value="1" /> {'If I switch it off: yes, decrypt the stored orders of this siteaccess'|i18n( 'design/admin/encryption' )}</label>
        {/if}
        {if $needs_password}
        <div class="a4-field">
            <label class="a4-label" for="shop-password">{'Your password (verify it’s you)'|i18n( 'design/admin/encryption' )}</label>
            <input class="a4-input" id="shop-password" name="ConfirmPassword" type="password" autocomplete="current-password" required="required" />
        </div>
        {/if}
    </div>
    <div class="a4-card-foot a4-actions"><button type="submit" class="a4-btn a4-btn-primary" name="SaveShopEncryptionButton" value="1">{'Save'|i18n( 'design/admin/encryption' )}</button></div>
</section>
</form>
{/if}

</div>
