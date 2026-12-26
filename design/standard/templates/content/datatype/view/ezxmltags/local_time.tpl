{* Library tag local_time (content.ini [local_time], data family): An inline date and time given in UTC and shown in the time zone of each reader.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/local_time.md). Override per design. *}
<time class="exp-tag exp-tag-local-time exp-tag-data exp-tag-data--inline" data-exp-tag="local_time" datetime="{$customtag.attr.date}T{$customtag.attr.time}:00Z">
{$customtag.value.date.timestamp|l10n( 'shortdate' )} {$customtag.attr.time} {'UTC'|i18n( 'content/customtags' )}
</time>{$customtag.assets}
