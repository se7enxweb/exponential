{* Library tag itinerary_stop (content.ini [itinerary_stop], data family): One stop or day of an itinerary with day, place, overnight stay and distance.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/itinerary_stop.md). Override per design. *}
<div class="exp-tag exp-tag-itinerary-stop exp-tag-data exp-tag-data--entry" data-exp-tag="itinerary_stop">
<p class="exp-tag-data__when">{if $customtag.attr.day|ne( '' )}{'Day %n'|i18n( 'content/customtags', , hash( '%n', $customtag.attr.day ) )}{/if}{if $customtag.attr.distance|ne( '' )} · {$customtag.attr.distance}&nbsp;km{/if}</p>
<p class="exp-tag-data__title">{$customtag.attr.title}</p>{if $customtag.attr.overnight|ne( '' )}<p>{'Overnight'|i18n( 'content/customtags' )}: {$customtag.attr.overnight}</p>{/if}
<div class="exp-tag-data__body">{$content}</div>
</div>{$customtag.assets}
