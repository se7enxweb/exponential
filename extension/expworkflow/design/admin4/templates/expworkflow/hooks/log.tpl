{* The delivery log of one webhook. Variables: $hook, $deliveries, $offset, $limit, $has_next. D:add-workflow-webhooks-and-importers/10 *}
{ezcss_require( 'expworkflow.css' )}
<div class="a4-page expwf-list">
<h1 class="context-title">{'Delivery log: %name'|i18n( 'extension/expworkflow',, hash( '%name', $hook.name ) )|wash}</h1>
<p><a class="a4-btn" href={'expworkflow/hooks'|ezurl}>{'Back to the webhooks'|i18n( 'extension/expworkflow' )}</a></p>

{if $deliveries|count()}
<div class="a4-table-wrap">
<table class="a4-table is-compact expwf-table">
<thead><tr>
    <th>{'Time'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Instance'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Event'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Attempt'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Status'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Answer'|i18n( 'extension/expworkflow' )}</th>
</tr></thead>
<tbody>
{foreach $deliveries as $delivery}
<tr>
    <td>{$delivery.created|l10n( 'shortdatetime' )}</td>
    <td>{$delivery.instanceId|int}</td>
    {* A site event delivery names its event, a transition delivery has none. D:add-newsletter-subscriber-webhooks/5 *}
    <td>{if $delivery.event}<code>{$delivery.event|wash}</code>{else}{'Transition'|i18n( 'extension/expworkflow' )}{/if}</td>
    <td>{$delivery.attempt|int}</td>
    <td>{if $delivery.statusCode}{$delivery.statusCode|int}{else}{'no answer'|i18n( 'extension/expworkflow' )}{/if}</td>
    {* Undelivered rows store an English excerpt ("outward delivery off", "suppressed by <reason>"): worded by outcome. D:fix-workflow-editor-usability/11 *}
    <td>{if $delivery.outcome|eq( 'off' )}{'Not sent: outward delivery is switched off.'|i18n( 'extension/expworkflow' )}{elseif $delivery.outcome|eq( 'suppressed' )}{'Not sent: suppressed (%reason).'|i18n( 'extension/expworkflow',, hash( '%reason', $delivery.responseExcerpt|extract( 14 ) ) )|wash}{else}<code>{$delivery.responseExcerpt|wash}</code>{/if}</td>
</tr>
{/foreach}
</tbody>
</table>
</div>
<p>
{if $offset|gt( 0 )}<a class="a4-btn" href={concat( 'expworkflow/hookslog/', $hook.id, '/(offset)/', max( 0, $offset|sub( $limit ) ) )|ezurl}>{'Newer'|i18n( 'extension/expworkflow' )}</a>{/if}
{if $has_next}<a class="a4-btn" href={concat( 'expworkflow/hookslog/', $hook.id, '/(offset)/', $offset|sum( $limit ) )|ezurl}>{'Older'|i18n( 'extension/expworkflow' )}</a>{/if}
</p>
{else}
<p>{'No deliveries yet.'|i18n( 'extension/expworkflow' )}</p>
{/if}
</div>
