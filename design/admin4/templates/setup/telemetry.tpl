{* Setup > Telemetry: what this installation reports to install.exponential.earth (expSetupTelemetry), field by
   field, the last report it sent, what turns the reports off, and the switch ([SetupSettings] Telemetry in
   settings/override/site.ini.append.php).
   The same file is in design/admin and design/admin4, so every administration design resolves it. Shared admin
   components only (components.css): a4-card, a4-notice, a4-badge, a4-facts, a4-pre, a4-btn; no CSS of its own. *}
{def $tm = $telemetry}
<div class="context-block a4-page">

<div class="box-header"><div class="box-ml">
<h1 class="context-title">{'Telemetry'|i18n( 'design/admin/setup/telemetry' )}</h1>
</div></div>

<div class="box-bc"><div class="box-ml"><div class="box-content">

<p class="a4-intro">{'When Exponential is installed or upgraded, it reports that anonymously to install.exponential.earth, where the totals are public. A report holds a random id for the run, the install path, the version, the steps, the outcome, the PHP version and the database type: no address, host name, path, site name, user name, e-mail or password.'|i18n( 'design/admin/setup/telemetry' )}</p>

{if $feedback}
<div class="a4-notice {if $feedback[0]}is-ok{else}is-bad{/if}" role="{if $feedback[0]}status{else}alert{/if}">
    <p>{$feedback[1]|wash}</p>
</div>
{/if}

<form name="telemetryform" method="post" action={'/setup/telemetry/'|ezurl}>
<section class="a4-card" aria-labelledby="telemetry-state-title">
    <div class="a4-card-head">
        <h2 class="a4-h2" id="telemetry-state-title">{if $tm.enabled}{'Reports are on'|i18n( 'design/admin/setup/telemetry' )}{else}{'Reports are off'|i18n( 'design/admin/setup/telemetry' )}{/if}</h2>
        {if $tm.enabled}<span class="a4-badge is-ok">{'On'|i18n( 'design/admin/setup/telemetry' )}</span>{else}<span class="a4-badge is-warn">{'Off'|i18n( 'design/admin/setup/telemetry' )}</span>{/if}
        {if $tm.internal}<span class="a4-badge is-info">{'Internal (EXP_TELEMETRY_CHANNEL_INTERNAL=1)'|i18n( 'design/admin/setup/telemetry' )}</span>{/if}
    </div>
    <div class="a4-card-body">
        <dl class="a4-facts">
            <div><dt>{'Setting'|i18n( 'design/admin/setup/telemetry' )}</dt><dd><code>[SetupSettings] Telemetry={$tm.setting|wash}</code></dd></div>
            {if $tm.env_off|ne( '' )}<div><dt>{'Turned off by the environment'|i18n( 'design/admin/setup/telemetry' )}</dt><dd><code>{$tm.env_off|wash}</code></dd></div>{/if}
            <div><dt>{'Address'|i18n( 'design/admin/setup/telemetry' )}</dt><dd>{if $tm.url|ne( '' )}<code>{$tm.url|wash}</code>{else}{'none (TelemetryURL is not an https:// address)'|i18n( 'design/admin/setup/telemetry' )}{/if}</dd></div>
            <div><dt>{'Schema'|i18n( 'design/admin/setup/telemetry' )}</dt><dd><a href="{$tm.schema|wash}">{$tm.schema|wash}</a></dd></div>
            <div><dt>{'Public totals'|i18n( 'design/admin/setup/telemetry' )}</dt><dd><a href="{$tm.statistics|wash}">{$tm.statistics|wash}</a></dd></div>
        </dl>
        <p class="a4-meta">{$tm.notice|wash}</p>
    </div>
    <div class="a4-card-foot a4-actions">
        {if eq( $tm.setting, 'enabled' )}
        <button type="submit" class="a4-btn" name="SwitchOffButton" value="1">{'Turn reports off'|i18n( 'design/admin/setup/telemetry' )}</button>
        {else}
        <button type="submit" class="a4-btn a4-btn-primary" name="SwitchOnButton" value="1">{'Turn reports on'|i18n( 'design/admin/setup/telemetry' )}</button>
        {/if}
    </div>
</section>
</form>

<section class="a4-card" aria-labelledby="telemetry-last-title">
    <div class="a4-card-head"><h2 class="a4-h2" id="telemetry-last-title">{'The last report from this installation'|i18n( 'design/admin/setup/telemetry' )}</h2></div>
    <div class="a4-card-body">
    {if $tm.last}
        <p class="a4-meta">{$tm.last.time|l10n( shortdatetime )}, {'answer'|i18n( 'design/admin/setup/telemetry' )} {if $tm.last.status|gt( 0 )}{$tm.last.status}{else}{'none (not reached)'|i18n( 'design/admin/setup/telemetry' )}{/if}</p>
        <pre class="a4-pre">{$tm.last.json|wash}</pre>
    {else}
        <p class="a4-empty">{'No report has been sent from this installation yet.'|i18n( 'design/admin/setup/telemetry' )}</p>
    {/if}
    </div>
</section>

<section class="a4-card" aria-labelledby="telemetry-sample-title">
    <div class="a4-card-head"><h2 class="a4-h2" id="telemetry-sample-title">{'Exactly what a report holds'|i18n( 'design/admin/setup/telemetry' )}</h2></div>
    <div class="a4-card-body">
        <p>{'An installation from the command line, as an example (the run id is made new for each run):'|i18n( 'design/admin/setup/telemetry' )}</p>
        <pre class="a4-pre">{$tm.sample|wash}</pre>
        <p class="a4-meta">{'The setup wizard reports each page from the server and once more from the browser; the command line and the installers report their start and their result; an upgrade reports the version before and after. Each run counts once.'|i18n( 'design/admin/setup/telemetry' )}</p>
    </div>
</section>

</div></div></div>
</div>
{undef $tm}
