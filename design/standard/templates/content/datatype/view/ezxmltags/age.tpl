{* Library tag age (content.ini [age], data family): An inline age in years computed from a date of birth or founding, so it is always current when the page is rendered.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/age.md). Override per design. *}
<span class="exp-tag exp-tag-age exp-tag-data exp-tag-data--inline" data-exp-tag="age">
{def $ag_b=$customtag.value.date.timestamp $ag_now=currentdate() $ag_y=sub( $ag_now|datetime( 'custom', '%Y' ), $ag_b|datetime( 'custom', '%Y' ) )}{if $ag_now|datetime( 'custom', '%m%d' )|lt( $ag_b|datetime( 'custom', '%m%d' ) )}{set $ag_y=dec( $ag_y )}{/if}<span class="exp-tag-data__figure-inline">{max( 0, $ag_y )}</span> {'years'|i18n( 'content/customtags' )}{if $customtag.attr.label|ne( '' )} {$customtag.attr.label}{/if}{undef}
</span>{$customtag.assets}
