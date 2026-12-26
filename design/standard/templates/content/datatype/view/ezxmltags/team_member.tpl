{* Library tag team_member (content.ini [team_member], data family): One member of a team roster with name, role, department and a contact address.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/team_member.md). Override per design. *}
<div class="exp-tag exp-tag-team-member exp-tag-data exp-tag-data--card" data-exp-tag="team_member" itemprop="member" itemscope itemtype="https://schema.org/Person">
<p class="exp-tag-data__title" itemprop="name">{$customtag.attr.name}</p>
{if or( $customtag.attr.role|ne( '' ), $customtag.attr.department|ne( '' ) )}<p class="exp-tag-data__when">{if $customtag.attr.role|ne( '' )}<span itemprop="jobTitle">{$customtag.attr.role}</span>{/if}{if and( $customtag.attr.role|ne( '' ), $customtag.attr.department|ne( '' ) )} · {/if}{$customtag.attr.department}</p>{/if}
{if $customtag.attr.contact|ne( '' )}<p><a href="{$customtag.attr.contact}" itemprop="url">{'Contact'|i18n( 'content/customtags' )}</a></p>{/if}
<div class="exp-tag-data__body">{$content}</div>
</div>{$customtag.assets}
