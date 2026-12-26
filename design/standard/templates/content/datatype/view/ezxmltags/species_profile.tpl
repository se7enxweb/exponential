{* Library tag species_profile (content.ini [species_profile], data family): The profile of a species: scientific name, family, distribution, habitat, size and conservation status.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/species_profile.md). Override per design. *}
<article class="exp-tag exp-tag-species-profile exp-tag-data exp-tag-data--card{if $customtag.attr.status|ne( '' )} exp-tag-species-profile--{$customtag.attr.status}{/if}" data-exp-tag="species_profile"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/Taxon">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.scientific|ne( '' ), $customtag.attr.family|ne( '' ), $customtag.attr.distribution|ne( '' ), $customtag.attr.habitat|ne( '' ), $customtag.attr.size|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.scientific|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--scientific"><dt>{'Scientific name'|i18n( 'content/customtags' )}</dt><dd itemprop="alternateName">{$customtag.attr.scientific}</dd></div>{/if}
{if $customtag.attr.family|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--family"><dt>{'Family'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.family}</dd></div>{/if}
{if $customtag.attr.distribution|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--distribution"><dt>{'Distribution'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.distribution}</dd></div>{/if}
{if $customtag.attr.habitat|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--habitat"><dt>{'Habitat'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.habitat}</dd></div>{/if}
{if $customtag.attr.size|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--size"><dt>{'Size'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.size}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
