{* Library tag likert_chart (content.ini [likert_chart], data family): Shows answers on an agreement scale as bars that spread left for disagreement and right for agreement.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/likert_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-likert-chart exp-tag-data exp-tag-data--chart" data-exp-tag="likert_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='hbar' layout='diverging' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
