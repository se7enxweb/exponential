{* The webhook form. Variables: $id (0 = new), $values, $events_text, $site_events (registered site events: name => label, scope), $findings (by field: errors and warnings, each with
   key and params). Finding keys are translated in 'extension/expworkflow'. D:add-workflow-webhooks-and-importers/10 *}
{ezcss_require( 'expworkflow.css' )}
<div class="a4-page expwf-edit">
<section class="a4-card">
<div class="a4-card-head"><h1 class="context-title">{if $id}{'Edit webhook'|i18n( 'extension/expworkflow' )}{else}{'New webhook'|i18n( 'extension/expworkflow' )}{/if}</h1></div>
<div class="a4-card-body">
<form method="post" action={concat( 'expworkflow/hooksedit/', cond( $id, $id, 'new' ) )|ezurl}>

<div class="a4-field"><label class="a4-label" for="expwf-hook-name">{'Name'|i18n( 'extension/expworkflow' )}</label>
<input type="text" class="a4-input" id="expwf-hook-name" name="name" value="{$values.name|wash}" maxlength="100" />
{foreach $findings.name.errors as $f}<span class="expwf-has-finding">{$f.key|i18n( 'extension/expworkflow' )|wash}</span>{/foreach}</div>

<div class="a4-field"><label class="a4-label" for="expwf-hook-url">{'Address (URL)'|i18n( 'extension/expworkflow' )}</label>
<input type="text" class="a4-input" id="expwf-hook-url" name="url" value="{$values.url|wash}" />
{foreach $findings.url.errors as $f}<span class="expwf-has-finding">{$f.key|i18n( 'extension/expworkflow' )|wash}</span>{/foreach}</div>

<div class="a4-field"><label class="a4-label" for="expwf-hook-secret">{'Secret reference'|i18n( 'extension/expworkflow' )}</label>
<input type="text" class="a4-input" id="expwf-hook-secret" name="secret_ref" value="{$values.secret_ref|wash}" />
{foreach $findings.secret_ref.errors as $f}<span class="expwf-has-finding">{$f.key|i18n( 'extension/expworkflow' )|wash}</span>{/foreach}
{foreach $findings.secret_ref.warnings as $f}<span>{$f.key|i18n( 'extension/expworkflow',, hash( '%ref', first_set( $f.params.ref, '' ) ) )|wash}</span>{/foreach}</div>

<div class="a4-field"><label class="a4-label" for="expwf-hook-events">{'Events (JSON list)'|i18n( 'extension/expworkflow' )}</label>
<textarea class="a4-input" id="expwf-hook-events" name="events" rows="8" cols="60">{$events_text|wash}</textarea>
{foreach $findings.events.errors as $f}<span class="expwf-has-finding">{$f.key|i18n( 'extension/expworkflow',, hash( '%definition', first_set( $f.params.definition, '' ), '%id', first_set( $f.params.id, '' ), '%event', first_set( $f.params.event, '' ) ) )|wash}</span>{/foreach}
{foreach $findings.events.warnings as $f}<span>{$f.key|i18n( 'extension/expworkflow',, hash( '%definition', first_set( $f.params.definition, '' ), '%id', first_set( $f.params.id, '' ), '%event', first_set( $f.params.event, '' ) ) )|wash}</span>{/foreach}
{if $site_events|count}<div class="expwf-site-events"><strong>{'Registered site events'|i18n( 'extension/expworkflow' )}</strong>
<ul class="expwf-plain">{foreach $site_events as $name => $event}<li>{'Event'|i18n( 'extension/expworkflow' )} <code>{$name|wash}</code>: {$event.label|wash}{if $event.scope} ({'Scope'|i18n( 'extension/expworkflow' )}: <code>{$event.scope|wash}</code>){/if}</li>{/foreach}</ul></div>{/if}</div>

<div class="a4-field"><label class="a4-label" for="expwf-hook-payload">{'Payload template (empty: default JSON body)'|i18n( 'extension/expworkflow' )}</label>
<textarea class="a4-input" id="expwf-hook-payload" name="payload_tpl" rows="6" cols="60">{$values.payload_tpl|wash}</textarea>
{foreach $findings.payload_tpl.errors as $f}<span class="expwf-has-finding">{$f.key|i18n( 'extension/expworkflow' )|wash}</span>{/foreach}</div>

<div class="a4-field"><label class="expwf-check"><input type="checkbox" name="enabled" value="1"{if $values.enabled} checked="checked"{/if} /> {'Enabled'|i18n( 'extension/expworkflow' )}</label></div>

<div class="a4-actions">
    <button class="a4-btn a4-btn-primary" type="submit" name="StoreHookButton"><span class="a4-icon a4-bi-check-lg" aria-hidden="true"></span>{'Save'|i18n( 'extension/expworkflow' )}</button>
    <a class="a4-btn" href={'expworkflow/hooks'|ezurl}><span class="a4-icon a4-bi-x-lg" aria-hidden="true"></span>{'Cancel'|i18n( 'extension/expworkflow' )}</a>
</div>
</form>

{if $id}
<form method="post" action={concat( 'expworkflow/hookstest/', $id )|ezurl} class="a4-actions">
    <button class="a4-btn" type="submit" name="TestHookButton"><span class="a4-icon a4-bi-lightning" aria-hidden="true"></span>{'Send test'|i18n( 'extension/expworkflow' )}</button>
</form>
{/if}
</div>
</section>
</div>
