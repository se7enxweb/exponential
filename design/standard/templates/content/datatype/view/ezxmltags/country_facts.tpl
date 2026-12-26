{* Library tag country_facts (content.ini [country_facts], data family): The key facts of a country: capital, population, area, languages, currency, calling code and time zone, marked up as a schema.org Country.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/country_facts.md). Override per design. *}
<section class="exp-tag exp-tag-country-facts exp-tag-data exp-tag-data--card" data-exp-tag="country_facts"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/Country">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.capital|ne( '' ), $customtag.attr.population|ne( '' ), $customtag.attr.area|ne( '' ), $customtag.attr.languages|ne( '' ), $customtag.attr.currency|ne( '' ), $customtag.attr.calling_code|ne( '' ), $customtag.attr.timezone|ne( '' ), $customtag.attr.iso|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.capital|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--capital"><dt>{'Capital'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.capital}</dd></div>{/if}
{if $customtag.attr.population|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--population"><dt>{'Population'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.population}</dd></div>{/if}
{if $customtag.attr.area|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--area"><dt>{'Area'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.area} {'km²'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.languages|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--languages"><dt>{'Languages'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.languages}</dd></div>{/if}
{if $customtag.attr.currency|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--currency"><dt>{'Currency'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.currency}</dd></div>{/if}
{if $customtag.attr.calling_code|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--calling-code"><dt>{'Calling code'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.calling_code}</dd></div>{/if}
{if $customtag.attr.timezone|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--timezone"><dt>{'Time zone'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.timezone}</dd></div>{/if}
{if $customtag.attr.iso|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--iso"><dt>{'ISO code'|i18n( 'content/customtags' )}</dt><dd itemprop="identifier">{$customtag.attr.iso}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
