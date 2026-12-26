{* Library tag slope_chart (content.ini [slope_chart], data family): Compares each category at two points, such as two years, with a line from the first value to the second.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/slope_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-slope-chart exp-tag-data exp-tag-data--chart" data-exp-tag="slope_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='line' layout='single' style='slope' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
