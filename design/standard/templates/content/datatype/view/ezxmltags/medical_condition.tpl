{* Library tag medical_condition (content.ini [medical_condition], data family): Describes a condition: other names, symptoms, causes, risk factors, diagnosis and treatment, marked up as a schema.org MedicalCondition.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/medical_condition.md). Override per design. *}
<article class="exp-tag exp-tag-medical-condition exp-tag-data exp-tag-data--record" data-exp-tag="medical_condition"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.also|ne( '' ), $customtag.attr.code|ne( '' ), $customtag.attr.symptoms|ne( '' ), $customtag.attr.causes|ne( '' ), $customtag.attr.risk|ne( '' ), $customtag.attr.treatment|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.also|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--also"><dt>{'Also called'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.also}</dd></div>{/if}
{if $customtag.attr.code|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--code"><dt>{'ICD code'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.code}</dd></div>{/if}
{if $customtag.attr.symptoms|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--symptoms"><dt>{'Symptoms'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.symptoms}</dd></div>{/if}
{if $customtag.attr.causes|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--causes"><dt>{'Causes'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.causes}</dd></div>{/if}
{if $customtag.attr.risk|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--risk"><dt>{'Risk factors'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.risk}</dd></div>{/if}
{if $customtag.attr.treatment|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--treatment"><dt>{'Treatment'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.treatment}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
