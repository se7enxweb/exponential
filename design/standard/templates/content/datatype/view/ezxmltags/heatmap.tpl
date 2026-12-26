{* Library tag heatmap (content.ini [heatmap], data family): Shows a grid of values with cells shaded from the smallest to the largest value.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/heatmap.md). Override per design. *}
<figure class="exp-tag exp-tag-heatmap exp-tag-data exp-tag-data--chart" data-exp-tag="heatmap"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='heat' layout='single' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
