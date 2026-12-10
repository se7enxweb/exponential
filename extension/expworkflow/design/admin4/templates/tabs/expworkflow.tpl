{* The Workflow tab. Variable: $node. Order: running instances, drafts, then one collapsed group of ended runs (D:fix-workflow-browser-findings/7). Transitions and Start are buttons with data-expwf-* attributes and a comment
   field; the tab script posts them to expworkflow::fire and ::start. Cancel (per instance: expworkflow/cancel or the author of the
   unpublished version, D:fix-workflow-security-hardening/4) asks in the
   page for a confirmation and a comment, then posts to expworkflow::cancel. No inline script or style. D:add-workflow-admin-ui/7 *}
{ezscript_require( array( 'vendor/x6/x6.min.js', 'expworkflow_convert.js', 'expworkflow_api.js', 'expworkflow_canvas.js', 'expworkflow_tab.js', 'expworkflow_tab_boot.js' ) )}
{ezcss_require( array( 'vendor/x6/x6.css', 'expworkflow.css' ) )}
{def $labels = hash(
    'done_fire', 'Transition fired.'|i18n( 'extension/expworkflow/editor' ),
    'done_start', 'Workflow started.'|i18n( 'extension/expworkflow/editor' ),
    'done_reviewers', 'Reviewers chosen.'|i18n( 'extension/expworkflow/editor' ),
    'done_comment', 'Comment added.'|i18n( 'extension/expworkflow/editor' ),
    'comment_empty', 'The comment is empty.'|i18n( 'extension/expworkflow/editor' ),
    'error', 'The action failed.'|i18n( 'extension/expworkflow/editor' ),
    'comment_required', 'This transition needs a comment.'|i18n( 'extension/expworkflow/editor' ),
    'done_cancel', 'Workflow cancelled.'|i18n( 'extension/expworkflow/editor' ),
    'cancel_confirm', 'Cancel this workflow? The version becomes a draft again.'|i18n( 'extension/expworkflow/editor' ),
    'cancel_comment', 'Comment'|i18n( 'extension/expworkflow/editor' ),
    'cancel_yes', 'Cancel workflow'|i18n( 'extension/expworkflow/editor' ),
    'cancel_no', 'Keep running'|i18n( 'extension/expworkflow/editor' ),
    'reload', 'Reload'|i18n( 'extension/expworkflow/editor' ),
    'reviewers_too_few', 'Choose at least %s reviewers.'|i18n( 'extension/expworkflow/editor' ),
    'reviewers_too_many', 'Choose at most %s reviewers.'|i18n( 'extension/expworkflow/editor' ),
    'reviewers_invalid', 'Not a user ID: %s. Enter user IDs separated by commas.'|i18n( 'extension/expworkflow/editor' ),
    'error_http', 'The server answered with HTTP %s.'|i18n( 'extension/expworkflow/editor' ),
    'error_invalid_answer', 'The server answer could not be read.'|i18n( 'extension/expworkflow/editor' ),
    'error_network', 'The server could not be reached.'|i18n( 'extension/expworkflow/editor' ) )}
{def $tab_data = fetch( 'expworkflow', 'content_tab', hash( 'object_id', $node.contentobject_id ) )}
<div class="a4-page a4-stack expwf-tab" data-expwf-tab="1" data-object="{$node.contentobject_id|int}" data-base="{'/'|ezurl( 'no' )}">
<div class="expwf-result" id="expwf-tab-result" role="status" aria-live="polite" data-labels="{json_encode( $labels )|wash}"></div>

{if and( $tab_data.instances|count()|eq( 0 ), $tab_data.drafts|count()|eq( 0 ), $tab_data.ended|count()|eq( 0 ) )}
    <p class="a4-meta">{'No workflow is running for this content.'|i18n( 'extension/expworkflow/editor' )}</p>
{/if}

{foreach $tab_data.instances as $instance}
<div class="a4-card expwf-instance" data-expwf-instance="{$instance.uuid|wash}" data-stage="{$instance.stage|wash}">
    <div class="a4-card-head">
        <h3 class="a4-h3">{'Version %version'|i18n( 'extension/expworkflow/editor',, hash( '%version', $instance.version ) )}</h3>
        <span class="a4-tag">{$instance.workflowName|wash} (v{$instance.defVersion|int})</span>
    </div>
    {if $instance.operationText}<p class="expwf-operation"><strong>{$instance.operationText|wash}</strong></p>{/if}
    <p>{'Current stage:'|i18n( 'extension/expworkflow/editor' )} <strong class="expwf-current">{$instance.stageName|wash}</strong></p>
    {if $instance.editLine}<p class="a4-meta expwf-edit-line">{$instance.editLine|wash}</p>{/if}
    {if $instance.stageDescription}<p class="a4-meta expwf-stage-description">{$instance.stageDescription|wash}</p>{/if}

    <div class="expwf-minigraph-box"><div class="expwf-minigraph" data-definition="{json_encode( $instance.definition )|wash}"></div></div>

    {if $instance.round}
    <div class="expwf-round">
        <p class="a4-meta">{'Translations:'|i18n( 'extension/expworkflow/editor' )}</p>
        <ul class="expwf-plain">
        {foreach $instance.round as $part}
            <li data-language="{$part.language|wash}">{$part.language|wash}: {if $part.state|eq( 'finished' )}{'finished'|i18n( 'extension/expworkflow/editor' )}{elseif $part.state|eq( 'running' )}{'in progress in "%stage"'|i18n( 'extension/expworkflow/editor',, hash( '%stage', $part.stageName ) )|wash}{else}{'not started'|i18n( 'extension/expworkflow/editor' )}{/if}</li>
        {/foreach}
        </ul>
    </div>
    {/if}
    {if $instance.parent}
    <p class="a4-meta expwf-parent">{'Part of the translation round of version %version in "%stage".'|i18n( 'extension/expworkflow/editor',, hash( '%version', $instance.parent.version, '%stage', $instance.parent.stageName ) )|wash}</p>
    {/if}

    {if $instance.jobUrl}
    <p class="a4-meta">{'Waiting for a job:'|i18n( 'extension/expworkflow/editor' )} <a href={$instance.jobUrl|ezurl}>{$instance.waitJob|wash}</a></p>
    {elseif $instance.waitJob}
    <p class="a4-meta">{'Waiting for a job.'|i18n( 'extension/expworkflow/editor' )}</p>
    {/if}

    {foreach $instance.waitsFor as $wait}
    {if $wait.kind|eq( 'condition' )}
    <p class="a4-meta expwf-waits-for">{$wait.text|wash}</p>
    {else}
    <p class="a4-meta expwf-waits-for">{'Moves on when the object gets the state %state.'|i18n( 'extension/expworkflow/editor',, hash( '%state', $wait.text ) )|wash}</p>
    {/if}
    {/foreach}

    {foreach $instance.callbacks as $callback}
    <p class="a4-meta expwf-waits-for">{'Waiting for the external system "%hook" (accepted until %time).'|i18n( 'extension/expworkflow/editor',, hash( '%hook', $callback.hook, '%time', $callback.expiresAt|l10n( 'shortdatetime' ) ) )|wash}</p>
    {/foreach}

    {if $instance.timers|count()}
    <h4 class="a4-h4">{'Pending timers'|i18n( 'extension/expworkflow/editor' )}</h4>
    <ul class="expwf-plain">
    {foreach $instance.timers as $timer}<li>{$timer.transitionName|wash}{if $timer.kindText} ({$timer.kindText|wash}){/if}: {$timer.due|l10n( 'shortdatetime' )}</li>{/foreach}
    </ul>
    {/if}

    {if $instance.transitions|count()}
    <div class="expwf-transitions">
        <label class="a4-label" for="expwf-comment-{$instance.uuid|wash}">{'Comment'|i18n( 'extension/expworkflow/editor' )}</label>
        <input type="text" class="a4-input" id="expwf-comment-{$instance.uuid|wash}" data-expwf-comment="1" />
        {foreach $instance.transitions as $transition}
        <button type="button" class="a4-btn" data-expwf-action="fire" data-instance="{$instance.uuid|wash}" data-transition="{$transition.id|wash}" data-comment-mode="{$transition.comment|wash}" data-stage="{$instance.stage|wash}" data-modified="{$instance.modified|int}"{if $transition.ownVote} disabled="disabled" title="{'You have already voted for this transition.'|i18n( 'extension/expworkflow/error' )|wash}"{/if}>{$transition.name|wash}{if $transition.needed|gt( 0 )} <span class="expwf-votes">{$transition.votes|int}/{$transition.needed|int}{if $transition.ownVote} &#10003;{/if}</span>{/if}</button>
        {/foreach}
    </div>
    {/if}

    {if $instance.canComment}
    <div class="expwf-comment">
        <label class="a4-label" for="expwf-newcomment-{$instance.uuid|wash}">{'Comment'|i18n( 'extension/expworkflow/editor' )}</label>
        <input type="text" class="a4-input" id="expwf-newcomment-{$instance.uuid|wash}" data-expwf-newcomment="1" />
        <button type="button" class="a4-btn" data-expwf-action="comment" data-instance="{$instance.uuid|wash}" data-stage="{$instance.stage|wash}">{'Add comment'|i18n( 'extension/expworkflow/editor' )}</button>
    </div>
    {/if}

    {if $instance.reviewerEdit}
    <form class="expwf-reviewer-edit" method="post" action={concat( 'expworkflow/revieweredit/', $instance.uuid )|ezurl}>
        <input class="a4-btn" type="submit" name="ReviewerEditButton" value="{'Edit this version'|i18n( 'extension/expworkflow/editor' )}" />
    </form>
    {/if}

    {if $instance.reviewerChoice}
    <div class="expwf-reviewers">
        {if $instance.reviewerChoice.candidates}
        <div class="a4-label" id="expwf-reviewers-label-{$instance.uuid|wash}">{if $instance.reviewerChoice.max|gt( 0 )}{'Reviewers (tick at least %min, at most %max)'|i18n( 'extension/expworkflow/editor',, hash( '%min', $instance.reviewerChoice.min, '%max', $instance.reviewerChoice.max ) )}{else}{'Reviewers (tick at least %min)'|i18n( 'extension/expworkflow/editor',, hash( '%min', $instance.reviewerChoice.min ) )}{/if}</div>
        <div class="expwf-reviewer-group" role="group" aria-labelledby="expwf-reviewers-label-{$instance.uuid|wash}" data-expwf-reviewer-group="1" data-min="{$instance.reviewerChoice.min|int}" data-max="{$instance.reviewerChoice.max|int}">
            {foreach $instance.reviewerChoice.candidates as $candidate}
            <label class="expwf-reviewer-option"><input type="checkbox" data-expwf-reviewer="{$candidate.id|int}"{if $instance.reviewerChoice.chosen|contains( $candidate.id )} checked="checked"{/if} /> {$candidate.name|wash}</label>
            {/foreach}
        </div>
        {else}
        <label class="a4-label" for="expwf-reviewers-{$instance.uuid|wash}">{'Reviewers (user ids, comma separated; at least %min)'|i18n( 'extension/expworkflow/editor',, hash( '%min', $instance.reviewerChoice.min ) )}</label>
        <input type="text" class="a4-input" id="expwf-reviewers-{$instance.uuid|wash}" data-expwf-reviewers="1" value="{$instance.reviewerChoice.chosen|implode( ',' )|wash}" />
        {/if}
        <button type="button" class="a4-btn" data-expwf-action="reviewers" data-object="{$node.contentobject_id|int}" data-version="{$instance.version|int}">{'Choose reviewers'|i18n( 'extension/expworkflow/editor' )}</button>
    </div>
    {/if}

    {if $instance.canCancel}
    <div class="expwf-cancel">
        <button type="button" class="a4-btn" data-expwf-action="cancel" data-instance="{$instance.uuid|wash}">{'Cancel workflow'|i18n( 'extension/expworkflow/editor' )}</button>
    </div>
    {/if}

    {if $instance.history|count()}
    <h4 class="a4-h4">{'History'|i18n( 'extension/expworkflow/editor' )}</h4>
    <ul class="expwf-plain expwf-history">
    {foreach $instance.history as $entry}
        {if $entry.kind|eq( 'comment' )}<li class="expwf-history-comment"><strong>{$entry.userName|wash}</strong> {$entry.created|l10n( 'shortdatetime' )}: {$entry.note|wash}</li>{else}
        <li>{$entry.created|l10n( 'shortdatetime' )}: {$entry.fromName|wash}{if $entry.toName|ne( $entry.fromName )} &rarr; {$entry.toName|wash}{/if}{if $entry.transitionName} &middot; {$entry.transitionName|wash}{/if} &middot; {$entry.byText|wash}{if $entry.noteText}<br />{$entry.noteText|wash}{/if}</li>{/if}
    {/foreach}
    </ul>
    {/if}
</div>
{/foreach}

{foreach $tab_data.drafts as $draft}
{if or( $draft.canStart, $draft.reviewerChoice )}
<div class="a4-card expwf-draft">
    <h3 class="a4-h3">{'Draft version %version'|i18n( 'extension/expworkflow/editor',, hash( '%version', $draft.version ) )}</h3>
    {if $draft.reviewerChoice}
    <div class="expwf-reviewers">
        {if $draft.reviewerChoice.candidates}
        <div class="a4-label" id="expwf-reviewers-label-draft-{$draft.version|int}">{if $draft.reviewerChoice.max|gt( 0 )}{'Reviewers (tick at least %min, at most %max)'|i18n( 'extension/expworkflow/editor',, hash( '%min', $draft.reviewerChoice.min, '%max', $draft.reviewerChoice.max ) )}{else}{'Reviewers (tick at least %min)'|i18n( 'extension/expworkflow/editor',, hash( '%min', $draft.reviewerChoice.min ) )}{/if}</div>
        <div class="expwf-reviewer-group" role="group" aria-labelledby="expwf-reviewers-label-draft-{$draft.version|int}" data-expwf-reviewer-group="1" data-min="{$draft.reviewerChoice.min|int}" data-max="{$draft.reviewerChoice.max|int}">
            {foreach $draft.reviewerChoice.candidates as $candidate}
            <label class="expwf-reviewer-option"><input type="checkbox" data-expwf-reviewer="{$candidate.id|int}"{if $draft.reviewerChoice.chosen|contains( $candidate.id )} checked="checked"{/if} /> {$candidate.name|wash}</label>
            {/foreach}
        </div>
        {else}
        <label class="a4-label" for="expwf-reviewers-draft-{$draft.version|int}">{'Reviewers (user ids, comma separated; at least %min)'|i18n( 'extension/expworkflow/editor',, hash( '%min', $draft.reviewerChoice.min ) )}</label>
        <input type="text" class="a4-input" id="expwf-reviewers-draft-{$draft.version|int}" data-expwf-reviewers="1" value="{$draft.reviewerChoice.chosen|implode( ',' )|wash}" />
        {/if}
        <button type="button" class="a4-btn" data-expwf-action="reviewers" data-object="{$node.contentobject_id|int}" data-version="{$draft.version|int}">{'Choose reviewers'|i18n( 'extension/expworkflow/editor' )}</button>
    </div>
    {/if}
    {if $draft.canStart}
    <button type="button" class="a4-btn a4-btn-primary" data-expwf-action="start" data-object="{$node.contentobject_id|int}" data-version="{$draft.version|int}">{'Start workflow'|i18n( 'extension/expworkflow/editor' )}</button>
    {/if}
</div>
{/if}
{/foreach}

{if $tab_data.ended|count()}
<details class="a4-card expwf-ended-group">
<summary>{'Ended workflows (%count)'|i18n( 'extension/expworkflow/editor',, hash( '%count', $tab_data.ended|count() ) )}</summary>
{foreach $tab_data.ended as $ended}
<details class="expwf-ended" data-expwf-ended="{$ended.uuid|wash}">
    <summary>{'Version %version'|i18n( 'extension/expworkflow/editor',, hash( '%version', $ended.version ) )} &middot; {$ended.workflowName|wash} &middot; {if $ended.outcome|eq( 'cancelled' )}{'Cancelled'|i18n( 'extension/expworkflow/editor' )}{else}{'Finished'|i18n( 'extension/expworkflow/editor' )}{/if}: {$ended.stageName|wash} &middot; {$ended.ended|l10n( 'shortdatetime' )}</summary>
    {if $ended.history|count()}
    <ul class="expwf-plain expwf-history">
    {foreach $ended.history as $entry}
        {if $entry.kind|eq( 'comment' )}<li class="expwf-history-comment"><strong>{$entry.userName|wash}</strong> {$entry.created|l10n( 'shortdatetime' )}: {$entry.note|wash}</li>{elseif $entry.kind|eq( 'cancel' )}<li>{$entry.created|l10n( 'shortdatetime' )}: {'Cancelled'|i18n( 'extension/expworkflow/editor' )} &middot; {$entry.byText|wash}{if $entry.note}<br />{$entry.note|wash}{/if}</li>{else}
        <li>{$entry.created|l10n( 'shortdatetime' )}: {$entry.fromName|wash}{if $entry.toName|ne( $entry.fromName )} &rarr; {$entry.toName|wash}{/if}{if $entry.transitionName} &middot; {$entry.transitionName|wash}{/if} &middot; {$entry.byText|wash}{if $entry.noteText}<br />{$entry.noteText|wash}{/if}</li>{/if}
    {/foreach}
    </ul>
    {/if}
</details>
{/foreach}
</details>
{/if}

</div>
