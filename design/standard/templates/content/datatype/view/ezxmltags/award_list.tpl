{* Library tag award_list (content.ini [award_list], data family): The awards received by a person, organization or work, each with its year and the awarding body.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/award_list.md). Override per design. *}
<section class="exp-tag exp-tag-award-list exp-tag-data exp-tag-data--entries" data-exp-tag="award_list"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
