{* Library tag key_figures (content.ini [key_figures], data family): A group of statistics shown side by side, such as the main facts of a report.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/key_figures.md). Override per design. *}
<section class="exp-tag exp-tag-key-figures exp-tag-data exp-tag-data--group" data-exp-tag="key_figures"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__grid">{$content}</div>
</section>{$customtag.assets}
