{* Library tag travel_itinerary (content.ini [travel_itinerary], data family): The course of a trip day by day, each stop with its place, time and activities.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/travel_itinerary.md). Override per design. *}
<section class="exp-tag exp-tag-travel-itinerary exp-tag-data exp-tag-data--entries" data-exp-tag="travel_itinerary"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
