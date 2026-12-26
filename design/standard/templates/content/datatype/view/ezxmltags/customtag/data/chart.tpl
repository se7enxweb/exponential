{* Shared base template of the chart tags of the data family (bar_chart, line_chart, pie_chart ...).
   Reads the rows from the tag's data attribute ("Label=1,2;Label=3,4": rows by ";", the label by "=", the values by
   ",") or, when the tag has a source address, from fetch( 'customtag', 'data' ) (allowed hosts only, cached), and
   draws the chart named by $mode with server-side SVG: no JavaScript, no inline style. The figure's numbers are
   always in the table below it, so the chart is a picture of data the reader can also read.
   Parameters: $customtag, $mode (hbar, vbar, line, pie, scatter, heat), $layout (single, grouped, stacked,
   percent), $style (a style of the mode), $dataonly (true: only the table, for e-mail). *}
{def $exp_l=array() $exp_raw=array() $exp_v=array() $exp_k=0 $exp_n=0 $exp_parts=array() $exp_cells=array()
$exp_err='' $exp_when=0 $exp_lf='' $exp_vf=array() $exp_src='' $exp_x=0 $exp_series=array() $exp_txt=''}
{if and( is_set( $customtag.value.source ), $customtag.value.source|ne( '' ) )}
{def $exp_fetch=fetch( 'customtag', 'data', hash( 'url', $customtag.value.source, 'format', $customtag.value.format, 'path', $customtag.value.path ) )}
{set $exp_err=$exp_fetch.error $exp_when=$exp_fetch.fetched}
{if $exp_fetch.columns|count|gt( 0 )}
{set $exp_lf=cond( $customtag.value.label_field|ne( '' ), $customtag.value.label_field, $exp_fetch.columns[0] )}
{if $customtag.value.value_fields|ne( '' )}
{foreach $customtag.value.value_fields|explode( ',' ) as $exp_f}{set $exp_vf=$exp_vf|append( $exp_f|trim )}{/foreach}
{else}
{foreach $exp_fetch.columns as $exp_f}{if $exp_f|ne( $exp_lf )}{set $exp_vf=$exp_vf|append( $exp_f )}{/if}{/foreach}
{/if}
{foreach $exp_fetch.rows as $exp_row}
{set $exp_l=$exp_l|append( cond( is_set( $exp_row[$exp_lf] ), $exp_row[$exp_lf], '' ) )}
{set $exp_txt=''}
{foreach $exp_vf as $exp_i => $exp_f}{if $exp_i|gt( 0 )}{set $exp_txt=concat( $exp_txt, ',' )}{/if}{set $exp_txt=concat( $exp_txt, cond( is_set( $exp_row[$exp_f] ), $exp_row[$exp_f]|explode( ',' )|implode( '' ), '' ) )}{/foreach}
{set $exp_raw=$exp_raw|append( $exp_txt )}
{/foreach}
{if $customtag.value.series|eq( '' )}{set $exp_series=$exp_vf}{/if}
{/if}
{undef $exp_fetch}
{else}
{foreach $customtag.value.data|explode( ';' ) as $exp_row}
{if $exp_row|trim|ne( '' )}
{set $exp_parts=$exp_row|explode( '=' )}
{if $exp_parts|count|gt( 1 )}
{set $exp_l=$exp_l|append( $exp_parts[0]|trim ) $exp_raw=$exp_raw|append( $exp_parts[1]|trim )}
{else}
{set $exp_l=$exp_l|append( '' ) $exp_raw=$exp_raw|append( $exp_parts[0]|trim )}
{/if}
{/if}
{/foreach}
{/if}
{if $customtag.value.series|ne( '' )}
{foreach $customtag.value.series|explode( ',' ) as $exp_f}{set $exp_series=$exp_series|append( $exp_f|trim )}{/foreach}
{/if}
{* the number of values per row: the most any row has *}
{foreach $exp_raw as $exp_r}{set $exp_k=max( $exp_k, $exp_r|explode( ',' )|count )}{/foreach}
{set $exp_n=$exp_raw|count}
{foreach $exp_raw as $exp_r}
{set $exp_parts=$exp_r|explode( ',' )}
{for 0 to sub( $exp_k, 1 ) as $exp_i}
{set $exp_x=0}
{if is_set( $exp_parts[$exp_i] )}{set $exp_x=$exp_parts[$exp_i]|trim}{/if}
{if $exp_x|is_numeric}{set $exp_v=$exp_v|append( $exp_x|float )}{else}{set $exp_v=$exp_v|append( 0 )}{/if}
{/for}
{/foreach}
{if $exp_n|eq( 0 )}
<p class="exp-tag-chart__empty">{'There is no data to show.'|i18n( 'content/customtags' )}</p>
{else}
{if and( $mode|eq( 'histogram' ), $dataonly|not )}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart_histogram.tpl' customtag=$customtag values=$exp_v bins=cond( is_set( $customtag.value.bins ), $customtag.value.bins, 10 )}
{else}
{if $dataonly|not}
{include uri=concat( 'design:content/datatype/view/ezxmltags/customtag/data/chart_', $mode, '.tpl' ) customtag=$customtag labels=$exp_l values=$exp_v k=$exp_k n=$exp_n series=$exp_series layout=$layout style=$style}
<details class="exp-tag-chart__data"><summary>{'Show the data'|i18n( 'content/customtags' )}</summary>
{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/table.tpl' customtag=$customtag labels=$exp_l values=$exp_v raw=$exp_raw k=$exp_k series=$exp_series}
{if $dataonly|not}</details>{/if}
{/if}
{/if}
{if $exp_err|ne( '' )}<p class="exp-tag-data__error">{'The data source could not be read.'|i18n( 'content/customtags' )}</p>{/if}
{if $exp_when|gt( 0 )}<p class="exp-tag-data__asof">{'Data as of %date'|i18n( 'content/customtags', , hash( '%date', $exp_when|l10n( 'shortdatetime' ) ) )}</p>{/if}
{undef}
