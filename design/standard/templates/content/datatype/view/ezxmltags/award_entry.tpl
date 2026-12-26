{* Library tag award_entry (content.ini [award_entry], data family): One award with its year, category and the body that gave it.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/award_entry.md). Override per design. *}
<p class="exp-tag exp-tag-award-entry exp-tag-data exp-tag-data--entry" data-exp-tag="award_entry">
{if $customtag.attr.year|ne( '' )}<span class="exp-tag-data__when">{$customtag.attr.year}</span> {/if}<strong>{$customtag.attr.title}</strong>{if $customtag.attr.category|ne( '' )}, {$customtag.attr.category}{/if}{if $customtag.attr.by|ne( '' )} ({$customtag.attr.by}){/if}
</p>{$customtag.assets}
