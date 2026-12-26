{* Library tag waterfall_chart (content.ini [waterfall_chart], data family): Shows how a starting value is changed by a series of increases and decreases to its end value.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/waterfall_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-waterfall-chart exp-tag-data exp-tag-data--chart" data-exp-tag="waterfall_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='vbar' layout='waterfall' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
