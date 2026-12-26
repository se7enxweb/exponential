{* Library tag pace (content.ini [pace], data family): Computes pace and speed from a distance and a time, such as 5:15 min/km and 11.4 km/h for a 10 km run in 52:30.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/pace.md). Override per design. *}
<span class="exp-tag exp-tag-pace exp-tag-data exp-tag-data--inline" data-exp-tag="pace">
{def $pc_p=$customtag.value.time|explode( ':' ) $pc_s=0 $pc_per=0}{foreach $pc_p as $pc_x}{set $pc_s=sum( mul( $pc_s, 60 ), $pc_x )}{/foreach}{set $pc_per=round( div( $pc_s, $customtag.value.distance ) )}{$customtag.attr.distance}&nbsp;km {'in'|i18n( 'content/customtags' )} {$customtag.attr.time}: <strong>{floor( div( $pc_per, 60 ) )}:{if mod( $pc_per, 60 )|lt( 10 )}0{/if}{mod( $pc_per, 60 )}&nbsp;min/km</strong>, {div( round( mul( div( $customtag.value.distance, div( $pc_s, 3600 ) ), 10 ) ), 10 )}&nbsp;km/h{undef}
</span>{$customtag.assets}
