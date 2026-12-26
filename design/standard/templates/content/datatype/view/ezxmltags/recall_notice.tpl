{* Library tag recall_notice (content.ini [recall_notice], data family): A product recall with the product, batch numbers, period sold, the hazard and what customers should do.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/recall_notice.md). Override per design. *}
<aside class="exp-tag exp-tag-recall-notice exp-tag-data exp-tag-data--record" data-exp-tag="recall_notice"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} role="alert">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.batches|ne( '' ), $customtag.attr.sold|ne( '' ), $customtag.attr.hazard|ne( '' ), $customtag.attr.action|ne( '' ), $customtag.attr.date|ne( '' ), $customtag.attr.contact|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.batches|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--batches"><dt>{'Batch numbers'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.batches}</dd></div>{/if}
{if $customtag.attr.sold|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--sold"><dt>{'Sold between'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.sold}</dd></div>{/if}
{if $customtag.attr.hazard|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--hazard"><dt>{'Hazard'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.hazard}</dd></div>{/if}
{if $customtag.attr.action|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--action"><dt>{'What to do'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.action}</dd></div>{/if}
{if $customtag.attr.date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--date"><dt>{'Recall date'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.contact|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--contact"><dt>{'Hotline'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.contact}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</aside>{$customtag.assets}
