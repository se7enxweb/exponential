{* Library tag pie_chart (content.ini [pie_chart], data family): Shows how parts make up a whole, as a pie, a donut, a grid of squares or one segmented bar.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/pie_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-pie-chart exp-tag-data exp-tag-data--chart" data-exp-tag="pie_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='pie' layout='single' style=$customtag.value.style dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
