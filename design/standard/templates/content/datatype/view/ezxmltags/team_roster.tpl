{* Library tag team_roster (content.ini [team_roster], data family): The members of a team with their roles, each as a card with name, role and contact.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/team_roster.md). Override per design. *}
<section class="exp-tag exp-tag-team-roster exp-tag-data exp-tag-data--entries" data-exp-tag="team_roster"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
