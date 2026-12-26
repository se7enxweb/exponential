{* Parts of a whole (included by chart.tpl): the first value of each row as its share of the total.
   $style: pie, donut, waffle (a 10 by 10 grid of squares) or bar (one bar of segments). The legend lists every part
   with its value and its share, so the chart reads without the picture. *}
{def $p_total=0 $p_i=0 $p_v=0 $p_pct=0 $p_off=25 $p_cells=0 $p_cell=0 $p_x=0 $p_r=0 $p_seg=0 $p_acc=0 $p_unit=''}
{if is_set( $customtag.attr.unit )}{set $p_unit=$customtag.attr.unit}{/if}
{foreach $labels as $p_row => $p_label}{set $p_i=mul( $p_row, $k )}{set $p_total=sum( $p_total, max( 0, $values[$p_i] ) )}{/foreach}
{if $p_total|le( 0 )}{set $p_total=1}{/if}
<div class="exp-tag-chart__parts exp-tag-chart__parts--{$style}">
{if $style|eq( 'waffle' )}
<svg class="exp-tag-chart__plot exp-tag-chart__plot--square" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
{set $p_seg=0 $p_acc=0}{set $p_i=0}{set $p_acc=div( mul( max( 0, $values[0] ), 100 ), $p_total )}
{for 0 to 99 as $p_cell}{while and( $p_cell|ge( round( $p_acc ) ), $p_seg|lt( sub( $n, 1 ) ) )}{set $p_seg=inc( $p_seg )}{set $p_i=mul( $p_seg, $k )}{set $p_acc=sum( $p_acc, div( mul( max( 0, $values[$p_i] ), 100 ), $p_total ) )}{/while}<rect class="exp-tag-chart__cell exp-tag-chart__seg--{mod( $p_seg, 8 )}" x="{sum( mul( mod( $p_cell, 10 ), 10 ), 1 )}" y="{sum( mul( floor( div( $p_cell, 10 ) ), 10 ), 1 )}" width="8" height="8" rx="1"/>{/for}
</svg>
{elseif $style|eq( 'bar' )}
<svg class="exp-tag-chart__track exp-tag-chart__track--wide" viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true" focusable="false">
{set $p_x=0}{foreach $labels as $p_row => $p_label}{set $p_i=mul( $p_row, $k )}{set $p_pct=div( mul( max( 0, $values[$p_i] ), 100 ), $p_total )}<rect class="exp-tag-chart__bar exp-tag-chart__seg--{mod( $p_row, 8 )}" x="{$p_x}" y="0" width="{$p_pct}" height="10"/>{set $p_x=sum( $p_x, $p_pct )}{/foreach}
</svg>
{else}
<svg class="exp-tag-chart__plot exp-tag-chart__plot--square" viewBox="0 0 42 42" aria-hidden="true" focusable="false">
{foreach $labels as $p_row => $p_label}{set $p_i=mul( $p_row, $k )}{set $p_pct=div( mul( max( 0, $values[$p_i] ), 100 ), $p_total )}<circle class="exp-tag-chart__slice exp-tag-chart__seg--{mod( $p_row, 8 )}{if $style|eq( 'donut' )} exp-tag-chart__slice--donut{/if}" cx="21" cy="21" r="15.915" fill="none" stroke-width="{if $style|eq( 'donut' )}6{else}31.83{/if}" stroke-dasharray="{$p_pct} {sub( 100, $p_pct )}" stroke-dashoffset="{$p_off}"/>{set $p_off=sub( $p_off, $p_pct )}{/foreach}
</svg>
{/if}
<ul class="exp-tag-chart__legend exp-tag-chart__legend--parts">{foreach $labels as $p_row => $p_label}{set $p_i=mul( $p_row, $k )}<li><span class="exp-tag-chart__swatch exp-tag-chart__seg--{mod( $p_row, 8 )}" aria-hidden="true"></span>{if $p_label|ne( '' )}{$p_label|wash}{else}{sum( $p_row, 1 )}{/if}: {$values[$p_i]|wash}{if $p_unit|ne( '' )} {$p_unit}{/if} ({div( round( mul( div( mul( max( 0, $values[$p_i] ), 100 ), $p_total ), 10 ) ), 10 )} %)</li>{/foreach}</ul>
</div>
{undef}
