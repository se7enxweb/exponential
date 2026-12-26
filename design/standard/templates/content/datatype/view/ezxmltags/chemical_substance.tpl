{* Library tag chemical_substance (content.ini [chemical_substance], data family): The key data of a substance: formula, CAS number, molar mass, melting and boiling point, density and hazards.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/chemical_substance.md). Override per design. *}
<article class="exp-tag exp-tag-chemical-substance exp-tag-data exp-tag-data--card" data-exp-tag="chemical_substance"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/ChemicalSubstance">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.formula|ne( '' ), $customtag.attr.cas|ne( '' ), $customtag.attr.molar_mass|ne( '' ), $customtag.attr.melting|ne( '' ), $customtag.attr.boiling|ne( '' ), $customtag.attr.density|ne( '' ), $customtag.attr.hazards|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.formula|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--formula"><dt>{'Formula'|i18n( 'content/customtags' )}</dt><dd itemprop="chemicalComposition">{$customtag.attr.formula}</dd></div>{/if}
{if $customtag.attr.cas|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--cas"><dt>{'CAS number'|i18n( 'content/customtags' )}</dt><dd itemprop="identifier">{$customtag.attr.cas}</dd></div>{/if}
{if $customtag.attr.molar_mass|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--molar-mass"><dt>{'Molar mass'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.molar_mass} {'g/mol'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.melting|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--melting"><dt>{'Melting point'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.melting} {'°C'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.boiling|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--boiling"><dt>{'Boiling point'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.boiling} {'°C'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.density|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--density"><dt>{'Density'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.density} {'g/cm³'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.hazards|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--hazards"><dt>{'Hazards'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.hazards}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
