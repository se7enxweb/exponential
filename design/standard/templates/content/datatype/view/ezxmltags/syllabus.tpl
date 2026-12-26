{* Library tag syllabus (content.ini [syllabus], data family): The units of a course in order, each with its topics and the week or session it is taught in.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/syllabus.md). Override per design. *}
<section class="exp-tag exp-tag-syllabus exp-tag-data exp-tag-data--entries" data-exp-tag="syllabus"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
