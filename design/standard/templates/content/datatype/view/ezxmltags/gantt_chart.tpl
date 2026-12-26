{* Library tag gantt_chart (content.ini [gantt_chart], data family): Shows tasks of a plan as bars from their start to their end on one time scale.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/gantt_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-gantt-chart exp-tag-data exp-tag-data--chart" data-exp-tag="gantt_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='hbar' layout='span' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
