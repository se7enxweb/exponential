{* The result of a test send. Variables: $hook, $result (false until a send happened, else an array with status_code and
   excerpt; the excerpt is washed here). D:add-workflow-webhooks-and-importers/10 *}
{ezcss_require( 'expworkflow.css' )}
<div class="a4-page expwf-list">
<h1 class="context-title">{'Test send: %name'|i18n( 'extension/expworkflow',, hash( '%name', $hook.name ) )|wash}</h1>

<div class="expwf-result" role="status" aria-live="polite">
{if $result}
    <p>{'Status code'|i18n( 'extension/expworkflow' )}: {if first_set( $result.status_code, 0 )}{$result.status_code|int}{else}{'no answer'|i18n( 'extension/expworkflow' )}{/if}</p>
    <p>{'Answer'|i18n( 'extension/expworkflow' )}:</p>
    <pre>{first_set( $result.excerpt, '' )|wash}</pre>
{else}
    <p>{'No test was sent.'|i18n( 'extension/expworkflow' )}</p>
{/if}
</div>

<p><a class="a4-btn" href={concat( 'expworkflow/hooksedit/', $hook.id )|ezurl}>{'Back to the webhook'|i18n( 'extension/expworkflow' )}</a>
<a class="a4-btn" href={'expworkflow/hooks'|ezurl}>{'Back to the webhooks'|i18n( 'extension/expworkflow' )}</a></p>
</div>
