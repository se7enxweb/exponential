{* Library tag maintenance_window (content.ini [maintenance_window], data family): Announces planned maintenance: the services affected, start and end and the expected impact.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/maintenance_window.md). Override per design. *}
<aside class="exp-tag exp-tag-maintenance-window exp-tag-data exp-tag-data--record" data-exp-tag="maintenance_window"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} role="note">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.services|ne( '' ), $customtag.attr.date|ne( '' ), $customtag.attr.start|ne( '' ), $customtag.attr.end|ne( '' ), $customtag.attr.timezone|ne( '' ), $customtag.attr.impact|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.services|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--services"><dt>{'Services affected'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.services}</dd></div>{/if}
{if $customtag.attr.date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--date"><dt>{'Date'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.start|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--start"><dt>{'From'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.start}</dd></div>{/if}
{if $customtag.attr.end|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--end"><dt>{'To'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.end}</dd></div>{/if}
{if $customtag.attr.timezone|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--timezone"><dt>{'Time zone'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.timezone}</dd></div>{/if}
{if $customtag.attr.impact|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--impact"><dt>{'Impact'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.impact|eq( 'none' )}{'No interruption expected'|i18n( 'content/customtags' )}{/if}{if $customtag.value.impact|eq( 'partial' )}{'Partial interruption'|i18n( 'content/customtags' )}{/if}{if $customtag.value.impact|eq( 'full' )}{'Full interruption'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</aside>{$customtag.assets}
