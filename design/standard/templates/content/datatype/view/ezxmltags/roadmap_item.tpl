{* Library tag roadmap_item (content.ini [roadmap_item], data family): One item of a roadmap with its status and target period.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/roadmap_item.md). Override per design. *}
<div class="exp-tag exp-tag-roadmap-item exp-tag-data exp-tag-data--entry{if $customtag.attr.status|ne( '' )} exp-tag-roadmap-item--{$customtag.attr.status}{/if}" data-exp-tag="roadmap_item">
<p class="exp-tag-data__title">{$customtag.attr.title} <span class="exp-tag-data__badge exp-tag-data__badge--{if $customtag.value.status|eq( 'in_progress' )}planned{else}{$customtag.attr.status}{/if}">{if $customtag.value.status|eq( 'planned' )}{'Planned'|i18n( 'content/customtags' )}{elseif $customtag.value.status|eq( 'in_progress' )}{'In progress'|i18n( 'content/customtags' )}{elseif $customtag.value.status|eq( 'done' )}{'Done'|i18n( 'content/customtags' )}{else}{'Cancelled'|i18n( 'content/customtags' )}{/if}</span></p>
{if $customtag.attr.target|ne( '' )}<p class="exp-tag-data__when">{$customtag.attr.target}</p>{/if}
<div class="exp-tag-data__body">{$content}</div>
</div>{$customtag.assets}
