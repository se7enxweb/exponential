{* Library tag scatter_plot (content.ini [scatter_plot], data family): Shows the relation between two measures as points, with an optional third measure as the size of the point.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/scatter_plot.md). Override per design. *}
<figure class="exp-tag exp-tag-scatter-plot exp-tag-data exp-tag-data--chart" data-exp-tag="scatter_plot"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='scatter' layout='single' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
