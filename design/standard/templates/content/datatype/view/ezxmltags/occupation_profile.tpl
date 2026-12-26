{* Library tag occupation_profile (content.ini [occupation_profile], data family): Describes an occupation: tasks, qualifications, typical salary and outlook, marked up as a schema.org Occupation.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/occupation_profile.md). Override per design. *}
<article class="exp-tag exp-tag-occupation-profile exp-tag-data exp-tag-data--record" data-exp-tag="occupation_profile"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.code|ne( '' ), $customtag.attr.qualifications|ne( '' ), $customtag.attr.skills|ne( '' ), $customtag.attr.salary|ne( '' ), $customtag.attr.outlook|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.code|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--code"><dt>{'Occupation code'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.code}</dd></div>{/if}
{if $customtag.attr.qualifications|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--qualifications"><dt>{'Qualifications'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.qualifications}</dd></div>{/if}
{if $customtag.attr.skills|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--skills"><dt>{'Skills'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.skills}</dd></div>{/if}
{if $customtag.attr.salary|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--salary"><dt>{'Typical salary'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.salary}</dd></div>{/if}
{if $customtag.attr.outlook|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--outlook"><dt>{'Outlook'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.outlook|eq( 'growing' )}{'Growing'|i18n( 'content/customtags' )}{/if}{if $customtag.value.outlook|eq( 'stable' )}{'Stable'|i18n( 'content/customtags' )}{/if}{if $customtag.value.outlook|eq( 'declining' )}{'Declining'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
