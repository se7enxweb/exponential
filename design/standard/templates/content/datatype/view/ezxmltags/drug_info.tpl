{* Library tag drug_info (content.ini [drug_info], data family): The key facts of a medicine: active substance, form, strength, prescription status and manufacturer, marked up as a schema.org Drug.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/drug_info.md). Override per design. *}
<article class="exp-tag exp-tag-drug-info exp-tag-data exp-tag-data--record" data-exp-tag="drug_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.substance|ne( '' ), $customtag.attr.form|ne( '' ), $customtag.attr.strength|ne( '' ), $customtag.attr.prescription|ne( '' ), $customtag.attr.manufacturer|ne( '' ), $customtag.attr.atc|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.substance|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--substance"><dt>{'Active substance'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.substance}</dd></div>{/if}
{if $customtag.attr.form|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--form"><dt>{'Form'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.form}</dd></div>{/if}
{if $customtag.attr.strength|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--strength"><dt>{'Strength'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.strength}</dd></div>{/if}
{if $customtag.attr.prescription|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--prescription"><dt>{'Prescription'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.prescription|eq( 'otc' )}{'Over the counter'|i18n( 'content/customtags' )}{/if}{if $customtag.value.prescription|eq( 'pharmacy' )}{'Pharmacy only'|i18n( 'content/customtags' )}{/if}{if $customtag.value.prescription|eq( 'rx' )}{'Prescription only'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.manufacturer|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--manufacturer"><dt>{'Manufacturer'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.manufacturer}</dd></div>{/if}
{if $customtag.attr.atc|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--atc"><dt>{'ATC code'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.atc}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
