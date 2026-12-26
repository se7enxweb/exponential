{* Library tag study_program (content.ini [study_program], data family): A degree program with its degree, duration, credits, language, start and admission, marked up as a schema.org EducationalOccupationalProgram.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/study_program.md). Override per design. *}
<article class="exp-tag exp-tag-study-program exp-tag-data exp-tag-data--record" data-exp-tag="study_program"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.provider|ne( '' ), $customtag.attr.degree|ne( '' ), $customtag.attr.semesters|ne( '' ), $customtag.attr.credits|ne( '' ), $customtag.attr.language|ne( '' ), $customtag.attr.start|ne( '' ), $customtag.attr.admission|ne( '' ), $customtag.attr.deadline|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.provider|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--provider"><dt>{'University or school'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.provider}</dd></div>{/if}
{if $customtag.attr.degree|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--degree"><dt>{'Degree'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.degree}</dd></div>{/if}
{if $customtag.attr.semesters|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--semesters"><dt>{'Duration in semesters'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.semesters}</dd></div>{/if}
{if $customtag.attr.credits|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--credits"><dt>{'Credits'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.credits} {'ECTS'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.language|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--language"><dt>{'Language'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.language}</dd></div>{/if}
{if $customtag.attr.start|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--start"><dt>{'Start'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.start}</dd></div>{/if}
{if $customtag.attr.admission|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--admission"><dt>{'Admission'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.admission|eq( 'open' )}{'Open'|i18n( 'content/customtags' )}{/if}{if $customtag.value.admission|eq( 'restricted' )}{'Restricted'|i18n( 'content/customtags' )}{/if}{if $customtag.value.admission|eq( 'aptitude' )}{'Aptitude test'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.deadline|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--deadline"><dt>{'Application deadline'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
