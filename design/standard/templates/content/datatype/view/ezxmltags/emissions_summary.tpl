{* Library tag emissions_summary (content.ini [emissions_summary], data family): The greenhouse gas emissions of an organization or product by scope, with the total and the year.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/emissions_summary.md). Override per design. *}
<section class="exp-tag exp-tag-emissions-summary exp-tag-data exp-tag-data--record" data-exp-tag="emissions_summary"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.year|ne( '' ), $customtag.attr.scope1|ne( '' ), $customtag.attr.scope2|ne( '' ), $customtag.attr.scope3|ne( '' ), $customtag.attr.target|ne( '' ), $customtag.attr.standard|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--year"><dt>{'Year'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}
{if $customtag.attr.scope1|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--scope1"><dt>{'Scope 1 (direct)'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.scope1} {'t CO2e'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.scope2|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--scope2"><dt>{'Scope 2 (energy)'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.scope2} {'t CO2e'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.scope3|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--scope3"><dt>{'Scope 3 (value chain)'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.scope3} {'t CO2e'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.target|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--target"><dt>{'Target'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.target}</dd></div>{/if}
{if $customtag.attr.standard|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--standard"><dt>{'Standard'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.standard}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
