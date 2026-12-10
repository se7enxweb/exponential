{* The publishing overview, read-only. Variables: $definitions (expWorkflowOverview::definitions()), $kernel (kernel()),
   $running (running(), with names and totals from labelRunning()), $replaceable (expWorkflowReplaceableExtensions::installed()),
   $failing_hooks (failingHooks()), $outward (outward()). Warning texts are the finding keys translated in
   'extension/expworkflow'. D:add-workflow-admin-ui/8; figures and cards D:fix-workflow-designer-followups/4 *}
{ezcss_require( 'expworkflow.css' )}
{def $t = $running.totals
     $hooks_failing = $failing_hooks.hooks|count()
     $switch_on = eq( $outward.switch, 'enabled' )}

<div class="a4-page expwf-overview">
<h1 class="context-title">{'Publishing overview'|i18n( 'extension/expworkflow' )}</h1>
<p class="expwf-lead">{'Workflows and their bindings, the publish triggers of the kernel and the work that is running now. Read-only.'|i18n( 'extension/expworkflow' )}</p>

{* Figures: each one says at a glance whether something needs a look. *}
<ul class="expwf-figures" aria-label="{'Status'|i18n( 'extension/expworkflow' )|wash}">
    <li class="a4-card expwf-figure{if $t.running} is-info{/if}">
        <span class="expwf-figure-label"><span class="a4-icon a4-bi-diagram-3" aria-hidden="true"></span>{'Running instances'|i18n( 'extension/expworkflow' )}</span>
        <strong class="expwf-figure-value">{$t.running|int}</strong>
    </li>
    <li class="a4-card expwf-figure{if $t.overdue} is-attention{else} is-ok{/if}">
        <span class="expwf-figure-label"><span class="a4-icon a4-bi-clock" aria-hidden="true"></span>{'Overdue timers'|i18n( 'extension/expworkflow' )}</span>
        <strong class="expwf-figure-value">{$t.overdue|int}</strong>
    </li>
    <li class="a4-card expwf-figure{if $t.long_waiting} is-attention{else} is-ok{/if}">
        <span class="expwf-figure-label"><span class="a4-icon a4-bi-hourglass-split" aria-hidden="true"></span>{'Long-waiting watchers'|i18n( 'extension/expworkflow' )}</span>
        <strong class="expwf-figure-value">{$t.long_waiting|int}</strong>
    </li>
    <li class="a4-card expwf-figure{if is_null( $t.dead )}{elseif $t.dead} is-bad{else} is-ok{/if}">
        <span class="expwf-figure-label"><span class="a4-icon a4-bi-exclamation-triangle" aria-hidden="true"></span>{'Dead letters'|i18n( 'extension/expworkflow' )}</span>
        <strong class="expwf-figure-value">{if is_null( $t.dead )}-{else}{$t.dead|int}{/if}</strong>
    </li>
    <li class="a4-card expwf-figure{if $hooks_failing} is-bad{else} is-ok{/if}">
        <span class="expwf-figure-label"><span class="a4-icon a4-bi-link-45deg" aria-hidden="true"></span>{'Failing webhooks'|i18n( 'extension/expworkflow' )}</span>
        <strong class="expwf-figure-value">{$hooks_failing|int}</strong>
    </li>
    <li class="a4-card expwf-figure{if $switch_on} is-info{/if}">
        <span class="expwf-figure-label"><span class="a4-icon a4-bi-globe2" aria-hidden="true"></span>{'Delivery switch'|i18n( 'extension/expworkflow' )}</span>
        <strong class="expwf-figure-value expwf-figure-word">{if $switch_on}{'enabled'|i18n( 'extension/expworkflow' )}{else}{'disabled'|i18n( 'extension/expworkflow' )}{/if}</strong>
    </li>
</ul>

<div class="expwf-overview-grid">

{* Definitions and bindings *}
<section class="a4-card is-flush expwf-overview-wide{if $definitions.warnings|count()} is-bad{/if}" aria-labelledby="expwf-ov-defs">
    <div class="a4-card-head"><h2 class="a4-h2" id="expwf-ov-defs">{'Definitions and bindings'|i18n( 'extension/expworkflow' )}</h2></div>
    {if $definitions.warnings|count()}
    <ul class="expwf-warnings" role="status">
    {foreach $definitions.warnings as $warning}<li><span class="a4-icon a4-bi-exclamation-triangle" aria-hidden="true"></span>{$warning.key|i18n( 'extension/expworkflow',, $warning.params )|wash}</li>{/foreach}
    </ul>
    {/if}
    {if $definitions.definitions|count()}
    <table class="a4-table is-compact expwf-table">
    <thead><tr>
        <th scope="col">{'Workflow'|i18n( 'extension/expworkflow' )}</th>
        <th scope="col">{'Published version'|i18n( 'extension/expworkflow' )}</th>
        <th scope="col">{'Bindings'|i18n( 'extension/expworkflow' )}</th>
    </tr></thead>
    <tbody>
    {foreach $definitions.definitions as $row}
    <tr{if $row.never_runs} class="expwf-has-finding"{/if}>
        <td><a href={concat( 'expworkflow/edit/', $row.identifier )|ezurl}>{$row.name|wash}</a> <code class="expwf-id">{$row.identifier|wash}</code></td>
        <td>{if $row.published}<span class="a4-badge is-ok">v{$row.published|int}</span>{else}<span class="a4-badge is-warn">{'none'|i18n( 'extension/expworkflow' )}</span>{/if}</td>
        <td>{if $row.rules|count()}<ul class="a4-badges">{foreach $row.rules as $rule}<li class="a4-badge{if $rule.enabled|not()} is-mono{/if}">{$rule.class|wash}{if $rule.subtree} <span class="expwf-subtree">{$rule.subtree|wash}</span>{/if}{if $rule.enabled|not()} ({'disabled'|i18n( 'extension/expworkflow' )}){/if}</li>{/foreach}</ul>{else}<span class="expwf-muted">-</span>{/if}</td>
    </tr>
    {/foreach}
    </tbody>
    </table>
    {else}
    <p class="a4-card-body expwf-muted">{'No workflows yet.'|i18n( 'extension/expworkflow' )}</p>
    {/if}
</section>

{* Running work *}
<section class="a4-card is-flush{if or( $t.overdue, $t.long_waiting, $t.drift )} is-attention{/if}" aria-labelledby="expwf-ov-run">
    <div class="a4-card-head"><h2 class="a4-h2" id="expwf-ov-run">{'Running work'|i18n( 'extension/expworkflow' )}</h2></div>
    <div class="a4-card-body expwf-overview-lists">
        <h3 class="a4-h3">{'Instances per stage'|i18n( 'extension/expworkflow' )}</h3>
        {if $running.stages|count()}
        <ul class="expwf-rows">{foreach $running.stages as $row}<li><span>{$row.name|wash} <span class="expwf-sep">/</span> {$row.stage_name|wash}</span><span class="a4-badge is-info">{$row.count|int}</span></li>{/foreach}</ul>
        {else}<p class="expwf-muted">-</p>{/if}

        <h3 class="a4-h3">{'Overdue timers'|i18n( 'extension/expworkflow' )}</h3>
        {if $running.overdue_timers|count()}
        <ul class="expwf-rows">{foreach $running.overdue_timers as $row}<li><span>{$row.name|wash} <span class="expwf-sep">/</span> {$row.transition_name|wash}</span><span class="a4-badge is-warn">{include uri='design:expworkflow/duration.tpl' seconds=$row.late}</span></li>{/foreach}</ul>
        {else}<p class="expwf-muted">-</p>{/if}

        <h3 class="a4-h3">{'Long-waiting watchers'|i18n( 'extension/expworkflow' )}</h3>
        {if $running.long_waiting|count()}
        <ul class="expwf-rows">{foreach $running.long_waiting as $row}<li><span>{$row.name|wash} <span class="expwf-sep">/</span> {$row.stage_name|wash}</span><span class="a4-badge is-warn">{include uri='design:expworkflow/duration.tpl' seconds=$row.waiting}</span></li>{/foreach}</ul>
        {else}<p class="expwf-muted">-</p>{/if}

        <h3 class="a4-h3">{'Drift'|i18n( 'extension/expworkflow' )}</h3>
        {if $running.drift|count()}
        <ul class="expwf-rows">{foreach $running.drift as $row}<li><span>{$row.name|wash} <span class="expwf-sep">/</span> {$row.stage_name|wash}</span><span class="a4-badge is-warn">{$row.drift_state|wash}</span></li>{/foreach}</ul>
        {else}<p class="expwf-muted">-</p>{/if}
    </div>
</section>

{* Jobs and deliveries *}
<section class="a4-card is-flush{if or( $t.dead, $hooks_failing )} is-bad{/if}" aria-labelledby="expwf-ov-jobs">
    <div class="a4-card-head"><h2 class="a4-h2" id="expwf-ov-jobs">{'Dead letters'|i18n( 'extension/expworkflow' )}</h2></div>
    <div class="a4-card-body expwf-overview-lists">
        {if $running.dead}
        <ul class="expwf-rows">{foreach $running.dead as $type => $count}<li><code>{$type|wash}</code><span class="a4-badge{if $count} is-bad{else} is-ok{/if}">{$count|int}</span></li>{/foreach}</ul>
        {else}<p class="expwf-muted">{'The queue is not installed.'|i18n( 'extension/expworkflow' )}</p>{/if}

        <h3 class="a4-h3">{'Failing webhooks'|i18n( 'extension/expworkflow' )}</h3>
        {if $hooks_failing}
        <ul class="expwf-rows">{foreach $failing_hooks.hooks as $row}<li><span>{$row.name|wash}</span><span class="a4-badge is-bad">{if $row.status_code|int}{'Status'|i18n( 'extension/expworkflow' )} {$row.status_code|int}{else}{'no answer'|i18n( 'extension/expworkflow' )}{/if} · {'Attempt'|i18n( 'extension/expworkflow' )} {$row.attempt|int}</span></li>{/foreach}</ul>
        {if $switch_on|not()}<p class="expwf-muted">{'The delivery switch is off: nothing leaves the site, so every delivery is recorded without an answer.'|i18n( 'extension/expworkflow' )}</p>{/if}
        {else}<p class="expwf-muted">-</p>{/if}
        {if $failing_hooks.dead}<p><code>expworkflow.webhook</code> ({'Dead letters'|i18n( 'extension/expworkflow' )}): <span class="a4-badge is-bad">{$failing_hooks.dead|int}</span></p>{/if}

        <h3 class="a4-h3">{'Outward deliveries'|i18n( 'extension/expworkflow' )}</h3>
        {if $outward.definitions|count()}
        <ul class="expwf-rows is-stacked">{foreach $outward.definitions as $row}<li><a href={concat( 'expworkflow/edit/', $row.identifier )|ezurl}>{$row.name|wash}</a><ul class="expwf-plain">{foreach $row.places as $place}<li>{if eq( $place.type, 'stage' )}{'Stage'|i18n( 'extension/expworkflow' )}{else}{'Transition'|i18n( 'extension/expworkflow' )}{/if} <code>{$place.id|wash}</code>: {foreach $place.actions as $action}<code>{$action|wash}</code>{delimiter}, {/delimiter}{/foreach}</li>{/foreach}</ul></li>{/foreach}</ul>
        {else}<p class="expwf-muted">-</p>{/if}
    </div>
</section>

{* Kernel triggers *}
<section class="a4-card is-flush{if $kernel.warnings|count()} is-bad{/if}" aria-labelledby="expwf-ov-kernel">
    <div class="a4-card-head"><h2 class="a4-h2" id="expwf-ov-kernel">{'Kernel workflows and triggers'|i18n( 'extension/expworkflow' )}</h2></div>
    {if $kernel.warnings|count()}
    <ul class="expwf-warnings" role="status">
    {foreach $kernel.warnings as $warning}<li><span class="a4-icon a4-bi-exclamation-triangle" aria-hidden="true"></span>{$warning.key|i18n( 'extension/expworkflow',, $warning.params )|wash}</li>{/foreach}
    </ul>
    {/if}
    {if $kernel.triggers|count()}
    <table class="a4-table is-compact expwf-table">
    <thead><tr>
        <th scope="col">{'Trigger'|i18n( 'extension/expworkflow' )}</th>
        <th scope="col">{'Events'|i18n( 'extension/expworkflow' )}</th>
    </tr></thead>
    <tbody>
    {foreach $kernel.triggers as $trigger}
    <tr>
        <td><code>{$trigger.module|wash}/{$trigger.function|wash}</code></td>
        <td>{if $trigger.events|count()}<ul class="a4-badges">{foreach $trigger.events as $event}<li class="a4-badge{if $event.mark} is-accent{/if}">{$event.type|wash}{if $event.mark} · {$event.mark|wash}{/if}</li>{/foreach}</ul>{else}<span class="expwf-muted">-</span>{/if}</td>
    </tr>
    {/foreach}
    </tbody>
    </table>
    {else}
    <p class="a4-card-body expwf-muted">-</p>
    {/if}
</section>

{* Replaceable extensions *}
<section class="a4-card is-flush" aria-labelledby="expwf-ov-repl">
    <div class="a4-card-head"><h2 class="a4-h2" id="expwf-ov-repl">{'Replaceable extensions'|i18n( 'extension/expworkflow' )}</h2></div>
    <div class="a4-card-body">
    {if $replaceable|count()}
    <ul class="expwf-rows is-stacked">{foreach $replaceable as $row}<li><code>{$row.directory|wash}</code><span>{if eq( $row.kind, 'import' )}{'Import with'|i18n( 'extension/expworkflow' )} <code>{$row.command|wash}</code>{else}{'Replaced by the feature'|i18n( 'extension/expworkflow' )} <code>{$row.target|wash}</code>{/if}</span></li>{/foreach}</ul>
    {else}<p class="expwf-muted">-</p>{/if}
    </div>
</section>

</div>
</div>
{undef $t $hooks_failing $switch_on}
