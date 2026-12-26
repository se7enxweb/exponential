{* Lines of the data family's charts (included by chart.tpl): a line per value column, the labels along the axis.
   $look: line, area (filled below the first line), step (horizontal then vertical), spark (no axis, no labels:
   the word-sized form of sparkline), slope (a line per row from its first value to its second). *}
{def $l_max=0 $l_min=0 $l_i=0 $l_x=0 $l_y=0 $l_pts='' $l_prev='' $l_span=0 $l_step=0 $l_slope=$look|eq( 'slope' )}
{foreach $values as $l_v}{set $l_max=max( $l_max, $l_v ) $l_min=min( $l_min, $l_v )}{/foreach}
{if and( $look|ne( 'spark' ), $l_min|gt( 0 ) )}{set $l_min=0}{/if}
{set $l_span=sub( $l_max, $l_min )}{if $l_span|le( 0 )}{set $l_span=1}{/if}
{set $l_step=cond( $n|gt( 1 ), div( 100, sub( $n, 1 ) ), 0 )}
<{if $look|eq( 'spark' )}span{else}div{/if} class="exp-tag-chart__lines exp-tag-chart__lines--{$look}">
<svg class="exp-tag-chart__plot{if $look|eq( 'spark' )} exp-tag-chart__plot--spark{/if}" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
{if $l_slope}
{foreach $labels as $l_r => $l_label}{set $l_i=mul( $l_r, $k )}{set $l_y=div( mul( sub( $l_max, $values[$l_i] ), 100 ), $l_span )}{if $k|gt( 1 )}{set $l_i=sum( $l_i, 1 )}{/if}<line class="exp-tag-chart__line exp-tag-chart__seg--{mod( $l_r, 8 )}" x1="5" y1="{$l_y}" x2="95" y2="{div( mul( sub( $l_max, $values[$l_i] ), 100 ), $l_span )}" vector-effect="non-scaling-stroke"/>
{/foreach}
{else}
{for 0 to sub( $k, 1 ) as $l_s}
{set $l_pts='' $l_prev=''}
{foreach $labels as $l_r => $l_label}{set $l_i=sum( mul( $l_r, $k ), $l_s )}{set $l_x=cond( $n|gt( 1 ), mul( $l_r, $l_step ), 50 ) $l_y=div( mul( sub( $l_max, $values[$l_i] ), 100 ), $l_span )}{if and( $look|eq( 'step' ), $l_prev|ne( '' ) )}{set $l_pts=concat( $l_pts, $l_x, ',', $l_prev, ' ' )}{/if}{set $l_pts=concat( $l_pts, $l_x, ',', $l_y, ' ' ) $l_prev=$l_y}{/foreach}
{if and( $look|eq( 'area' ), $l_s|eq( 0 ) )}<polygon class="exp-tag-chart__area exp-tag-chart__seg--0" points="0,100 {$l_pts|trim} 100,100"/>{/if}
<polyline class="exp-tag-chart__line exp-tag-chart__seg--{mod( $l_s, 8 )}" points="{$l_pts|trim}" vector-effect="non-scaling-stroke"/>
{/for}
{/if}
</svg>
{if $look|ne( 'spark' )}
{if $l_slope}<p class="exp-tag-chart__axis exp-tag-chart__axis--slope"><span>{if is_set( $series[0] )}{$series[0]|wash}{/if}</span><span>{if is_set( $series[1] )}{$series[1]|wash}{/if}</span></p>
{else}<ol class="exp-tag-chart__axis exp-tag-chart__axis--line">{foreach $labels as $l_r => $l_label}<li>{if $l_label|ne( '' )}{$l_label|wash}{else}{sum( $l_r, 1 )}{/if}</li>{/foreach}</ol>{/if}
{/if}
</{if $look|eq( 'spark' )}span{else}div{/if}>
{if and( $look|ne( 'spark' ), $series|count|gt( 1 ), $l_slope|not )}{include uri='design:content/datatype/view/ezxmltags/customtag/data/legend.tpl' series=$series}{/if}
{if $l_slope}{include uri='design:content/datatype/view/ezxmltags/customtag/data/legend.tpl' series=$labels}{/if}
{undef}
