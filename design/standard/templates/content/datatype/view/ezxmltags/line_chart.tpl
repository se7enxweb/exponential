{* Library tag line_chart (content.ini [line_chart], data family): Shows how one or more values change over an ordered sequence such as time.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/line_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-line-chart exp-tag-data exp-tag-data--chart" data-exp-tag="line_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='line' layout='single' style=$customtag.value.style dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
