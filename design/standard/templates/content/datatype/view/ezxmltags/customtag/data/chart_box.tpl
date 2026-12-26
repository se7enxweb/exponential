{* Box plots (included by chart.tpl): per row the minimum, lower quartile, median, upper quartile and maximum, drawn on
   one scale for all rows. The five numbers are printed next to each box. *}
{def $b_min=0 $b_max=0 $b_i=0 $b_q=array() $b_first=true() $b_span=1}
{foreach $values as $b_v}{if $b_first}{set $b_min=$b_v $b_max=$b_v $b_first=false()}{/if}{set $b_min=min( $b_min, $b_v ) $b_max=max( $b_max, $b_v )}{/foreach}
{set $b_span=sub( $b_max, $b_min )}{if $b_span|le( 0 )}{set $b_span=1}{/if}
<ul class="exp-tag-chart__bars exp-tag-chart__bars--box">
{foreach $labels as $b_r => $b_label}
{set $b_q=array()}{for 0 to 4 as $b_s}{set $b_i=sum( mul( $b_r, $k ), min( $b_s, sub( $k, 1 ) ) )}{set $b_q=$b_q|append( div( mul( sub( $values[$b_i], $b_min ), 100 ), $b_span ) )}{/for}
<li class="exp-tag-chart__row"><span class="exp-tag-chart__label">{if $b_label|ne( '' )}{$b_label|wash}{else}{sum( $b_r, 1 )}{/if}</span><svg class="exp-tag-chart__track" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true" focusable="false"><line class="exp-tag-chart__stem" x1="{$b_q[0]}" y1="5" x2="{$b_q[4]}" y2="5" vector-effect="non-scaling-stroke"/><rect class="exp-tag-chart__bar exp-tag-chart__seg--0" x="{$b_q[1]}" y="1" width="{max( 0.5, sub( $b_q[3], $b_q[1] ) )}" height="8"/><line class="exp-tag-chart__median" x1="{$b_q[2]}" y1="0" x2="{$b_q[2]}" y2="10" vector-effect="non-scaling-stroke"/></svg><span class="exp-tag-chart__value">{for 0 to sub( $k, 1 ) as $b_s}{set $b_i=sum( mul( $b_r, $k ), $b_s )}{if $b_s|gt( 0 )} / {/if}{$values[$b_i]|wash}{/for}</span></li>
{/foreach}
</ul>
{undef}
