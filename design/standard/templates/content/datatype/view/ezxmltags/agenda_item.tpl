{* Library tag agenda_item (content.ini [agenda_item], data family): One session of an agenda with its time, title, speaker and room.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/agenda_item.md). Override per design. *}
<div class="exp-tag exp-tag-agenda-item exp-tag-data exp-tag-data--entry" data-exp-tag="agenda_item">
<p class="exp-tag-data__when"><time>{$customtag.attr.start}</time>{if $customtag.attr.end|ne( '' )}&ndash;<time>{$customtag.attr.end}</time>{/if}{if $customtag.attr.room|ne( '' )} · {'Room'|i18n( 'content/customtags' )} {$customtag.attr.room}{/if}</p>
<p class="exp-tag-data__title">{$customtag.attr.title}</p>{if $customtag.attr.speaker|ne( '' )}<p>{'Speaker'|i18n( 'content/customtags' )}: {$customtag.attr.speaker}</p>{/if}
<div class="exp-tag-data__body">{$content}</div>
</div>{$customtag.assets}
