{* Shared base template of the data family: the rows of a chart as a table (labels in the first column, a column per
   value). Used under every chart, and alone in e-mail and print. Parameters: $customtag, $labels, $values (flat,
   $k per row), $k, $series (column names). Every value is printed with |wash. *}
{def $exp_t_i=0 $exp_t_unit=''}
{if is_set( $customtag.attr.unit )}{set $exp_t_unit=$customtag.attr.unit}{/if}
<table class="exp-tag-data__table">
{if and( is_set( $customtag.attr.title ), $customtag.attr.title|ne( '' ) )}<caption>{$customtag.attr.title}</caption>{/if}
<thead><tr><th scope="col">{'Label'|i18n( 'content/customtags' )}</th>{for 0 to sub( $k, 1 ) as $exp_t_s}<th scope="col">{if is_set( $series[$exp_t_s] )}{$series[$exp_t_s]|wash}{else}{'Value'|i18n( 'content/customtags' )}{if $k|gt( 1 )} {sum( $exp_t_s, 1 )}{/if}{/if}</th>{/for}</tr></thead>
<tbody>
{foreach $labels as $exp_t_r => $exp_t_label}<tr><th scope="row">{if $exp_t_label|ne( '' )}{$exp_t_label|wash}{else}{sum( $exp_t_r, 1 )}{/if}</th>{for 0 to sub( $k, 1 ) as $exp_t_s}{set $exp_t_i=sum( mul( $exp_t_r, $k ), $exp_t_s )}<td>{$values[$exp_t_i]|wash}{if $exp_t_unit|ne( '' )} {$exp_t_unit}{/if}</td>{/for}</tr>
{/foreach}
</tbody>
</table>
{undef}
