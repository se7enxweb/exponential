{* Library tag population_pyramid (content.ini [population_pyramid], data family): Shows two groups by age band as bars to the left and right of a middle line.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/population_pyramid.md). Override per design. *}
<figure class="exp-tag exp-tag-population-pyramid exp-tag-data exp-tag-data--chart" data-exp-tag="population_pyramid"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='hbar' layout='diverging' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
