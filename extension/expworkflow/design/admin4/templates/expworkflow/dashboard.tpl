{* The editorial dashboard as a board: one board per workflow, a column per stage, a card per instance. Variables:
   $boards, $filters, $workflows (expWorkflowDashboardBoard). The buttons are data-expwf-action="fire" and run through
   expworkflow_tab.js, as does the cancel button (data-expwf-action="cancel", in-page confirmation, $card.canCancel:
   expworkflow/cancel or the author of the unpublished version); expworkflow_board.js adds collapsible columns, the
   scroll hint and drag and drop (a drop clicks the one button whose transition leads to the column). No inline script or style. *}
{ezscript_require( array( 'expworkflow_api.js', 'expworkflow_tab.js', 'expworkflow_tab_boot.js', 'expworkflow_board.js', 'expworkflow_board_boot.js' ) )}
{ezcss_require( 'expworkflow.css' )}
{def $labels = hash(
    'done_fire', 'Transition fired.'|i18n( 'extension/expworkflow/editor' ),
    'error', 'The action failed.'|i18n( 'extension/expworkflow/editor' ),
    'done_cancel', 'Workflow cancelled.'|i18n( 'extension/expworkflow/editor' ),
    'cancel_confirm', 'Cancel this workflow? The version becomes a draft again.'|i18n( 'extension/expworkflow/editor' ),
    'cancel_comment', 'Comment'|i18n( 'extension/expworkflow/editor' ),
    'cancel_yes', 'Cancel workflow'|i18n( 'extension/expworkflow/editor' ),
    'cancel_no', 'Keep running'|i18n( 'extension/expworkflow/editor' ),
    'reload', 'Reload'|i18n( 'extension/expworkflow/editor' ),
    'error_http', 'The server answered with HTTP %s.'|i18n( 'extension/expworkflow/editor' ),
    'error_invalid_answer', 'The server answer could not be read.'|i18n( 'extension/expworkflow/editor' ),
    'error_network', 'The server could not be reached.'|i18n( 'extension/expworkflow/editor' ) )
     $board_labels = hash(
    'drop_none', 'No transition you may fire leads to this stage.'|i18n( 'extension/expworkflow' ),
    'drop_many', 'Several transitions lead to this stage: use the buttons on the card.'|i18n( 'extension/expworkflow' ),
    'drop_comment', 'This transition needs a comment: fire it from the Workflow tab.'|i18n( 'extension/expworkflow' ),
    'drop_busy', 'This card is being processed; wait for the answer.'|i18n( 'extension/expworkflow' ),
    'collapse', 'Collapse column'|i18n( 'extension/expworkflow' ),
    'expand', 'Expand column'|i18n( 'extension/expworkflow' ) )
     $filtered = or( $filters.workflow|ne( '' ), $filters.class|ne( '' ), $filters.subtree|ne( '' ), $filters.language|ne( '' ), $filters.mine, $filters.overdue )}

<div class="a4-page a4-stack expwf-dashboard expwf-tab" data-base="{'/'|ezurl( 'no' )}" data-board-labels="{json_encode( $board_labels )|wash}">
<h1 class="context-title">{'Editorial dashboard'|i18n( 'extension/expworkflow' )}</h1>

<div class="expwf-result" id="expwf-tab-result" role="status" aria-live="polite" data-labels="{json_encode( $labels )|wash}"></div>

<form class="expwf-filters" method="get" action={'expworkflow/dashboard'|ezurl} role="search">
    <span class="a4-icon a4-bi-search expwf-filters-icon" aria-hidden="true"></span>
    <label class="a4-sr-only" for="expwf-f-workflow">{'Workflow'|i18n( 'extension/expworkflow' )}</label>
    <input type="text" class="a4-input expwf-filter" id="expwf-f-workflow" name="workflow" value="{$filters.workflow|wash}" list="expwf-f-workflows" placeholder="{'Workflow'|i18n( 'extension/expworkflow' )|wash}" />
    <datalist id="expwf-f-workflows">{foreach $workflows as $workflow}<option value="{$workflow.identifier|wash}">{$workflow.name|wash}</option>{/foreach}</datalist>
    <label class="a4-sr-only" for="expwf-f-class">{'Class'|i18n( 'extension/expworkflow' )}</label>
    <input type="text" class="a4-input expwf-filter" id="expwf-f-class" name="class" value="{$filters.class|wash}" placeholder="{'Class'|i18n( 'extension/expworkflow' )|wash}" />
    <label class="a4-sr-only" for="expwf-f-subtree">{'Subtree'|i18n( 'extension/expworkflow' )}</label>
    <input type="text" class="a4-input expwf-filter" id="expwf-f-subtree" name="subtree" value="{$filters.subtree|wash}" placeholder="{'Subtree'|i18n( 'extension/expworkflow' )|wash} /1/2/" />
    <label class="a4-sr-only" for="expwf-f-language">{'Language'|i18n( 'extension/expworkflow' )}</label>
    <input type="text" class="a4-input expwf-filter expwf-filter-short" id="expwf-f-language" name="language" value="{$filters.language|wash}" placeholder="eng-GB" />
    <label class="expwf-check expwf-chip-toggle"><input type="checkbox" name="mine" value="1"{if $filters.mine} checked="checked"{/if} /> <span class="a4-icon a4-bi-person" aria-hidden="true"></span>{'Assigned to me'|i18n( 'extension/expworkflow' )}</label>
    <label class="expwf-check expwf-chip-toggle"><input type="checkbox" name="overdue" value="1"{if $filters.overdue} checked="checked"{/if} /> <span class="a4-icon a4-bi-exclamation-triangle" aria-hidden="true"></span>{'Overdue'|i18n( 'extension/expworkflow' )}</label>
    <button type="submit" class="a4-btn a4-btn-primary a4-btn-small"><span class="a4-icon a4-bi-search" aria-hidden="true"></span>{'Filter'|i18n( 'extension/expworkflow' )}</button>
    {if $filtered}<a class="a4-btn a4-btn-small a4-btn-ghost" href={'expworkflow/dashboard'|ezurl}><span class="a4-icon a4-bi-x-lg" aria-hidden="true"></span>{'Reset filters'|i18n( 'extension/expworkflow' )}</a>{/if}
</form>

{if $boards|count()|eq( 0 )}
<p class="a4-meta">{'No workflows to show.'|i18n( 'extension/expworkflow' )}</p>
{/if}

{foreach $boards as $board}
<section class="expwf-board" data-expwf-board="{$board.identifier|wash}" aria-labelledby="expwf-board-{$board.identifier|wash}">
<header class="expwf-board-head">
    <h2 class="a4-h2 expwf-board-title" id="expwf-board-{$board.identifier|wash}"><span class="a4-icon a4-bi-diagram-3" aria-hidden="true"></span>{$board.name|wash}</h2>
    <code class="expwf-board-id">{$board.identifier|wash}</code>
    <span class="expwf-count" title="{'Cards on this board'|i18n( 'extension/expworkflow' )|wash}"><span class="a4-sr-only">{'Cards on this board'|i18n( 'extension/expworkflow' )} </span>{$board.total|int}</span>
    <span class="expwf-board-hint"><span class="a4-icon a4-bi-grip-vertical" aria-hidden="true"></span>{'Drag a card to another stage or use its buttons.'|i18n( 'extension/expworkflow' )}</span>
    <span class="expwf-scroll-hint" hidden="hidden"><span class="a4-icon a4-bi-chevron-right" aria-hidden="true"></span>{'Scroll sideways to see all stages.'|i18n( 'extension/expworkflow' )}</span>
</header>
<div class="expwf-board-frame">
<div class="expwf-columns" tabindex="0" role="group" aria-labelledby="expwf-board-{$board.identifier|wash}">
{foreach $board.columns as $column}
    <div class="expwf-column expwf-kind-{$column.kind|wash}{if $column.swatch|ge( 0 )} expwf-stage-{$column.swatch|int}{/if}" data-stage="{$column.stage|wash}">
        <div class="expwf-column-head">
            <span class="expwf-dot expwf-dot-{$column.kind|wash}{if $column.swatch|ge( 0 )} expwf-swatch-{$column.swatch|int}{/if}" aria-hidden="true"></span>
            <h3 class="expwf-column-name">{$column.name|wash}</h3>
            <span class="expwf-count" title="{'Cards in this stage'|i18n( 'extension/expworkflow' )|wash}"><span class="a4-sr-only">{'Cards in this stage'|i18n( 'extension/expworkflow' )} </span>{$column.total|int}</span>
            <button type="button" class="a4-btn a4-btn-small a4-btn-ghost expwf-collapse" data-expwf-collapse="1" aria-expanded="true" aria-controls="expwf-col-{$board.identifier|wash}-{$column.stage|wash}" title="{'Collapse column'|i18n( 'extension/expworkflow' )|wash}"><span class="a4-icon a4-bi-arrows-collapse-vertical" aria-hidden="true"></span><span class="a4-sr-only">{'Collapse column'|i18n( 'extension/expworkflow' )}</span></button>
        </div>
        <div class="expwf-column-body" id="expwf-col-{$board.identifier|wash}-{$column.stage|wash}">
        {if $column.cards|count()}
        <ul class="expwf-cards">
        {foreach $column.cards as $card}
        <li class="expwf-card{if $card.overdue} expwf-overdue{/if}" data-expwf-card="{$card.uuid|wash}" data-stage="{$card.stage|wash}"{if $card.moves|count()} draggable="true" data-expwf-moves="{json_encode( $card.moves )|wash}"{/if}>
            <div class="expwf-card-head">
                <span class="expwf-card-ref">#{$card.object_id|int}</span>
                <span class="a4-badge expwf-card-class"><span class="a4-icon a4-bi-tag" aria-hidden="true"></span><span class="a4-sr-only">{'Class'|i18n( 'extension/expworkflow' )}: </span>{$card.class|wash}</span>
                {if $card.avatars|count()}
                <span class="expwf-avatars"><span class="a4-sr-only">{'Assignees'|i18n( 'extension/expworkflow' )}: {foreach $card.assignees as $assignee}{$assignee|wash}{delimiter}, {/delimiter}{/foreach}</span>
                    {foreach $card.avatars as $avatar max 3}<span class="expwf-avatar" title="{$avatar.name|wash}" aria-hidden="true">{$avatar.initials|wash}</span>{/foreach}
                    {if $card.avatars|count()|gt( 3 )}<span class="expwf-avatar expwf-avatar-more" aria-hidden="true">+{sub( $card.avatars|count(), 3 )}</span>{/if}
                </span>
                {/if}
            </div>
            <p class="expwf-card-name">{if $card.node_id}<a href={concat( 'content/view/full/', $card.node_id )|ezurl}>{$card.name|wash}</a>{elseif $card.object_id}<a href={concat( 'content/versionview/', $card.object_id, '/', $card.version, '/', $card.language )|ezurl}>{$card.name|wash}</a>{else}{$card.name|wash}{/if}</p>
            {if $card.operationText}<p class="a4-meta expwf-card-operation">{$card.operationText|wash}</p>{/if}
            <ul class="expwf-card-meta">
                {if $card.author}<li title="{'Author'|i18n( 'extension/expworkflow' )|wash}"><span class="a4-icon a4-bi-pencil" aria-hidden="true"></span><span class="a4-sr-only">{'Author'|i18n( 'extension/expworkflow' )}: </span>{$card.author|wash}</li>{/if}
                <li title="{'Time in stage'|i18n( 'extension/expworkflow' )|wash}"><span class="a4-icon a4-bi-hourglass-split" aria-hidden="true"></span><span class="a4-sr-only">{'Time in stage'|i18n( 'extension/expworkflow' )}: </span>
                    {if $card.inStage.days|gt( 0 )}{'%days d %hours h'|i18n( 'extension/expworkflow',, hash( '%days', $card.inStage.days, '%hours', $card.inStage.hours ) )}
                    {elseif $card.inStage.hours|gt( 0 )}{'%hours h %minutes min'|i18n( 'extension/expworkflow',, hash( '%hours', $card.inStage.hours, '%minutes', $card.inStage.minutes ) )}
                    {else}{'%minutes min'|i18n( 'extension/expworkflow',, hash( '%minutes', $card.inStage.minutes ) )}{/if}</li>
                {if $card.nextDue}<li class="expwf-due{if $card.overdue} expwf-overdue-text{/if}" title="{'Next timer'|i18n( 'extension/expworkflow' )|wash}"><span class="a4-icon {if $card.overdue}a4-bi-exclamation-triangle{else}a4-bi-clock{/if}" aria-hidden="true"></span><span class="a4-sr-only">{if $card.overdue}{'Overdue'|i18n( 'extension/expworkflow' )}, {/if}{'Next timer'|i18n( 'extension/expworkflow' )}: </span>{$card.nextDue|l10n( 'shortdatetime' )}</li>{/if}
                {foreach $card.votes as $vote}<li title="{'Votes'|i18n( 'extension/expworkflow' )|wash}: {$vote.name|wash}"><span class="a4-icon a4-bi-people" aria-hidden="true"></span><span class="a4-sr-only">{'Votes'|i18n( 'extension/expworkflow' )} {$vote.name|wash}: </span><span class="expwf-votes">{$vote.votes|int}/{$vote.needed|int}</span></li>{/foreach}
                {if $card.comments|gt( 0 )}<li title="{'Comments'|i18n( 'extension/expworkflow' )|wash}"><span class="a4-icon a4-bi-chat-left-dots" aria-hidden="true"></span><span class="a4-sr-only">{'Comments'|i18n( 'extension/expworkflow' )}: </span>{$card.comments|int}</li>{/if}
            </ul>
            <div class="expwf-card-actions">
            {foreach $card.transitions as $transition}
                {if $transition.needsComment}{else}<button type="button" class="a4-btn a4-btn-small" data-expwf-action="fire" data-instance="{$card.uuid|wash}" data-transition="{$transition.id|wash}" data-to="{$transition.to|wash}" data-comment-mode="none" data-stage="{$card.stage|wash}" data-modified="{$card.modified|int}"{if $transition.voted} disabled="disabled" title="{'You have already voted for this transition.'|i18n( 'extension/expworkflow/error' )|wash}"{/if}><span class="a4-icon {if $transition.voted}a4-bi-check-lg{else}a4-bi-chevron-right{/if}" aria-hidden="true"></span>{$transition.name|wash}</button>{/if}
            {/foreach}
            {if $card.node_id}<a class="a4-btn a4-btn-small a4-btn-ghost expwf-card-tab" href={concat( 'content/view/full/', $card.node_id )|ezurl} title="{'Open workflow tab'|i18n( 'extension/expworkflow' )|wash}"><span class="a4-icon a4-bi-diagram-2" aria-hidden="true"></span><span class="a4-sr-only">{'Open workflow tab'|i18n( 'extension/expworkflow' )}</span></a>{/if}
            </div>
            {if $card.canCancel}
            <div class="expwf-cancel expwf-card-cancel">
                <button type="button" class="a4-btn a4-btn-small a4-btn-ghost" data-expwf-action="cancel" data-instance="{$card.uuid|wash}" title="{'Cancel workflow'|i18n( 'extension/expworkflow/editor' )|wash}"><span class="a4-icon a4-bi-x-circle-fill" aria-hidden="true"></span>{'Cancel workflow'|i18n( 'extension/expworkflow/editor' )}</button>
            </div>
            {/if}
        </li>
        {/foreach}
        </ul>
        {else}
        <p class="expwf-column-empty">{'No contents in this stage.'|i18n( 'extension/expworkflow' )}</p>
        {/if}
        {if $column.pages|gt( 1 )}
        <p class="expwf-paging">
            {if $column.prev|ne( '' )}<a class="a4-btn a4-btn-small" href="{concat( 'expworkflow/dashboard'|ezurl( 'no' ), '?', $column.prev )|wash}"><span class="a4-icon a4-bi-chevron-right expwf-flip" aria-hidden="true"></span>{'Previous page'|i18n( 'extension/expworkflow' )}</a>{/if}
            <span class="a4-meta">{$column.page|int}/{$column.pages|int}</span>
            {if $column.next|ne( '' )}<a class="a4-btn a4-btn-small" href="{concat( 'expworkflow/dashboard'|ezurl( 'no' ), '?', $column.next )|wash}">{'Next page'|i18n( 'extension/expworkflow' )}<span class="a4-icon a4-bi-chevron-right" aria-hidden="true"></span></a>{/if}
        </p>
        {/if}
        </div>
    </div>
{/foreach}
</div>
</div>
</section>
{/foreach}
</div>
