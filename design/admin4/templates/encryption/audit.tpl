{* The encryption/audit view: the audit of the encryption system, newest first.
   Variables: rows (created, user_id, siteaccess, operation, result, driver, key_id, context, object_id, count, details),
   total, offset, limit, operation, operations, installed, log_file. *}
<div class="a4-page a4-encryption" id="exp-encryption-audit">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title context-title">{'Encryption audit'|i18n( 'design/admin/encryption' )}</h1>
        <p class="a4-pagehead-sub">{'Keys made, settings changed, values re-encrypted, and a summary of the decryptions of each request. Never a value, a key or an envelope. The same lines are in %file.'|i18n( 'design/admin/encryption',, hash( '%file', $log_file ) )|wash}</p>
    </div>
    <div class="a4-pagehead-actions"><a class="a4-btn" href={'encryption/setup'|ezurl}>{'Encryption'|i18n( 'design/admin/encryption' )}</a></div>
</div>

<nav class="a4-filterbar" aria-label="{'Operation'|i18n( 'design/admin/encryption' )|wash}">
    <a class="a4-tag{if eq( $operation, '' )} is-active{/if}" href={'encryption/audit'|ezurl}{if eq( $operation, '' )} aria-current="page"{/if}>{'All'|i18n( 'design/admin/encryption' )}</a>
    {foreach $operations as $o}
    <a class="a4-tag{if eq( $operation, $o )} is-active{/if}" href={concat( 'encryption/audit/(operation)/', $o )|ezurl}{if eq( $operation, $o )} aria-current="page"{/if}>{$o|wash}</a>
    {/foreach}
</nav>

<section class="a4-card is-flush a4-section" aria-labelledby="encryption-audit-rows">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="encryption-audit-rows">{'%count records'|i18n( 'design/admin/encryption',, hash( '%count', $total ) )|wash}</h2></div>
    {if $installed|not}
    <div class="a4-card-body"><p class="a4-empty">{'The table exp_encryption_audit is missing: ./console exp:upgrade --apply.'|i18n( 'design/admin/encryption' )}</p></div>
    {elseif $rows|count}
    <div class="a4-table-wrap" role="region" aria-labelledby="encryption-audit-rows" tabindex="0">
    <table class="a4-table">
        <thead><tr>
            <th scope="col">{'When'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Operation'|i18n( 'design/admin/encryption' )}</th>
            <th scope="col">{'Result'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'User'|i18n( 'design/admin/encryption' )}</th>
            <th scope="col">{'Key'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Context'|i18n( 'design/admin/encryption' )}</th>
            <th scope="col">{'Values'|i18n( 'design/admin/encryption' )}</th><th scope="col">{'Detail'|i18n( 'design/admin/encryption' )}</th>
        </tr></thead>
        <tbody>
        {foreach $rows as $r}
        <tr>
            <td>{$r.created|l10n( 'shortdatetime' )}</td>
            <td><code class="a4-code">{$r.operation|wash}</code></td>
            <td>{if eq( $r.result, 'ok' )}<span class="a4-badge is-ok">{$r.result|wash}</span>{elseif eq( $r.result, 'partial' )}<span class="a4-badge is-warn">{$r.result|wash}</span>{else}<span class="a4-badge is-bad">{$r.result|wash}</span>{/if}</td>
            <td>{if $r.user_id}<a href={concat( 'content/view/full/', $r.user_id )|ezurl}>{$r.user_id|wash}</a>{/if} <span class="a4-meta">{$r.siteaccess|wash}</span></td>
            <td>{if $r.key_id}<code class="a4-code">{$r.key_id|wash}</code>{/if} <span class="a4-meta">{$r.driver|wash}</span></td>
            <td>{$r.context|wash}{if $r.object_id} <span class="a4-meta">#{$r.object_id|wash}</span>{/if}</td>
            <td>{$r.count|wash}</td>
            <td><span class="a4-meta">{$r.details|wash}</span></td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {include name=navigator uri='design:navigator/google.tpl' page_uri=cond( $operation, concat( 'encryption/audit/(operation)/', $operation ), 'encryption/audit' ) item_count=$total view_parameters=hash( 'offset', $offset ) item_limit=$limit}
    {else}
    <div class="a4-card-body"><p class="a4-empty">{'No record yet.'|i18n( 'design/admin/encryption' )}</p></div>
    {/if}
</section>

</div>
