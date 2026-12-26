{* Library tag periodic_element (content.ini [periodic_element], data family): The data of a chemical element: symbol, atomic number, atomic mass, group, period, category and state.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/periodic_element.md). Override per design. *}
<section class="exp-tag exp-tag-periodic-element exp-tag-data exp-tag-data--card" data-exp-tag="periodic_element"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/ChemicalSubstance">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.symbol|ne( '' ), $customtag.attr.number|ne( '' ), $customtag.attr.mass|ne( '' ), $customtag.attr.group|ne( '' ), $customtag.attr.period|ne( '' ), $customtag.attr.category|ne( '' ), $customtag.attr.state|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.symbol|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--symbol"><dt>{'Symbol'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.symbol}</dd></div>{/if}
{if $customtag.attr.number|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--number"><dt>{'Atomic number'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.number}</dd></div>{/if}
{if $customtag.attr.mass|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--mass"><dt>{'Atomic mass'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.mass} {'u'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.group|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--group"><dt>{'Group'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.group}</dd></div>{/if}
{if $customtag.attr.period|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--period"><dt>{'Period'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.period}</dd></div>{/if}
{if $customtag.attr.category|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--category"><dt>{'Category'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.category}</dd></div>{/if}
{if $customtag.attr.state|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--state"><dt>{'State at 20 °C'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.state|eq( 'solid' )}{'Solid'|i18n( 'content/customtags' )}{/if}{if $customtag.value.state|eq( 'liquid' )}{'Liquid'|i18n( 'content/customtags' )}{/if}{if $customtag.value.state|eq( 'gas' )}{'Gas'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
