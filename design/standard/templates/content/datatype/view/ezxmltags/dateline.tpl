{* Library tag dateline (content.ini [dateline], family layout): the place and date at the start of a news story, such as "HAMBURG, 26 December –".
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-dateline" data-exp-tag="dateline">{$customtag.attr.place}{if $customtag.attr.date|ne( '' )}, <time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time>{/if} &ndash; </span>{$customtag.assets}
