{* Library tag range_chart (content.ini [range_chart], data family): Shows the span from a low to a high value for each category, such as daily temperatures.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/range_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-range-chart exp-tag-data exp-tag-data--chart" data-exp-tag="range_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='hbar' layout='span' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
