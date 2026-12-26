{* Horizontal bars of the data family's charts (included by chart.tpl): a row per label, a bar per value.
   $layout: single (the first value), grouped (a bar per value), stacked (the values end to end), percent (stacked,
   as shares of the row), span (from the first value to the second: ranges, schedules), diverging (the first half
   of the values to the left of the middle, the rest to the right: population pyramids, survey scales).
   $style: bar, lollipop, dot, funnel (bars centred). Shapes are SVG attributes, never inline style. *}
{def $h_scale=0 $h_min=0 $h_max=0 $h_sum=0 $h_i=0 $h_v=0 $h_x=0 $h_w=0 $h_half=0 $h_left=0 $h_right=0 $h_ys=1 $h_unit='' $h_x2=0}
{if is_set( $customtag.attr.unit )}{set $h_unit=$customtag.attr.unit}{/if}
{set $h_half=cond( $layout|eq( 'diverging' ), floor( div( $k, 2 ) ), 0 )}
{if $h_half|lt( 1 )}{set $h_half=1}{/if}
{foreach $labels as $h_r => $h_label}
{set $h_sum=0 $h_left=0 $h_right=0}
{for 0 to sub( $k, 1 ) as $h_s}
{set $h_i=sum( mul( $h_r, $k ), $h_s ) $h_v=max( 0, $values[$h_i] )}
{set $h_sum=sum( $h_sum, $h_v )}
{if $h_s|lt( $h_half )}{set $h_left=sum( $h_left, $h_v )}{else}{set $h_right=sum( $h_right, $h_v )}{/if}
{if and( $h_r|eq( 0 ), $h_s|eq( 0 ) )}{set $h_min=$values[$h_i] $h_max=$values[$h_i]}{/if}{set $h_min=min( $h_min, $values[$h_i] )}
{set $h_max=max( $h_max, $values[$h_i] )}
{/for}
{if $layout|eq( 'stacked' )}{set $h_scale=max( $h_scale, $h_sum )}
{elseif $layout|eq( 'diverging' )}{set $h_scale=max( $h_scale, $h_left, $h_right )}
{elseif $layout|eq( 'single' )}{set $h_i=mul( $h_r, $k )}{set $h_scale=max( $h_scale, max( 0, $values[$h_i] ) )}
{else}{set $h_scale=max( $h_scale, $h_max )}{/if}
{/foreach}
{if $layout|eq( 'percent' )}{set $h_scale=100}{/if}
{if $layout|eq( 'span' )}{set $h_scale=sub( $h_max, $h_min )}{/if}
{if $h_scale|le( 0 )}{set $h_scale=1}{/if}
{if $layout|eq( 'grouped' )}{set $h_ys=$k}{/if}
<ul class="exp-tag-chart__bars exp-tag-chart__bars--{$layout} exp-tag-chart__bars--{$style}">
{foreach $labels as $h_r => $h_label}
{set $h_sum=0 $h_x=0 $h_left=0 $h_right=0}
{for 0 to sub( $k, 1 ) as $h_s}{set $h_i=sum( mul( $h_r, $k ), $h_s )}{set $h_sum=sum( $h_sum, max( 0, $values[$h_i] ) )}{/for}
<li class="exp-tag-chart__row"><span class="exp-tag-chart__label">{if $h_label|ne( '' )}{$h_label|wash}{else}{sum( $h_r, 1 )}{/if}</span><svg class="exp-tag-chart__track" viewBox="0 0 100 {mul( $h_ys, 10 )}" preserveAspectRatio="none" aria-hidden="true" focusable="false">
{if $layout|eq( 'diverging' )}<line class="exp-tag-chart__axis-line" x1="50" y1="0" x2="50" y2="10"/>{/if}
{for 0 to sub( $k, 1 ) as $h_s}
{set $h_i=sum( mul( $h_r, $k ), $h_s ) $h_v=max( 0, $values[$h_i] )}
{if $layout|eq( 'single' )}{if $h_s|eq( 0 )}{set $h_w=div( mul( $h_v, 100 ), $h_scale )}
{if $style|eq( 'funnel' )}<rect class="exp-tag-chart__bar exp-tag-chart__seg--0" x="{div( sub( 100, $h_w ), 2 )}" y="0" width="{$h_w}" height="10"/>
{elseif $style|eq( 'lollipop' )}<line class="exp-tag-chart__stem" x1="0" y1="5" x2="{$h_w}" y2="5"/><rect class="exp-tag-chart__dot exp-tag-chart__seg--0" x="{max( 0, sub( $h_w, 2 ) )}" y="2" width="2" height="6" rx="1"/>
{elseif $style|eq( 'dot' )}<line class="exp-tag-chart__stem exp-tag-chart__stem--light" x1="0" y1="5" x2="100" y2="5"/><rect class="exp-tag-chart__dot exp-tag-chart__seg--0" x="{max( 0, sub( $h_w, 2 ) )}" y="2" width="2" height="6" rx="1"/>
{else}<rect class="exp-tag-chart__bar exp-tag-chart__seg--0" x="0" y="0" width="{$h_w}" height="10"/>{/if}{/if}
{elseif $layout|eq( 'grouped' )}<rect class="exp-tag-chart__bar exp-tag-chart__seg--{mod( $h_s, 8 )}" x="0" y="{mul( $h_s, 10 )}" width="{div( mul( $h_v, 100 ), $h_scale )}" height="9"/>
{elseif $layout|eq( 'span' )}{if $h_s|eq( 0 )}{set $h_x=div( mul( sub( $values[$h_i], $h_min ), 100 ), $h_scale )}{if $k|gt( 1 )}{set $h_x2=sum( $h_i, 1 )}{set $h_w=div( mul( sub( $values[$h_x2], $values[$h_i] ), 100 ), $h_scale )}{else}{set $h_w=1}{/if}<rect class="exp-tag-chart__bar exp-tag-chart__seg--0" x="{$h_x}" y="1" width="{max( 1, $h_w )}" height="8" rx="1"/>{/if}
{elseif $layout|eq( 'diverging' )}{set $h_w=div( mul( $h_v, 50 ), $h_scale )}{if $h_s|lt( $h_half )}{set $h_left=sum( $h_left, $h_w )}<rect class="exp-tag-chart__bar exp-tag-chart__seg--{mod( $h_s, 8 )}" x="{sub( 50, $h_left )}" y="0" width="{$h_w}" height="10"/>{else}<rect class="exp-tag-chart__bar exp-tag-chart__seg--{mod( $h_s, 8 )}" x="{sum( 50, $h_right )}" y="0" width="{$h_w}" height="10"/>{set $h_right=sum( $h_right, $h_w )}{/if}
{else}{if $layout|eq( 'percent' )}{set $h_w=cond( $h_sum|gt( 0 ), div( mul( $h_v, 100 ), $h_sum ), 0 )}{else}{set $h_w=div( mul( $h_v, 100 ), $h_scale )}{/if}<rect class="exp-tag-chart__bar exp-tag-chart__seg--{mod( $h_s, 8 )}" x="{$h_x}" y="0" width="{$h_w}" height="10"/>{set $h_x=sum( $h_x, $h_w )}
{/if}
{/for}
</svg><span class="exp-tag-chart__value">{for 0 to sub( $k, 1 ) as $h_s}{if or( $h_s|eq( 0 ), $layout|ne( 'single' ) )}{set $h_i=sum( mul( $h_r, $k ), $h_s )}{if $h_s|gt( 0 )}{if $layout|eq( 'span' )} &ndash; {else} / {/if}{/if}{$values[$h_i]|wash}{/if}{/for}{if $h_unit|ne( '' )} {$h_unit}{/if}</span></li>
{/foreach}
</ul>
{if and( $series|count|gt( 1 ), $layout|ne( 'single' ) )}{include uri='design:content/datatype/view/ezxmltags/customtag/data/legend.tpl' series=$series}{/if}
{undef}
