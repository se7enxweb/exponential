{* Library tag diet_plan (content.ini [diet_plan], data family): A diet plan with its purpose, daily energy and duration; the meals or rules are listed inside.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/diet_plan.md). Override per design. *}
<article class="exp-tag exp-tag-diet-plan exp-tag-data exp-tag-data--record" data-exp-tag="diet_plan"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/Diet">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.purpose|ne( '' ), $customtag.attr.calories|ne( '' ), $customtag.attr.weeks|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.purpose|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--purpose"><dt>{'Purpose'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.purpose}</dd></div>{/if}
{if $customtag.attr.calories|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--calories"><dt>{'Energy per day'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.calories} {'kcal'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.weeks|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--weeks"><dt>{'Duration in weeks'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.weeks}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
