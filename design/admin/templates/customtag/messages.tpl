{* The messages of the pages of Setup > Custom tags, shown once after a change. Variables: messages (kind, text, diff).
   The same file is in design/admin and design/admin4. *}
{foreach $messages as $m}
<div class="a4-notice is-{if eq( $m.kind, 'ok' )}ok{elseif eq( $m.kind, 'warn' )}warn{else}bad{/if}" role="{if eq( $m.kind, 'bad' )}alert{else}status{/if}">
    <p>{$m.text|wash}</p>
    {if $m.diff}<details class="a4-fold"><summary>{'What was written'|i18n( 'design/admin/customtag' )}</summary><pre class="a4-pre">{$m.diff|wash}</pre></details>{/if}
</div>
{/foreach}
