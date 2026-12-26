{* Library tag broadcast_schedule (content.ini [broadcast_schedule], data family): The program of a TV or radio channel or a live stream for a day, with its shows in order of time.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/broadcast_schedule.md). Override per design. *}
<section class="exp-tag exp-tag-broadcast-schedule exp-tag-data exp-tag-data--entries" data-exp-tag="broadcast_schedule"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<p class="exp-tag-data__when">{if $customtag.attr.channel|ne( '' )}{'Channel'|i18n( 'content/customtags' )}: {$customtag.attr.channel}{/if}{if $customtag.attr.date|ne( '' )} · <time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'date' )}</time>{/if}</p>
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
