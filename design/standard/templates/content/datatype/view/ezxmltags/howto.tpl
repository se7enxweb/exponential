{* Library tag howto (content.ini [howto], data family): Step-by-step instructions with total time, cost and the supplies and tools needed, marked up as a schema.org HowTo.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/howto.md). Override per design. *}
<section class="exp-tag exp-tag-howto exp-tag-data exp-tag-data--entries" data-exp-tag="howto"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/HowTo">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.total_time|ne( '' ), $customtag.attr.cost|ne( '' ), $customtag.attr.yields|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.total_time|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--total-time"><dt>{'Total time in minutes'|i18n( 'content/customtags' )}</dt><dd><meta itemprop="totalTime" content="PT{$customtag.attr.total_time}M">{$customtag.attr.total_time} {'min'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.cost|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--cost"><dt>{'Estimated cost'|i18n( 'content/customtags' )}</dt><dd itemprop="estimatedCost">{$customtag.attr.cost}</dd></div>{/if}
{if $customtag.attr.yields|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--yields"><dt>{'Result'|i18n( 'content/customtags' )}</dt><dd itemprop="yield">{$customtag.attr.yields}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
