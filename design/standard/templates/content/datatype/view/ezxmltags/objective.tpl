{* Library tag objective (content.ini [objective], data family): An objective with its owner and period; its key results are listed inside, with their progress.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/objective.md). Override per design. *}
<section class="exp-tag exp-tag-objective exp-tag-data exp-tag-data--entries" data-exp-tag="objective"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<p class="exp-tag-data__when">{$customtag.attr.owner}{if and( $customtag.attr.owner|ne( '' ), $customtag.attr.period|ne( '' ) )} · {/if}{$customtag.attr.period}</p>
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
