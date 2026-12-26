{* A heat map (included by chart.tpl): the rows and value columns as a table whose cells are shaded in six steps from
   the smallest to the largest value. The numbers stay in the cells, so the shading only adds to them. *}
{def $hm_min=0 $hm_max=0 $hm_i=0 $hm_lvl=0 $hm_first=true()}
{foreach $values as $hm_v}{if $hm_first}{set $hm_min=$hm_v $hm_max=$hm_v $hm_first=false()}{/if}{set $hm_min=min( $hm_min, $hm_v ) $hm_max=max( $hm_max, $hm_v )}{/foreach}
<table class="exp-tag-data__table exp-tag-chart__heat">
<thead><tr><td></td>{for 0 to sub( $k, 1 ) as $hm_s}<th scope="col">{if is_set( $series[$hm_s] )}{$series[$hm_s]|wash}{else}{sum( $hm_s, 1 )}{/if}</th>{/for}</tr></thead>
<tbody>{foreach $labels as $hm_r => $hm_label}<tr><th scope="row">{if $hm_label|ne( '' )}{$hm_label|wash}{else}{sum( $hm_r, 1 )}{/if}</th>{for 0 to sub( $k, 1 ) as $hm_s}{set $hm_i=sum( mul( $hm_r, $k ), $hm_s )}{set $hm_lvl=cond( $hm_max|gt( $hm_min ), round( div( mul( sub( $values[$hm_i], $hm_min ), 5 ), sub( $hm_max, $hm_min ) ) ), 0 )}<td class="exp-tag-chart__heat-cell exp-tag-chart__heat-cell--{$hm_lvl}">{$values[$hm_i]|wash}</td>{/for}</tr>
{/foreach}</tbody>
</table>
{undef}
