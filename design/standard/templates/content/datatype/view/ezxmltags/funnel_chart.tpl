{* Library tag funnel_chart (content.ini [funnel_chart], data family): Shows how many remain at each stage of a process, such as visitors who become customers.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/funnel_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-funnel-chart exp-tag-data exp-tag-data--chart" data-exp-tag="funnel_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='hbar' layout='single' style='funnel' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
