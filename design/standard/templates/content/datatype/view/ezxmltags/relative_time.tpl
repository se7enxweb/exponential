{* Library tag relative_time (content.ini [relative_time], data family): An inline point in time that reads as "3 days ago" or "in 2 hours" for the reader, with the exact time kept.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/relative_time.md). Override per design. *}
<time class="exp-tag exp-tag-relative-time exp-tag-data exp-tag-data--inline" data-exp-tag="relative_time" datetime="{$customtag.attr.date}T{$customtag.attr.time}:00{$customtag.attr.timezone}" title="{$customtag.value.date.timestamp|l10n( 'shortdate' )} {$customtag.attr.time}">
{$customtag.value.date.timestamp|l10n( 'shortdate' )} {$customtag.attr.time}
</time>{$customtag.assets}
