{* Library tag pareto_chart (content.ini [pareto_chart], data family): Shows causes as columns from largest to smallest with their running share, to find the few that matter most.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/pareto_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-pareto-chart exp-tag-data exp-tag-data--chart" data-exp-tag="pareto_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='vbar' layout='pareto' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
