{* Library tag broadcast_item (content.ini [broadcast_item], data family): One show in a broadcast schedule with its start time, title, episode and whether it is live.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/broadcast_item.md). Override per design. *}
<div class="exp-tag exp-tag-broadcast-item exp-tag-data exp-tag-data--entry" data-exp-tag="broadcast_item">
<p class="exp-tag-data__when"><time>{$customtag.attr.start}</time>{if $customtag.value.live} <span class="exp-tag-data__badge exp-tag-data__badge--open">{'Live'|i18n( 'content/customtags' )}</span>{/if}</p>
<p class="exp-tag-data__title">{$customtag.attr.title}{if $customtag.attr.episode|ne( '' )} &ndash; {$customtag.attr.episode}{/if}</p>
<div class="exp-tag-data__body">{$content}</div>
</div>{$customtag.assets}
