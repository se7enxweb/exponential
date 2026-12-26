{* Library tag duration (content.ini [duration], data family): An inline length of time such as 1 h 30 min, machine readable as an ISO 8601 duration.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/duration.md). Override per design. *}
<time class="exp-tag exp-tag-duration exp-tag-data exp-tag-data--inline" data-exp-tag="duration" datetime="PT{$customtag.attr.hours}H{$customtag.attr.minutes}M">
{if $customtag.value.hours|gt( 0 )}{$customtag.attr.hours}&nbsp;{'h'|i18n( 'content/customtags' )}{/if}{if and( $customtag.value.hours|gt( 0 ), $customtag.value.minutes|gt( 0 ) )} {/if}{if or( $customtag.value.minutes|gt( 0 ), $customtag.value.hours|eq( 0 ) )}{$customtag.attr.minutes}&nbsp;{'min'|i18n( 'content/customtags' )}{/if}
</time>{$customtag.assets}
