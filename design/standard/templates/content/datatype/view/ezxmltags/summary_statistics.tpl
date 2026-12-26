{* Library tag summary_statistics (content.ini [summary_statistics], data family): Computes the count, sum, mean, median, minimum, maximum and standard deviation of a list of values.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/summary_statistics.md). Override per design. *}
<figure class="exp-tag exp-tag-summary-statistics exp-tag-data exp-tag-data--table" data-exp-tag="summary_statistics"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{def $ss_v=array() $ss_x=0 $ss_sum=0 $ss_min=0 $ss_max=0 $ss_n=0 $ss_mean=0 $ss_var=0 $ss_med=0 $ss_lt=0 $ss_le=0 $ss_sd=0 $ss_g=1}
{foreach $customtag.value.values|explode( ',' ) as $ss_s}{set $ss_x=$ss_s|trim}{if $ss_x|is_numeric}{set $ss_v=$ss_v|append( $ss_x|float )}{/if}{/foreach}
{set $ss_n=$ss_v|count}
{if $ss_n|gt( 0 )}{set $ss_min=$ss_v[0] $ss_max=$ss_v[0]}{foreach $ss_v as $ss_x}{set $ss_sum=sum( $ss_sum, $ss_x ) $ss_min=min( $ss_min, $ss_x ) $ss_max=max( $ss_max, $ss_x )}{/foreach}
{set $ss_mean=div( $ss_sum, $ss_n )}{foreach $ss_v as $ss_x}{set $ss_var=sum( $ss_var, mul( sub( $ss_x, $ss_mean ), sub( $ss_x, $ss_mean ) ) )}{/foreach}
{* the median without sorting: the smallest value with at least half of the values at or below it, averaged with
   the largest value with at least half at or above it *}
{def $ss_lo=$ss_max $ss_hi=$ss_min}
{foreach $ss_v as $ss_x}{set $ss_lt=0 $ss_le=0}{foreach $ss_v as $ss_y}{if $ss_y|lt( $ss_x )}{set $ss_lt=inc( $ss_lt )}{/if}{if $ss_y|le( $ss_x )}{set $ss_le=inc( $ss_le )}{/if}{/foreach}{if mul( $ss_le, 2 )|ge( $ss_n )}{set $ss_lo=min( $ss_lo, $ss_x )}{/if}{if mul( sub( $ss_n, $ss_lt ), 2 )|ge( $ss_n )}{set $ss_hi=max( $ss_hi, $ss_x )}{/if}{/foreach}
{set $ss_med=div( sum( $ss_lo, $ss_hi ), 2 )}
{* the standard deviation of a sample: the square root by Newton's method *}
{if $ss_n|gt( 1 )}{set $ss_var=div( $ss_var, sub( $ss_n, 1 ) ) $ss_g=max( 1, $ss_var )}{for 1 to 30 as $ss_i}{set $ss_g=div( sum( $ss_g, div( $ss_var, $ss_g ) ), 2 )}{/for}{set $ss_sd=cond( $ss_var|gt( 0 ), $ss_g, 0 )}{/if}
{/if}
<table class="exp-tag-data__table"><tbody>
<tr><th scope="row">{'Number of values'|i18n( 'content/customtags' )}</th><td>{$ss_n}</td></tr>
<tr><th scope="row">{'Sum'|i18n( 'content/customtags' )}</th><td>{$ss_sum} {$customtag.attr.unit}</td></tr>
<tr><th scope="row">{'Mean'|i18n( 'content/customtags' )}</th><td>{div( round( mul( $ss_mean, 100 ) ), 100 )} {$customtag.attr.unit}</td></tr>
<tr><th scope="row">{'Median'|i18n( 'content/customtags' )}</th><td>{div( round( mul( $ss_med, 100 ) ), 100 )} {$customtag.attr.unit}</td></tr>
<tr><th scope="row">{'Minimum'|i18n( 'content/customtags' )}</th><td>{$ss_min} {$customtag.attr.unit}</td></tr>
<tr><th scope="row">{'Maximum'|i18n( 'content/customtags' )}</th><td>{$ss_max} {$customtag.attr.unit}</td></tr>
<tr><th scope="row">{'Standard deviation'|i18n( 'content/customtags' )}</th><td>{div( round( mul( $ss_sd, 100 ) ), 100 )} {$customtag.attr.unit}</td></tr>
</tbody></table>{undef}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
