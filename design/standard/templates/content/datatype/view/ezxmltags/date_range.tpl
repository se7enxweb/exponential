{* Library tag date_range (content.ini [date_range], data family): An inline span from a start date to an end date, written compactly and machine readable.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/date_range.md). Override per design. *}
<span class="exp-tag exp-tag-date-range exp-tag-data exp-tag-data--inline" data-exp-tag="date_range">
<time datetime="{$customtag.attr.start}">{$customtag.value.start.timestamp|l10n( 'shortdate' )}</time>&#8239;&ndash;&#8239;<time datetime="{$customtag.attr.end}">{$customtag.value.end.timestamp|l10n( 'shortdate' )}</time>
</span>{$customtag.assets}
