{* Library tag sparkline (content.ini [sparkline], data family): A word-sized line chart inside a sentence that shows the trend of a few values.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/sparkline.md). Override per design. *}
<span class="exp-tag exp-tag-sparkline exp-tag-data exp-tag-data--chart" data-exp-tag="sparkline">
{def $sp_v=array() $sp_x=0}
{foreach $customtag.value.values|explode( ',' ) as $sp_s}{set $sp_x=$sp_s|trim}{if $sp_x|is_numeric}{set $sp_v=$sp_v|append( $sp_x|float )}{/if}{/foreach}
{if $sp_v|count|gt( 1 )}{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart_line.tpl' customtag=$customtag labels=$sp_v values=$sp_v k=1 n=$sp_v|count series=array() layout='single' style='spark'}{/if}<span class="exp-tag-data__sr">{$customtag.attr.label}</span>
{undef}
</span>{$customtag.assets}
