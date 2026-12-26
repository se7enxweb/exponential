{* Library tag timeline (content.ini [timeline], data family): A sequence of dated events along a line, such as the history of a company or a project.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/timeline.md). Override per design. *}
<section class="exp-tag exp-tag-timeline exp-tag-data exp-tag-data--entries" data-exp-tag="timeline"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
