{* Library tag histogram (content.ini [histogram], data family): Shows how a list of values is distributed by counting them into equal ranges.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/histogram.md). Override per design. *}
<figure class="exp-tag exp-tag-histogram exp-tag-data exp-tag-data--chart" data-exp-tag="histogram"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='histogram' layout='single' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
