{* Library tag clinical_trial (content.ini [clinical_trial], data family): A clinical trial with registry number, phase, condition, status, sponsor and enrollment, marked up as a schema.org MedicalTrial.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/clinical_trial.md). Override per design. *}
<article class="exp-tag exp-tag-clinical-trial exp-tag-data exp-tag-data--record{if $customtag.attr.status|ne( '' )} exp-tag-clinical-trial--{$customtag.attr.status}{/if}" data-exp-tag="clinical_trial"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.registry|ne( '' ), $customtag.attr.phase|ne( '' ), $customtag.attr.condition|ne( '' ), $customtag.attr.sponsor|ne( '' ), $customtag.attr.enrollment|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.registry|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--registry"><dt>{'Registry number'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.registry}</dd></div>{/if}
{if $customtag.attr.phase|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--phase"><dt>{'Phase'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.phase|eq( '1' )}{'Phase 1'|i18n( 'content/customtags' )}{/if}{if $customtag.value.phase|eq( '2' )}{'Phase 2'|i18n( 'content/customtags' )}{/if}{if $customtag.value.phase|eq( '3' )}{'Phase 3'|i18n( 'content/customtags' )}{/if}{if $customtag.value.phase|eq( '4' )}{'Phase 4'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.condition|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--condition"><dt>{'Condition'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.condition}</dd></div>{/if}
{if $customtag.attr.sponsor|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--sponsor"><dt>{'Sponsor'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.sponsor}</dd></div>{/if}
{if $customtag.attr.enrollment|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--enrollment"><dt>{'Participants'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.enrollment}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Registry entry'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
