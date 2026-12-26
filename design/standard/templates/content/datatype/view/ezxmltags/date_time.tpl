{* Library tag date_time (content.ini [date_time], family layout): a date in the text, machine-readable for calendars and search engines.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<time class="exp-tag exp-tag-date-time" data-exp-tag="date_time" datetime="{$customtag.attr.date}">{if $content|trim|ne( '' )}{$content}{else}{$customtag.value.date.timestamp|l10n( 'shortdate' )}{/if}</time>{$customtag.assets}
