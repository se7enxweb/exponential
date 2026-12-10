{* The workflow list. Variables: $rows (expWorkflowListModel::rows()). Actions are buttons with data-expwf-action,
   handled by expworkflow_list.js; the answer and its texts go to #expwf-list-result. D:add-workflow-admin-ui/9 *}
{ezscript_require( array( 'expworkflow_api.js', 'expworkflow_list.js', 'expworkflow_list_boot.js' ) )}
{ezcss_require( 'expworkflow.css' )}
{def $labels = hash(
    'duplicated', 'Workflow duplicated.'|i18n( 'extension/expworkflow' ),
    'archived', 'Workflow archived.'|i18n( 'extension/expworkflow' ),
    'moved', 'Running instances moved.'|i18n( 'extension/expworkflow' ),
    'refused', 'Refused instances:'|i18n( 'extension/expworkflow' ),
    'error', 'The action failed.'|i18n( 'extension/expworkflow' ),
    'identifier_required', 'Enter an identifier for the copy.'|i18n( 'extension/expworkflow' ) )}

<div class="a4-page expwf-list">
<h1 class="context-title">{'Editorial workflows'|i18n( 'extension/expworkflow' )}</h1>

<p><a class="a4-btn a4-btn-primary" href={'expworkflow/edit'|ezurl}><span class="a4-icon a4-bi-plus-lg" aria-hidden="true"></span>{'New workflow'|i18n( 'extension/expworkflow' )}</a>
   <a class="a4-btn" href={'expworkflow/dashboard'|ezurl}><span class="a4-icon a4-bi-collection" aria-hidden="true"></span>{'Editorial dashboard'|i18n( 'extension/expworkflow' )}</a></p>

<div id="expwf-list-result" class="expwf-result" role="status" aria-live="polite"
     data-base="{'/'|ezurl( 'no' )}" data-labels="{json_encode( $labels )|wash}"></div>

{if $rows|count()}
<div class="a4-table-wrap">
<table class="a4-table is-compact expwf-table">
<thead>
<tr>
    <th>{'Workflow'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Published version'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Bindings'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Running instances'|i18n( 'extension/expworkflow' )}</th>
    <th>{'Actions'|i18n( 'extension/expworkflow' )}</th>
</tr>
</thead>
<tbody>
{foreach $rows as $row}
<tr>
    <td><a href={concat( 'expworkflow/edit/', $row.identifier )|ezurl}>{$row.name|wash}</a><br /><code>{$row.identifier|wash}</code></td>
    <td>{if $row.published}v{$row.published}{else}{'none'|i18n( 'extension/expworkflow' )}{/if}</td>
    <td>{if $row.bindings|count()}<ul class="expwf-plain">{foreach $row.bindings as $binding}<li>{$binding|wash}</li>{/foreach}</ul>{else}-{/if}</td>
    <td>{if $row.stages|count()}<ul class="expwf-plain">{foreach $row.stages as $stage}<li>{$stage.name|wash}: {$stage.count|int}</li>{/foreach}</ul>{else}-{/if}</td>
    <td class="expwf-actions"><div class="expwf-actions-row">
        <a class="a4-btn" href={concat( 'expworkflow/edit/', $row.identifier )|ezurl}><span class="a4-icon a4-bi-pencil" aria-hidden="true"></span>{'Edit'|i18n( 'extension/expworkflow' )}</a>
        <details class="expwf-duplicate">
            <summary class="a4-btn"><span class="a4-icon a4-bi-files" aria-hidden="true"></span>{'Duplicate'|i18n( 'extension/expworkflow' )}</summary>
            <div class="expwf-duplicate-body">
                <input type="text" class="a4-input" data-expwf-new-identifier="1" aria-label="{'Identifier of the copy'|i18n( 'extension/expworkflow' )|wash}" placeholder="{'New identifier'|i18n( 'extension/expworkflow' )|wash}" />
                <button type="button" class="a4-btn a4-btn-primary" data-expwf-action="duplicate" data-identifier="{$row.identifier|wash}"><span class="a4-icon a4-bi-check-lg" aria-hidden="true"></span>{'Duplicate'|i18n( 'extension/expworkflow' )}</button>
            </div>
        </details>
        {if $row.published}<button type="button" class="a4-btn" data-expwf-action="archive" data-identifier="{$row.identifier|wash}"><span class="a4-icon a4-bi-archive" aria-hidden="true"></span>{'Archive'|i18n( 'extension/expworkflow' )}</button>{/if}
        {if and( $row.published, $row.older|gt( 0 ) )}<button type="button" class="a4-btn" data-expwf-action="move" data-identifier="{$row.identifier|wash}" data-version="{$row.published|int}"><span class="a4-icon a4-bi-arrow-up-circle" aria-hidden="true"></span>{'Move running instances to v%version'|i18n( 'extension/expworkflow',, hash( '%version', $row.published ) )}</button>{/if}
    </div></td>
</tr>
{/foreach}
</tbody>
</table>
</div>
{else}
<p>{'No workflows yet.'|i18n( 'extension/expworkflow' )}</p>
{/if}
</div>
