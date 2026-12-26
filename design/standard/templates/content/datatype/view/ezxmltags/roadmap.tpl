{* Library tag roadmap (content.ini [roadmap], data family): The planned course of a product or project, with items marked planned, in progress, done or cancelled.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/roadmap.md). Override per design. *}
<section class="exp-tag exp-tag-roadmap exp-tag-data exp-tag-data--entries" data-exp-tag="roadmap"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
