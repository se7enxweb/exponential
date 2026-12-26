{* Vertical columns of the data family's charts (included by chart.tpl). $layout: single, grouped, stacked, percent,
   waterfall (each value a change from the running total; a row labelled "=" style totals are drawn from zero when
   $style is total-last), pareto (columns sorted as given plus the running share as a line), candle (open, high, low,
   close per row). The labels are text below the plot; the numbers are in the table under the chart. *}
{def $v_scale=0 $v_min=0 $v_sum=0 $v_i=0 $v_v=0 $v_y=0 $v_h=0 $v_w=0 $v_run=0 $v_top=0 $v_bot=0 $v_total=0 $v_pts='' $v_o=0 $v_c=0 $v_hi=0 $v_lo=0 $v_cols=$n}
{if $layout|eq( 'grouped' )}{set $v_cols=mul( $n, $k )}{/if}
{foreach $labels as $v_r => $v_label}
{set $v_sum=0}
{for 0 to sub( $k, 1 ) as $v_s}{set $v_i=sum( mul( $v_r, $k ), $v_s )}{set $v_v=$values[$v_i]}
{set $v_sum=sum( $v_sum, max( 0, $v_v ) ) $v_scale=max( $v_scale, $v_v ) $v_min=min( $v_min, $v_v )}{/for}
{if $layout|eq( 'stacked' )}{set $v_scale=max( $v_scale, $v_sum )}{/if}
{if or( $layout|eq( 'waterfall' ), $layout|eq( 'pareto' ) )}{set $v_i=mul( $v_r, $k )}{set $v_run=sum( $v_run, $values[$v_i] )}{set $v_scale=max( $v_scale, $v_run ) $v_min=min( $v_min, $v_run )}{/if}
{/foreach}
{if $layout|eq( 'pareto' )}{set $v_total=$v_run}{/if}
{if $layout|eq( 'percent' )}{set $v_scale=100 $v_min=0}{/if}
{if $layout|eq( 'candle' )}{set $v_min=$v_scale}{foreach $values as $v_x}{set $v_min=min( $v_min, $v_x )}{/foreach}{/if}
{if $v_min|gt( 0 )}{set $v_min=0}{/if}
{if $layout|eq( 'candle' )}{foreach $values as $v_x}{set $v_min=min( $v_min, $v_x )}{/foreach}{/if}
{set $v_h=sub( $v_scale, $v_min )}{if $v_h|le( 0 )}{set $v_h=1}{/if}
{set $v_run=0}
<div class="exp-tag-chart__columns exp-tag-chart__columns--{$layout}">
<svg class="exp-tag-chart__plot" viewBox="0 0 {mul( $v_cols, 10 )} 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
<line class="exp-tag-chart__axis-line" x1="0" y1="{div( mul( $v_scale, 100 ), $v_h )}" x2="{mul( $v_cols, 10 )}" y2="{div( mul( $v_scale, 100 ), $v_h )}"/>
{foreach $labels as $v_r => $v_label}
{set $v_sum=0 $v_y=0}
{for 0 to sub( $k, 1 ) as $v_s}{set $v_i=sum( mul( $v_r, $k ), $v_s )}{set $v_sum=sum( $v_sum, max( 0, $values[$v_i] ) )}{/for}
{if $layout|eq( 'candle' )}
{set $v_i=mul( $v_r, $k )}{set $v_o=$values[$v_i]}{set $v_i=sum( $v_i, 1 )}{set $v_hi=cond( $k|gt( 1 ), $values[$v_i], $v_o )}{set $v_i=sum( $v_i, 1 )}{set $v_lo=cond( $k|gt( 2 ), $values[$v_i], $v_o )}{set $v_i=sum( $v_i, 1 )}{set $v_c=cond( $k|gt( 3 ), $values[$v_i], $v_o )}
<line class="exp-tag-chart__stem" x1="{sum( mul( $v_r, 10 ), 5 )}" y1="{div( mul( sub( $v_scale, $v_hi ), 100 ), $v_h )}" x2="{sum( mul( $v_r, 10 ), 5 )}" y2="{div( mul( sub( $v_scale, $v_lo ), 100 ), $v_h )}"/>
<rect class="exp-tag-chart__bar {if $v_c|ge( $v_o )}exp-tag-chart__bar--up{else}exp-tag-chart__bar--down{/if}" x="{sum( mul( $v_r, 10 ), 2 )}" y="{div( mul( sub( $v_scale, max( $v_o, $v_c ) ), 100 ), $v_h )}" width="6" height="{max( 0.5, div( mul( abs( sub( $v_c, $v_o ) ), 100 ), $v_h ) )}"/>
{elseif or( $layout|eq( 'waterfall' ), $layout|eq( 'pareto' ) )}
{set $v_i=mul( $v_r, $k )}{set $v_v=$values[$v_i]}
{if $layout|eq( 'waterfall' )}{set $v_top=max( $v_run, sum( $v_run, $v_v ) ) $v_bot=min( $v_run, sum( $v_run, $v_v ) )}{else}{set $v_top=max( 0, $v_v ) $v_bot=0}{/if}
<rect class="exp-tag-chart__bar {if $v_v|lt( 0 )}exp-tag-chart__bar--down{else}exp-tag-chart__bar--up{/if}" x="{sum( mul( $v_r, 10 ), 1 )}" y="{div( mul( sub( $v_scale, $v_top ), 100 ), $v_h )}" width="8" height="{max( 0.5, div( mul( sub( $v_top, $v_bot ), 100 ), $v_h ) )}"/>
{set $v_run=sum( $v_run, $v_v )}
{if $layout|eq( 'pareto' )}{set $v_pts=concat( $v_pts, sum( mul( $v_r, 10 ), 5 ), ',', sub( 100, cond( $v_total|gt( 0 ), div( mul( $v_run, 100 ), $v_total ), 0 ) ), ' ' )}{/if}
{else}
{for 0 to sub( $k, 1 ) as $v_s}
{set $v_i=sum( mul( $v_r, $k ), $v_s )}{set $v_v=max( 0, $values[$v_i] )}
{if $layout|eq( 'single' )}{if $v_s|eq( 0 )}<rect class="exp-tag-chart__bar exp-tag-chart__seg--0" x="{sum( mul( $v_r, 10 ), 1 )}" y="{div( mul( sub( $v_scale, $v_v ), 100 ), $v_h )}" width="8" height="{div( mul( $v_v, 100 ), $v_h )}"/>{/if}
{elseif $layout|eq( 'grouped' )}<rect class="exp-tag-chart__bar exp-tag-chart__seg--{mod( $v_s, 8 )}" x="{sum( mul( sum( mul( $v_r, $k ), $v_s ), 10 ), 1 )}" y="{div( mul( sub( $v_scale, $v_v ), 100 ), $v_h )}" width="8" height="{div( mul( $v_v, 100 ), $v_h )}"/>
{else}{if $layout|eq( 'percent' )}{set $v_w=cond( $v_sum|gt( 0 ), div( mul( $v_v, 100 ), $v_sum ), 0 )}{else}{set $v_w=div( mul( $v_v, 100 ), $v_h )}{/if}{set $v_y=sum( $v_y, $v_w )}<rect class="exp-tag-chart__bar exp-tag-chart__seg--{mod( $v_s, 8 )}" x="{sum( mul( $v_r, 10 ), 1 )}" y="{sub( 100, $v_y )}" width="8" height="{$v_w}"/>
{/if}
{/for}
{/if}
{/foreach}
{if $v_pts|ne( '' )}<polyline class="exp-tag-chart__line exp-tag-chart__line--secondary" points="{$v_pts|trim}" vector-effect="non-scaling-stroke"/>{/if}
</svg>
<ol class="exp-tag-chart__axis exp-tag-chart__axis--{$layout}">{foreach $labels as $v_r => $v_label}<li>{if $v_label|ne( '' )}{$v_label|wash}{else}{sum( $v_r, 1 )}{/if}</li>{/foreach}</ol>
</div>
{if and( $series|count|gt( 1 ), or( $layout|eq( 'grouped' ), $layout|eq( 'stacked' ), $layout|eq( 'percent' ) ) )}{include uri='design:content/datatype/view/ezxmltags/customtag/data/legend.tpl' series=$series}{/if}
{undef}
