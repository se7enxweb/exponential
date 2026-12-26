{* Library tag lesson_plan (content.ini [lesson_plan], data family): The plan of one lesson: subject, grade, duration, objectives, materials and the course of the lesson inside.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/lesson_plan.md). Override per design. *}
<article class="exp-tag exp-tag-lesson-plan exp-tag-data exp-tag-data--record" data-exp-tag="lesson_plan"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/LearningResource">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.subject|ne( '' ), $customtag.attr.grade|ne( '' ), $customtag.attr.minutes|ne( '' ), $customtag.attr.materials|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.subject|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--subject"><dt>{'Subject'|i18n( 'content/customtags' )}</dt><dd itemprop="about">{$customtag.attr.subject}</dd></div>{/if}
{if $customtag.attr.grade|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--grade"><dt>{'Grade or age'|i18n( 'content/customtags' )}</dt><dd itemprop="educationalLevel">{$customtag.attr.grade}</dd></div>{/if}
{if $customtag.attr.minutes|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--minutes"><dt>{'Duration'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.minutes} {'min'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.materials|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--materials"><dt>{'Materials'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.materials}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
