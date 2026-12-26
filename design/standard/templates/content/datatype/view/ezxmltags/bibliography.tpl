{* Library tag bibliography (content.ini [bibliography], data family): A numbered list of works cited or recommended, each entry with its author, title, year and publisher.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/bibliography.md). Override per design. *}
<section class="exp-tag exp-tag-bibliography exp-tag-data exp-tag-data--entries" data-exp-tag="bibliography"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
