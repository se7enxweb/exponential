{* A histogram (included by chart.tpl): every value of the data counted into $bins equal ranges between the smallest
   and the largest value, drawn as touching columns, with the frequency table below. *}
{def $g_min=0 $g_max=0 $g_w=1 $g_counts=array() $g_b=0 $g_top=1 $g_first=true() $g_lo=0 $g_c=0 $g_bins=$bins}
{if $g_bins|lt( 1 )}{set $g_bins=10}{/if}
{foreach $values as $g_v}{if $g_first}{set $g_min=$g_v $g_max=$g_v $g_first=false()}{/if}{set $g_min=min( $g_min, $g_v ) $g_max=max( $g_max, $g_v )}{/foreach}
{set $g_w=div( sub( $g_max, $g_min ), $g_bins )}{if $g_w|le( 0 )}{set $g_w=1}{/if}
{for 0 to sub( $g_bins, 1 ) as $g_x}{set $g_c=0}{foreach $values as $g_v}{set $g_b=min( sub( $g_bins, 1 ), floor( div( sub( $g_v, $g_min ), $g_w ) ) )}{if $g_b|eq( $g_x )}{set $g_c=inc( $g_c )}{/if}{/foreach}{set $g_counts=$g_counts|append( $g_c )}{/for}
{foreach $g_counts as $g_c}{set $g_top=max( $g_top, $g_c )}{/foreach}
<div class="exp-tag-chart__columns exp-tag-chart__columns--histogram">
<svg class="exp-tag-chart__plot" viewBox="0 0 {mul( $g_bins, 10 )} 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
{foreach $g_counts as $g_i => $g_c}<rect class="exp-tag-chart__bar exp-tag-chart__seg--0" x="{mul( $g_i, 10 )}" y="{sub( 100, div( mul( $g_c, 100 ), $g_top ) )}" width="10" height="{div( mul( $g_c, 100 ), $g_top )}"/>{/foreach}
</svg>
</div>
<details class="exp-tag-chart__data"><summary>{'Show the data'|i18n( 'content/customtags' )}</summary>
<table class="exp-tag-data__table"><thead><tr><th scope="col">{'Range'|i18n( 'content/customtags' )}</th><th scope="col">{'Count'|i18n( 'content/customtags' )}</th></tr></thead><tbody>
{foreach $g_counts as $g_i => $g_c}{set $g_lo=sum( $g_min, mul( $g_i, $g_w ) )}<tr><th scope="row">{div( round( mul( $g_lo, 100 ) ), 100 )} &ndash; {div( round( mul( sum( $g_lo, $g_w ), 100 ) ), 100 )}</th><td>{$g_c}</td></tr>{/foreach}
</tbody></table></details>
{undef}
