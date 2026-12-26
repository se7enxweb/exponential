{* Points of the data family's charts (included by chart.tpl): each row is a point at x (first value) and y (second
   value); a third value sets the size of the point (a bubble chart). The labels are listed in the table. *}
{def $s_xmin=0 $s_xmax=0 $s_ymin=0 $s_ymax=0 $s_zmax=0 $s_i=0 $s_x=0 $s_y=0 $s_z=0 $s_first=true()}
{foreach $labels as $s_r => $s_label}{set $s_i=mul( $s_r, $k )}{set $s_x=$values[$s_i]}{set $s_i=sum( $s_i, 1 )}{set $s_y=cond( $k|gt( 1 ), $values[$s_i], 0 )}
{if $s_first}{set $s_xmin=$s_x $s_xmax=$s_x $s_ymin=$s_y $s_ymax=$s_y $s_first=false()}{/if}
{set $s_xmin=min( $s_xmin, $s_x ) $s_xmax=max( $s_xmax, $s_x ) $s_ymin=min( $s_ymin, $s_y ) $s_ymax=max( $s_ymax, $s_y )}
{if $k|gt( 2 )}{set $s_i=sum( $s_i, 1 )}{set $s_zmax=max( $s_zmax, $values[$s_i] )}{/if}{/foreach}
{if $s_xmax|eq( $s_xmin )}{set $s_xmax=sum( $s_xmin, 1 )}{/if}{if $s_ymax|eq( $s_ymin )}{set $s_ymax=sum( $s_ymin, 1 )}{/if}
<div class="exp-tag-chart__points">
<svg class="exp-tag-chart__plot exp-tag-chart__plot--square" viewBox="-5 -5 110 110" aria-hidden="true" focusable="false">
<line class="exp-tag-chart__axis-line" x1="0" y1="100" x2="100" y2="100"/><line class="exp-tag-chart__axis-line" x1="0" y1="0" x2="0" y2="100"/>
{foreach $labels as $s_r => $s_label}{set $s_i=mul( $s_r, $k )}{set $s_x=$values[$s_i]}{set $s_i=sum( $s_i, 1 )}{set $s_y=cond( $k|gt( 1 ), $values[$s_i], 0 )}{set $s_z=2}{if and( $k|gt( 2 ), $s_zmax|gt( 0 ) )}{set $s_i=sum( $s_i, 1 )}{set $s_z=sum( 1.5, div( mul( max( 0, $values[$s_i] ), 8 ), $s_zmax ) )}{/if}<circle class="exp-tag-chart__point exp-tag-chart__seg--0" cx="{div( mul( sub( $s_x, $s_xmin ), 100 ), sub( $s_xmax, $s_xmin ) )}" cy="{sub( 100, div( mul( sub( $s_y, $s_ymin ), 100 ), sub( $s_ymax, $s_ymin ) ) )}" r="{$s_z}"/>
{/foreach}
</svg>
<p class="exp-tag-chart__range">{if is_set( $series[0] )}{$series[0]|wash}{else}x{/if}: {$s_xmin|wash} &ndash; {$s_xmax|wash} · {if is_set( $series[1] )}{$series[1]|wash}{else}y{/if}: {$s_ymin|wash} &ndash; {$s_ymax|wash}</p>
</div>
{undef}
