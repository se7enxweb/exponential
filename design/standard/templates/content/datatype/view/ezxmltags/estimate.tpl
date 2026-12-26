{* Library tag estimate (content.ini [estimate], data family): An inline estimated value with its range or margin, such as 1.2 million (1.0 to 1.4) or 42 ± 3.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/estimate.md). Override per design. *}
<span class="exp-tag exp-tag-estimate exp-tag-data exp-tag-data--inline" data-exp-tag="estimate">
<abbr title="{'estimate'|i18n( 'content/customtags' )|wash}">≈</abbr>&nbsp;{$customtag.attr.value}{if $customtag.attr.margin|ne( '' )}&nbsp;±&nbsp;{$customtag.attr.margin}{/if}{if $customtag.attr.unit|ne( '' )}&nbsp;{$customtag.attr.unit}{/if}{if and( $customtag.attr.low|ne( '' ), $customtag.attr.high|ne( '' ) )} ({$customtag.attr.low}&ndash;{$customtag.attr.high}){/if}
</span>{$customtag.assets}
