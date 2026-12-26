{* Library tag goal_progress (content.ini [goal_progress], data family): Shows an amount reached against a goal, such as funds raised or signatures collected, with the share and what remains.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/goal_progress.md). Override per design. *}
<figure class="exp-tag exp-tag-goal-progress exp-tag-data exp-tag-data--card" data-exp-tag="goal_progress">
{def $gp_goal=max( 1, $customtag.value.goal ) $gp_pct=div( round( div( mul( $customtag.value.reached, 1000 ), $gp_goal ) ), 10 )}<figcaption class="exp-tag-data__caption" id="{$customtag.id}">{$customtag.attr.label}</figcaption>
<span class="exp-tag-data__figure">{$gp_pct} %</span>
<progress class="exp-tag-data__meter" max="{$gp_goal}" value="{min( $customtag.value.reached, $gp_goal )}" aria-labelledby="{$customtag.id}">{$gp_pct} %</progress>
<p>{'%value of %target'|i18n( 'content/customtags', , hash( '%value', concat( $customtag.attr.reached, ' ', $customtag.attr.unit )|trim, '%target', concat( $customtag.attr.goal, ' ', $customtag.attr.unit )|trim ) )}{if $customtag.attr.deadline|ne( '' )} · <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time>{/if}</p>{undef $gp_goal $gp_pct}
</figure>{$customtag.assets}
