{* The webhook list. Variables: $rows (hook + last delivery or false). The toggle is a POST button; ezformtoken guards it.
   D:add-workflow-webhooks-and-importers/10 *}
{ezcss_require( 'expworkflow.css' )}
<div class="a4-page expwf-list">
<h1 class="context-title">{'Webhooks'|i18n( 'extension/expworkflow' )}</h1>

<p><a class="a4-btn a4-btn-primary" href={'expworkflow/hooksedit/new'|ezurl}><span class="a4-icon a4-bi-plus-lg" aria-hidden="true"></span>{'New webhook'|i18n( 'extension/expworkflow' )}</a></p>

{if $rows|count()}
<div class="a4-table-wrap">
<table class="a4-table is-compact expwf-table">
<thead><tr>
    <th>{'Name'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Address'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Status'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Last delivery'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Actions'|i18n( 'extension/expworkflow' )}</th>
</tr></thead>
<tbody>
{foreach $rows as $row}
<tr>
    <td><a href={concat( 'expworkflow/hooksedit/', $row.hook.id )|ezurl}>{$row.hook.name|wash}</a></td>
    <td><code>{$row.hook.url|wash}</code></td>
    <td>{if $row.hook.enabled}{'enabled'|i18n( 'extension/expworkflow' )}{else}{'disabled'|i18n( 'extension/expworkflow' )}{/if}</td>
    {* A held-back attempt was never sent: worded by outcome, like the delivery log. D:fix-workflow-security-hardening/6 *}
    <td>{if $row.last}{$row.last.created|l10n( 'shortdatetime' )} - {if $row.last.outcome|eq( 'off' )}{'Not sent: outward delivery is switched off.'|i18n( 'extension/expworkflow' )}{elseif $row.last.outcome|eq( 'suppressed' )}{'Not sent: suppressed (%reason).'|i18n( 'extension/expworkflow',, hash( '%reason', $row.last.responseExcerpt|extract( 14 ) ) )|wash}{elseif $row.last.statusCode}{$row.last.statusCode|int}{else}{'no answer'|i18n( 'extension/expworkflow' )}{/if}{else}-{/if}</td>
    <td class="expwf-actions">
        <a class="a4-btn" href={concat( 'expworkflow/hooksedit/', $row.hook.id )|ezurl}>{'Edit'|i18n( 'extension/expworkflow' )}</a>
        <a class="a4-btn" href={concat( 'expworkflow/hookslog/', $row.hook.id )|ezurl}>{'Delivery log'|i18n( 'extension/expworkflow' )}</a>
        <form method="post" action={'expworkflow/hooks'|ezurl}>
            <input type="hidden" name="HookId" value="{$row.hook.id|int}" />
            <input class="a4-btn" type="submit" name="ToggleHookButton" value="{if $row.hook.enabled}{'Disable'|i18n( 'extension/expworkflow' )|wash}{else}{'Enable'|i18n( 'extension/expworkflow' )|wash}{/if}" />
        </form>
    </td>
</tr>
{/foreach}
</tbody>
</table>
</div>
{else}
<p>{'No webhooks yet.'|i18n( 'extension/expworkflow' )}</p>
{/if}
</div>
