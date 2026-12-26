{* Library tag countdown (content.ini [countdown], data family): Counts down the days, hours, minutes and seconds to a date and time, and says when it has passed.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/countdown.md). Override per design. *}
<figure class="exp-tag exp-tag-countdown exp-tag-data exp-tag-data--card" data-exp-tag="countdown"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} data-exp-target="{$customtag.attr.date}T{$customtag.attr.time}:00{$customtag.attr.timezone}" data-exp-passed="{'The date has passed.'|i18n( 'content/customtags' )|wash}">
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<p class="exp-tag-data__when"><time datetime="{$customtag.attr.date}T{$customtag.attr.time}:00{$customtag.attr.timezone}">{$customtag.value.date.timestamp|l10n( 'date' )} {$customtag.attr.time}</time></p>
<p class="exp-tag-countdown__parts" hidden><span><span class="exp-tag-data__figure" data-exp-part="d">0</span> {'days'|i18n( 'content/customtags' )}</span> <span><span class="exp-tag-data__figure" data-exp-part="h">0</span> {'hours'|i18n( 'content/customtags' )}</span> <span><span class="exp-tag-data__figure" data-exp-part="m">0</span> {'minutes'|i18n( 'content/customtags' )}</span> <span><span class="exp-tag-data__figure" data-exp-part="s">0</span> {'seconds'|i18n( 'content/customtags' )}</span></p>
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
